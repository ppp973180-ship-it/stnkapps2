<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/TransactionService.php';
require_once __DIR__ . '/../classes/SamsatService.php';

$session = new Session();
$session->requireLogin();
$BASE = AppConfig::baseUrl();

$db = (new Database())->connect();
$txService = new TransactionService();
$samsatService = new SamsatService();
$operatorId = $_SESSION['user_id'] ?? null;

$recordId = isset($_GET['record_id']) ? (int)$_GET['record_id'] : 0;
$success = '';
$error = '';

function getRecord($db, $id) {
    $q = "SELECT s.*, v.license_plate, v.motorcycle_brand, v.motorcycle_type, v.motorcycle_year, v.motorcycle_color,
                 c.name AS owner_name, c.whatsapp_number, c.address
          FROM samsat_records s
          JOIN vehicles v ON s.vehicle_id = v.id
          JOIN customers c ON v.customer_id = c.id
          WHERE s.id = ? LIMIT 1";
    $stmt = $db->prepare($q);
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getProcessTransactions($db) {
    $q = "SELECT t.*, s.samsat_type, s.due_date,
                 v.license_plate, v.motorcycle_brand, v.motorcycle_type, v.motorcycle_year, v.motorcycle_color,
                 c.name AS owner_name
          FROM transactions t
          JOIN samsat_records s ON t.samsat_record_id = s.id
          JOIN vehicles v ON s.vehicle_id = v.id
          JOIN customers c ON v.customer_id = c.id
          WHERE t.status = 'process'
          ORDER BY t.created_at DESC";
    $stmt = $db->query($q);
    return $stmt->fetchAll();
}

function listPayments($db, $transactionId) {
    $stmt = $db->prepare("SELECT * FROM payments WHERE transaction_id = ? ORDER BY paid_at DESC");
    $stmt->execute([$transactionId]);
    return $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_payment'])) {
    $amount = (float)str_replace(',', '', $_POST['payment_amount'] ?? '0');
    $method = $_POST['payment_method'] ?? 'cash';
    if ($recordId > 0 && $amount > 0) {
        $txId = $txService->getOrCreateTransactionId($recordId, $operatorId);
        if ($txService->addPayment($txId, $amount, $method)) {
            $rec = getRecord($db, $recordId);
            $total = ((float)$rec['samsat_cost'] + (float)$rec['service_fee'] - (float)$rec['down_payment']);
            $paid = $txService->getPaymentSum($txId);
            if (round($paid,2) >= round($total,2)) {
                $note = $txService->generateInvoiceNumber();
                $ok = $txService->complete($recordId, (float)$rec['samsat_cost'], (float)$rec['service_fee'], (float)$rec['down_payment'], $operatorId, $method, $note);
                $ok = $samsatService->updateSamsatStatus($recordId, 'completed') && $ok;
                if ($ok) {
                    $_SESSION['success'] = 'Transaksi selesai';
                    header('Location: status.php?status=completed');
                    exit();
                }
            }
            $success = 'Pembayaran ditambahkan';
        } else {
            $error = 'Gagal menambahkan pembayaran';
        }
        header('Location: pay.php?record_id=' . $recordId);
        exit();
    } else {
        $error = 'Nominal pembayaran tidak valid';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['finish_transaction'])) {
    $method = $_POST['final_payment_method'] ?? 'cash';
    if ($recordId > 0) {
        $rec = getRecord($db, $recordId);
        if ($rec) {
            $total = ((float)$rec['samsat_cost'] + (float)$rec['service_fee'] - (float)$rec['down_payment']);
            $txId = $txService->getOrCreateTransactionId($recordId, $operatorId);
            $paid = $txService->getPaymentSum($txId);
            if (round($paid,2) >= round($total,2)) {
                $note = $txService->generateInvoiceNumber();
                $ok = $txService->complete($recordId, (float)$rec['samsat_cost'], (float)$rec['service_fee'], (float)$rec['down_payment'], $operatorId, $method, $note);
                $ok = $samsatService->updateSamsatStatus($recordId, 'completed') && $ok;
                if ($ok) {
                    $_SESSION['success'] = 'Transaksi selesai';
                    header('Location: status.php?status=completed');
                    exit();
                } else {
                    $error = 'Gagal menyelesaikan transaksi';
                }
            } else {
                $error = 'Total belum lunas';
            }
        }
    }
}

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

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Transaksi - SAMSAT</title>
    <link href="<?= $BASE ?>/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link href="<?= $BASE ?>/assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --primary-color:#1e3a8a; --accent-color:#ea580c; --light-bg:#f8fafc; --card-shadow:0 4px 6px -1px rgba(0,0,0,.1); }
        body { background: var(--light-bg); font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
        .navbar { background: linear-gradient(135deg, var(--primary-color) 0%, #1e40af 100%); box-shadow: var(--card-shadow); }
        .page-header { background:#fff; border-radius:15px; padding:1rem; box-shadow:var(--card-shadow); margin:1rem 0; }
        .card { border:none; border-radius:16px; box-shadow:var(--card-shadow); }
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
                    <li class="nav-item"><a class="nav-link" href="<?= $BASE ?>/transactions/status.php"><i class="bi bi-activity"></i> Status Transaksi</a></li>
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
        <div class="page-header"><h3 class="m-0"><i class="bi bi-credit-card"></i> Pembayaran Transaksi</h3></div>

        <?php if (!empty($_SESSION['success'])): ?><div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']) ?></div><?php unset($_SESSION['success']); endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <?php if ($recordId > 0): ?>
            <?php $rec = getRecord($db, $recordId); ?>
            <?php if ($rec): ?>
                <?php 
                    $total = (float)$rec['samsat_cost'] + (float)$rec['service_fee'] - (float)$rec['down_payment'];
                    $txId = $txService->getOrCreateTransactionId($recordId, $operatorId);
                    $paid = $txService->getPaymentSum($txId);
                    $remaining = max(0, $total - $paid);
                    $svcLabel = $svcMap[$rec['samsat_type']] ?? $rec['samsat_type'];
                    $payments = listPayments($db, $txId);
                ?>
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="mb-3">Data Customer & Kendaraan</h5>
                                <div><strong><?= htmlspecialchars($rec['owner_name']) ?></strong></div>
                                <div><?= htmlspecialchars($rec['whatsapp_number']) ?></div>
                                <div><?= htmlspecialchars($rec['address']) ?></div>
                                <hr>
                                <div><strong><?= htmlspecialchars($rec['license_plate']) ?></strong></div>
                                <div><?= htmlspecialchars($rec['motorcycle_brand']) ?> · <?= htmlspecialchars($rec['motorcycle_type']) ?> · <?= htmlspecialchars($rec['motorcycle_year']) ?></div>
                                <div><?= htmlspecialchars($rec['motorcycle_color'] ?? '-') ?></div>
                                <hr>
                                <div>Layanan: <span class="badge bg-primary"><?= htmlspecialchars($svcLabel) ?></span></div>
                                <div>Jatuh Tempo: <?= htmlspecialchars($rec['due_date']) ?></div>
                            </div>
                        </div>
                        <div class="card mt-3">
                            <div class="card-body">
                                <h5 class="mb-3">Riwayat Pembayaran</h5>
                                <?php if (count($payments) === 0): ?>
                                    <div class="text-muted">Belum ada pembayaran</div>
                                <?php else: ?>
                                    <div class="list-group">
                                        <?php foreach ($payments as $p): ?>
                                            <div class="list-group-item d-flex justify-content-between">
                                                <div><?= htmlspecialchars(strtoupper($p['method'])) ?></div>
                                                <div>Rp <?= number_format((float)$p['amount'],0,'.',',') ?></div>
                                                <div class="text-muted small"><?= htmlspecialchars($p['paid_at']) ?></div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="mb-3">Ringkasan</h5>
                                <div class="p-3 border rounded bg-white">
                                    <div>Total: Rp <?= number_format($total,0,'.',',') ?></div>
                                    <div>Terbayar (DP): Rp <?= number_format((float)$rec['down_payment'],0,'.',',') ?></div>
                                    <div>Terbayar tambahan: Rp <?= number_format($paid,0,'.',',') ?></div>
                                    <div class="fw-bold">Sisa: Rp <?= number_format($remaining,0,'.',',') ?></div>
                                </div>
                            </div>
                        </div>
                        <?php if ($remaining > 0 && ($rec['status'] ?? '') !== 'completed'): ?>
                        <div class="card mt-3">
                            <div class="card-body">
                                <h5 class="mb-3">Tambah Pembayaran</h5>
                                <form method="POST" class="row g-3">
                                    <input type="hidden" name="record_id" value="<?= (int)$recordId ?>">
                                    <div class="col-md-6">
                                        <label class="form-label">Nominal</label>
                                        <input type="text" name="payment_amount" class="form-control money-input" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Metode</label>
                                        <select name="payment_method" class="form-select" required>
                                            <option value="cash">Cash</option>
                                            <option value="bank_transfer">Transfer Bank</option>
                                            <option value="qris">QRIS</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <button class="btn btn-primary" name="add_payment" value="1"><i class="bi bi-plus-circle"></i> Tambah Pembayaran</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="card mt-3">
                            <div class="card-body">
                                <h5 class="mb-3">Selesaikan Transaksi</h5>
                                <form method="POST" class="d-flex gap-2 align-items-end">
                                    <div class="flex-grow-1">
                                        <label class="form-label">Metode Akhir</label>
                                        <select name="final_payment_method" class="form-select">
                                            <option value="cash">Cash</option>
                                            <option value="bank_transfer">Transfer Bank</option>
                                            <option value="qris">QRIS</option>
                                        </select>
                                    </div>
                                    <button class="btn btn-success" name="finish_transaction" value="1" <?= ($remaining>0)?'disabled':'' ?>><i class="bi bi-check2-circle"></i> Selesaikan</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning">Data transaksi tidak ditemukan</div>
            <?php endif; ?>
        <?php else: ?>
            <?php $list = getProcessTransactions($db); ?>
            <div class="row g-3">
                <?php if (count($list) === 0): ?>
                    <div class="col-12 text-center text-muted py-5"><i class="bi bi-inbox" style="font-size:2rem"></i><div class="mt-2">Tidak ada transaksi Proses</div></div>
                <?php else: foreach ($list as $item): ?>
                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="badge bg-warning text-dark">Proses</div>
                                    <div class="text-muted">#<?= (int)$item['id'] ?></div>
                                </div>
                                <div class="mb-2"><strong><?= htmlspecialchars($item['owner_name']) ?></strong></div>
                                <div class="mb-2"><strong><?= htmlspecialchars($item['license_plate']) ?></strong> · <?= htmlspecialchars($item['motorcycle_brand']) ?> · <?= htmlspecialchars($item['motorcycle_type']) ?></div>
                                <div class="mb-2">Layanan: <span class="badge bg-primary"><?= htmlspecialchars($svcMap[$item['samsat_type']] ?? $item['samsat_type']) ?></span></div>
                                <div class="text-muted small">Jatuh Tempo: <?= htmlspecialchars($item['due_date']) ?></div>
                            </div>
                            <div class="card-footer bg-transparent text-end">
                                <a href="<?= $BASE ?>/transactions/pay.php?record_id=<?= (int)$item['samsat_record_id'] ?>" class="btn btn-primary btn-sm"><i class="bi bi-credit-card"></i> Bayar</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="<?= $BASE ?>/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script>
        function fmt(v){ v=(v||'').replace(/[^0-9]/g,''); if(!v) return ''; return v.replace(/\B(?=(\d{3})+(?!\d))/g, ','); }
        document.querySelectorAll('.money-input').forEach(function(inp){
            inp.addEventListener('input', function(e){ var p=e.target.selectionStart; var b=e.target.value.length; e.target.value=fmt(e.target.value); var a=e.target.value.length; if(typeof p==='number'){ e.target.selectionStart=e.target.selectionEnd=p+(a-b); } });
            inp.value = fmt(inp.value);
        });
    </script>
</body>
</html>

