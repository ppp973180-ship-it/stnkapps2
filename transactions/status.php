<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../classes/TransactionService.php';
require_once __DIR__ . '/../classes/SamsatService.php';

$session = new Session();
$session->requireLogin();
$BASE = AppConfig::baseUrl();

$txService = new TransactionService();
$samsatService = new SamsatService();

$status = $_GET['status'] ?? 'process';
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$operatorId = isset($_GET['operator']) && $_GET['operator'] !== '' ? (int)$_GET['operator'] : null;

// Fetch operators for filter
$operators = $txService->getOperators();

// Fetch transactions with full details
$db = (new Database())->connect();
function fetchTx($db, $from, $to, $status = null, $operatorId = null) {
    $q = "SELECT t.*, s.samsat_type, s.due_date, s.samsat_cost, s.service_fee, s.down_payment,
                 v.license_plate, v.motorcycle_brand, v.motorcycle_type, v.motorcycle_year, v.motorcycle_color,
                 c.name AS owner_name, c.whatsapp_number, c.address
          FROM transactions t
          JOIN samsat_records s ON t.samsat_record_id = s.id
          JOIN vehicles v ON s.vehicle_id = v.id
          JOIN customers c ON v.customer_id = c.id
          WHERE DATE(t.created_at) BETWEEN ? AND ?";
    $params = [$from, $to];
    if (!empty($status) && $status !== 'all') { $q .= " AND t.status = ?"; $params[] = $status; }
    if (!empty($operatorId)) { $q .= " AND t.operator_id = ?"; $params[] = $operatorId; }
    $q .= " ORDER BY t.created_at DESC";
    $stmt = $db->prepare($q);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

$rows = fetchTx($db, $from, $to, $status, $operatorId);

// Helper: map service label
$svcMap = [
    'annual' => 'Perpanjang Tahunan',
    'five_year' => 'Perpanjang 5 Tahunan',
    'name_transfer' => 'Balik Nama',
    'mutation' => 'Mutasi',
    'etle_block' => 'Blokir ETLE',
    'color_change' => 'Ganti Warna',
    'duplicate_stnk' => 'Duplikat STNK',
    'other' => 'Lainnya'
];

function waNumber($raw) {
    $num = preg_replace('/\D+/', '', $raw ?? '');
    if ($num === '') return '';
    if (strpos($num, '+') === 0) $num = substr($num, 1);
    if (strpos($num, '62') === 0) return $num;
    if (strpos($num, '0') === 0) return '62' . substr($num, 1);
    return '62' . $num;
}

function formatInvoiceMessage($row, $svcMap, $username, $isCompleted = false) {
    $typeLabel = $svcMap[$row['samsat_type']] ?? $row['samsat_type'];
    $today = date('j F Y');
    $total = (float)$row['samsat_cost'] + (float)$row['service_fee'] - (float)$row['down_payment'];
    $pmLabel = $isCompleted ? ($row['payment_method'] ?? '-') : '-';
    $statusLabel = $isCompleted ? 'Selesai' : 'Proses';
    $invoice = $row['note_number'] ?? '';
    if (!$invoice) {
        // fallback generate preview number; not saved
        $invoice = 'INV-' . date('dmy') . '-PREV';
    }
    $msg = "INVOICE JASA SAMSAT KENDARAAN\n".
           "No Invoice : ".$invoice."\n".
           "Tanggal    : ".$today."\n\n".
           "Nama Usaha : SAMSAT SERVICE CENTER\n".
           "WhatsApp   : 085857187988\n".
           "----------------------------------------\n\n".
           "DATA CUSTOMER\n".
           "Nama : ".$row['owner_name']."\n".
           "Tlp : ".$row['whatsapp_number']."\n".
           "Alamat : ".$row['address']."\n".
           "------------------------------------------\n\n".
           "DATA KENDARAAN\n".
           $row['license_plate']."\n".
           $row['motorcycle_brand']."\n".
           $row['motorcycle_type']."\n".
           $row['motorcycle_year']."\n".
           (($row['motorcycle_color'] ?? '-'))."\n".
           "--------------------------------------------\n\n".
           "DETAIL LAYANAN\n".
           "Layanan : ".$typeLabel."\n".
           "Tanggal : ".$row['due_date']."\n".
           "Status : ".$statusLabel."\n\n".
           "RINCIAN BIAYA\n".
           "- Biaya Samsat : ".number_format((float)$row['samsat_cost'],0,'.',',')."\n".
           "- Biaya Jasa : ".number_format((float)$row['service_fee'],0,'.',',')."\n".
           "- Down Payment /DP : ".number_format((float)$row['down_payment'],0,'.',',')."\n".
           "----------------------------------------\n\t\t\t\t ".number_format($total,0,'.',',').":\n\n".
           "METODE BAYAR\n".
           "- Metode Pembayaran : ".$pmLabel."\n".
           "- Status Pembayaran : ".$statusLabel."\n\n".
           "----------------------------------------\n".
           $username."                      ".$row['owner_name']."\n".
           "(................)            (................)";
    return $msg;
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Transaksi - SAMSAT</title>
    <link href="<?= $BASE ?>/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link href="<?= $BASE ?>/assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --primary-color:#1e3a8a; --secondary-color:#059669; --accent-color:#ea580c; --light-bg:#f8fafc; --card-shadow:0 4px 6px -1px rgba(0,0,0,.1); }
        body { background: var(--light-bg); font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
        .navbar { background: linear-gradient(135deg, var(--primary-color) 0%, #1e40af 100%); box-shadow: var(--card-shadow); }
        .navbar-nav .nav-link { color: rgba(255,255,255,.85) !important; font-weight: 500; }
        .page-header { background:#fff; border-radius:15px; padding:1rem; box-shadow:var(--card-shadow); margin:1rem 0; }
        .card { border:none; border-radius:16px; box-shadow:var(--card-shadow); }
        .status-badge { border-radius: 999px; padding:.25rem .6rem; font-weight:600; }
        .status-process { background:#cffafe; color:#0e7490; }
        .status-completed { background:#e0e7ff; color:#3730a3; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?= $BASE ?>/dashboard.php"><i class="bi bi-truck"></i> SAMSAT STNK</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="<?= $BASE ?>/dashboard.php"><i class="bi bi-house-door"></i> Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= $BASE ?>/vehicles/index.php"><i class="bi bi-bicycle"></i> Kendaraan</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= $BASE ?>/samsat/index.php"><i class="bi bi-calendar-check"></i> SAMSAT</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= $BASE ?>/reports/index.php"><i class="bi bi-file-earmark-text"></i> Laporan</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= $BASE ?>/transactions/index.php"><i class="bi bi-receipt"></i> Transaksi</a></li>
                    <li class="nav-item"><a class="nav-link active" href="<?= $BASE ?>/transactions/status.php"><i class="bi bi-activity"></i> Status Transaksi</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= $BASE ?>/transactions/report.php"><i class="bi bi-graph-up"></i> Report Transaksi</a></li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['username']) ?>
                            <span class="badge bg-light text-dark ms-1"><?= ucfirst($_SESSION['role']) ?></span>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?= $BASE ?>/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container-fluid">
        <div class="page-header">
            <div class="row align-items-center g-3">
                <div class="col-md-6"><h3 class="m-0"><i class="bi bi-activity"></i> Status Transaksi</h3></div>
                <div class="col-md-6">
                    <form class="row g-2" method="GET">
                        <div class="col-6 col-md-3">
                            <select name="status" class="form-select">
                                <option value="process" <?= $status==='process'?'selected':'' ?>>Proses</option>
                                <option value="completed" <?= $status==='completed'?'selected':'' ?>>Selesai</option>
                                <option value="all" <?= $status==='all'?'selected':'' ?>>Semua</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3"><input type="date" name="from" value="<?= htmlspecialchars($from) ?>" class="form-control"></div>
                        <div class="col-6 col-md-3"><input type="date" name="to" value="<?= htmlspecialchars($to) ?>" class="form-control"></div>
                        <div class="col-6 col-md-3">
                            <select name="operator" class="form-select">
                                <option value="">Operator: Semua</option>
                                <?php foreach ($operators as $op): ?>
                                    <option value="<?= $op['id'] ?>" <?= ($operatorId==($op['id']))?'selected':'' ?>><?= htmlspecialchars($op['username']) ?> (<?= $op['role'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 text-end"><button class="btn btn-primary"><i class="bi bi-funnel"></i> Filter</button></div>
                    </form>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <?php if (count($rows) === 0): ?>
                <div class="col-12 text-center text-muted py-5"><i class="bi bi-inbox" style="font-size:2rem"></i><div class="mt-2">Tidak ada transaksi</div></div>
            <?php else: foreach ($rows as $r): ?>
                <?php 
                    $statusClass = $r['status']==='completed' ? 'status-completed' : 'status-process';
                    $svcLabel = $svcMap[$r['samsat_type']] ?? $r['samsat_type'];
                    $wa = waNumber($r['whatsapp_number']);
                    $msg = formatInvoiceMessage($r, $svcMap, htmlspecialchars($_SESSION['username']), $r['status']==='completed');
                    $waLink = $wa ? ("https://wa.me/{$wa}?text=" . urlencode($msg)) : '';
                    $gross = (float)$r['samsat_cost'] + (float)$r['service_fee'];
                ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="status-badge <?= $statusClass ?>"><?= ucfirst($r['status']) ?></div>
                                <div class="text-muted">#<?= (int)$r['id'] ?></div>
                            </div>
                            <div class="mb-2"><strong><?= htmlspecialchars($r['owner_name']) ?></strong> · <?= htmlspecialchars($r['whatsapp_number']) ?></div>
                            <div class="mb-2"><?= htmlspecialchars($r['address']) ?></div>
                            <div class="mb-2"><strong><?= htmlspecialchars($r['license_plate']) ?></strong> · <?= htmlspecialchars($r['motorcycle_brand']) ?> · <?= htmlspecialchars($r['motorcycle_type']) ?> · <?= htmlspecialchars($r['motorcycle_year']) ?> · <?= htmlspecialchars($r['motorcycle_color'] ?? '-') ?></div>
                            <div class="mb-2">Layanan: <span class="badge bg-primary"><?= htmlspecialchars($svcLabel) ?></span> · Jatuh Tempo: <?= htmlspecialchars($r['due_date']) ?></div>
                            <div class="row text-center g-2">
                                <div class="col"><div class="border rounded p-2"><div class="text-muted small">Samsat</div><div class="fw-bold">Rp <?= number_format((float)$r['samsat_cost'],0,'.',',') ?></div></div></div>
                                <div class="col"><div class="border rounded p-2"><div class="text-muted small">Jasa</div><div class="fw-bold">Rp <?= number_format((float)$r['service_fee'],0,'.',',') ?></div></div></div>
                                <div class="col"><div class="border rounded p-2"><div class="text-muted small">DP</div><div class="fw-bold">Rp <?= number_format((float)$r['down_payment'],0,'.',',') ?></div></div></div>
                                <div class="col-12"><div class="border rounded p-2"><div class="text-muted small">Total (Samsat + Jasa)</div><div class="fw-bold">Rp <?= number_format($gross,0,'.',',') ?></div></div></div>
                            </div>
                        </div>
                        <div class="card-footer bg-transparent d-flex justify-content-between">
                            <div class="text-muted small">Invoice: <?= htmlspecialchars($r['note_number'] ?? '-') ?></div>
                            <?php if ($waLink): ?>
                                <a href="<?= $waLink ?>" target="_blank" class="btn btn-outline-success btn-sm"><i class="bi bi-whatsapp"></i> Kirim Invoice</a>
                            <?php else: ?>
                                <button class="btn btn-outline-secondary btn-sm" disabled><i class="bi bi-whatsapp"></i> No WA tidak valid</button>
                            <?php endif; ?>
                            <?php if ($r['status'] !== 'completed'): ?>
                                <a href="<?= $BASE ?>/transactions/pay.php?record_id=<?= (int)$r['samsat_record_id'] ?>" class="btn btn-primary btn-sm"><i class="bi bi-credit-card"></i> Pembayaran</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <script src="<?= $BASE ?>/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
</body>
</html>

