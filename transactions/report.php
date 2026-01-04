<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../classes/TransactionService.php';
require_once __DIR__ . '/../config/database.php';

$session = new Session();
$session->requireLogin();

$txService = new TransactionService();
$operators = $txService->getOperators();

$role = $_SESSION['role'] ?? 'operator';
$userId = $_SESSION['user_id'] ?? null;

$period = $_GET['period'] ?? 'today';
$operatorId = ($role === 'admin') ? ($_GET['operator_id'] ?? '') : ($userId ?? '');

function periodRange($p) {
    $today = date('Y-m-d');
    if ($p === 'today') return [$today, $today];
    if ($p === 'week') {
        $start = date('Y-m-d', strtotime('monday this week'));
        $end = date('Y-m-d', strtotime('sunday this week'));
        return [$start, $end];
    }
    if ($p === 'month') {
        $start = date('Y-m-01');
        $end = date('Y-m-t');
        return [$start, $end];
    }
    $from = $_GET['from'] ?? $today;
    $to = $_GET['to'] ?? $today;
    return [$from, $to];
}
list($fromDate, $toDate) = periodRange($period);

$processSummary = $txService->getSummary($fromDate, $toDate, 'process', ($operatorId !== '' ? (int)$operatorId : null));
$completedSummary = $txService->getSummary($fromDate, $toDate, 'completed', ($operatorId !== '' ? (int)$operatorId : null));
$processList = $txService->getList($fromDate, $toDate, 'process', ($operatorId !== '' ? (int)$operatorId : null));
$completedList = $txService->getList($fromDate, $toDate, 'completed', ($operatorId !== '' ? (int)$operatorId : null));

// Rincian pembayaran per transaksi (semua metode dalam satu nota)
$db = (new Database())->connect();
function getPaymentsByTransactions($db, $rows) {
    $ids = array_map(function($r){ return (int)$r['id']; }, $rows);
    if (count($ids) === 0) return [];
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT transaction_id, method, amount FROM payments WHERE transaction_id IN ($ph) ORDER BY paid_at ASC");
    $stmt->execute($ids);
    $map = [];
    foreach ($stmt->fetchAll() as $p) {
        $tid = (int)$p['transaction_id'];
        if (!isset($map[$tid])) $map[$tid] = [];
        $map[$tid][] = $p;
    }
    return $map;
}
$processPayments = getPaymentsByTransactions($db, $processList);
$completedPayments = getPaymentsByTransactions($db, $completedList);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Transaksi - SAMSAT STNK Application</title>
    <?php $BASE = AppConfig::baseUrl(); ?>
    <link href="<?= $BASE ?>/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link href="<?= $BASE ?>/assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --primary-color:#1e3a8a; --secondary-color:#059669; --accent-color:#ea580c; --light-bg:#f8fafc; --card-shadow:0 4px 6px -1px rgba(0,0,0,.1); }
        body { background: var(--light-bg); font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
        .navbar { background: linear-gradient(135deg, var(--primary-color) 0%, #1e40af 100%); box-shadow: var(--card-shadow); }
        .navbar-nav .nav-link { color: rgba(255,255,255,.85) !important; font-weight: 500; transition: all .3s ease; }
        .navbar-nav .nav-link:hover { color: #fff !important; transform: translateY(-1px); }
        .page-header { background: #fff; border-radius: 15px; padding: 1.5rem; box-shadow: var(--card-shadow); margin-bottom: 2rem; }
        .page-title { color: var(--primary-color); font-weight: 600; margin: 0; display: flex; align-items: center; gap: .5rem; }
        .card { border: none; border-radius: 15px; box-shadow: var(--card-shadow); }
        .summary-card { padding: 1rem; border-radius: 12px; background: #fff; box-shadow: var(--card-shadow); }
        .summary-title { font-weight: 600; color: var(--primary-color); margin-bottom: .5rem; }
        .summary-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: .75rem; }
        .summary-item { background: #f1f5f9; border-radius: 10px; padding: .75rem; text-align: center; }
        .summary-value { font-size: 1.25rem; font-weight: 700; color: var(--primary-color); }
        .filter-section { background: #fff; border-radius: 12px; padding: 1rem; box-shadow: var(--card-shadow); margin-bottom: 1rem; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?= $BASE ?>/dashboard.php">
                <i class="bi bi-truck"></i> SAMSAT STNK
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="<?= $BASE ?>/dashboard.php"><i class="bi bi-house-door"></i> Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= $BASE ?>/vehicles/index.php"><i class="bi bi-bicycle"></i> Kendaraan</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= $BASE ?>/samsat/index.php"><i class="bi bi-calendar-check"></i> SAMSAT</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= $BASE ?>/transactions/index.php"><i class="bi bi-receipt"></i> Transaksi</a></li>
                    <li class="nav-item"><a class="nav-link active" href="<?= $BASE ?>/transactions/report.php"><i class="bi bi-graph-up"></i> Report Transaksi</a></li>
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

    <div class="container-fluid main-content">
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="page-title"><i class="bi bi-graph-up"></i> Report Transaksi</h1>
                    <p class="text-muted mb-0">Ringkasan transaksi proses dan selesai</p>
                </div>
            </div>
        </div>

        <div class="filter-section">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Periode</label>
                    <select class="form-select" name="period">
                        <option value="today" <?= $period==='today'?'selected':''; ?>>Hari ini</option>
                        <option value="week" <?= $period==='week'?'selected':''; ?>>Minggu ini</option>
                        <option value="month" <?= $period==='month'?'selected':''; ?>>Bulan ini</option>
                        <option value="custom" <?= $period==='custom'?'selected':''; ?>>Custom</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Dari</label>
                    <input type="date" class="form-control" name="from" value="<?= htmlspecialchars($fromDate) ?>" <?= $period==='custom'?'':'disabled' ?>>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sampai</label>
                    <input type="date" class="form-control" name="to" value="<?= htmlspecialchars($toDate) ?>" <?= $period==='custom'?'':'disabled' ?>>
                </div>
                <?php if ($role === 'admin'): ?>
                <div class="col-md-3">
                    <label class="form-label">Operator</label>
                    <select class="form-select" name="operator_id">
                        <option value="">Semua</option>
                        <?php foreach ($operators as $op): ?>
                            <option value="<?= $op['id'] ?>" <?= ($operatorId == $op['id'])?'selected':''; ?>><?= htmlspecialchars($op['username']) ?> (<?= htmlspecialchars($op['role']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <?php if ($role !== 'admin'): ?>
                    <input type="hidden" name="operator_id" value="<?= (int)$operatorId ?>">
                <?php endif; ?>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-filter"></i> Terapkan</button>
                </div>
            </form>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="summary-card">
                    <div class="summary-title"><i class="bi bi-hourglass-split"></i> Transaksi Proses</div>
                    <div class="summary-grid">
                        <div class="summary-item">
                            <div>Qty</div>
                            <div class="summary-value"><?= number_format((float)($processSummary['qty'] ?? 0), 0, '.', ',') ?></div>
                        </div>
                        <div class="summary-item">
                            <div>Biaya SAMSAT</div>
                            <div class="summary-value"><?= number_format((float)($processSummary['samsat_cost'] ?? 0), 0, '.', ',') ?></div>
                        </div>
                        <div class="summary-item">
                            <div>Biaya Jasa</div>
                            <div class="summary-value"><?= number_format((float)($processSummary['service_fee'] ?? 0), 0, '.', ',') ?></div>
                        </div>
                        <div class="summary-item">
                            <div>DP</div>
                            <div class="summary-value"><?= number_format((float)($processSummary['down_payment'] ?? 0), 0, '.', ',') ?></div>
                        </div>
                        <div class="summary-item">
                            <div>Total</div>
                            <div class="summary-value"><?= number_format((float)($processSummary['total'] ?? 0), 0, '.', ',') ?></div>
                        </div>
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>No Nota</th>
                                        <th>No Polisi</th>
                                        <th>Pemilik</th>
                                        <th>Rincian Pembayaran</th>
                                        <th>Biaya SAMSAT</th>
                                        <th>Biaya Jasa</th>
                                        <th>DP</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($processList as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['created_at']) ?></td>
                                            <td><?= htmlspecialchars($row['note_number'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($row['license_plate'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['owner_name'] ?? '') ?></td>
                                            <td>
                                                <?php 
                                                    $details = [];
                                                    $payRows = $processPayments[(int)$row['id']] ?? [];
                                                    foreach ($payRows as $p) {
                                                        $label = strtoupper($p['method']);
                                                        $amt = number_format((float)$p['amount'], 0, '.', ',');
                                                        $details[] = "$label: Rp $amt";
                                                    }
                                                    echo count($details) ? implode('; ', $details) : '-';
                                                ?>
                                            </td>
                                            <td><?= number_format((float)($row['samsat_cost'] ?? 0), 0, '.', ',') ?></td>
                                            <td><?= number_format((float)($row['service_fee'] ?? 0), 0, '.', ',') ?></td>
                                            <td><?= number_format((float)($row['down_payment'] ?? 0), 0, '.', ',') ?></td>
                                            <td><?= number_format((float)(($row['samsat_cost'] ?? 0)+($row['service_fee'] ?? 0)-($row['down_payment'] ?? 0)), 0, '.', ',') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (count($processList) === 0): ?>
                                        <tr><td colspan="9" class="text-center text-muted">Tidak ada transaksi</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="summary-card">
                    <div class="summary-title"><i class="bi bi-check2-circle"></i> Transaksi Selesai</div>
                    <div class="summary-grid">
                        <div class="summary-item">
                            <div>Qty</div>
                            <div class="summary-value"><?= number_format((float)($completedSummary['qty'] ?? 0), 0, '.', ',') ?></div>
                        </div>
                        <div class="summary-item">
                            <div>Biaya SAMSAT</div>
                            <div class="summary-value"><?= number_format((float)($completedSummary['samsat_cost'] ?? 0), 0, '.', ',') ?></div>
                        </div>
                        <div class="summary-item">
                            <div>Biaya Jasa</div>
                            <div class="summary-value"><?= number_format((float)($completedSummary['service_fee'] ?? 0), 0, '.', ',') ?></div>
                        </div>
                        <div class="summary-item">
                            <div>DP</div>
                            <div class="summary-value"><?= number_format((float)($completedSummary['down_payment'] ?? 0), 0, '.', ',') ?></div>
                        </div>
                        <div class="summary-item">
                            <div>Total</div>
                            <div class="summary-value"><?= number_format((float)($completedSummary['total'] ?? 0), 0, '.', ',') ?></div>
                        </div>
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>No Nota</th>
                                        <th>No Polisi</th>
                                        <th>Pemilik</th>
                                        <th>Rincian Pembayaran</th>
                                        <th>Biaya SAMSAT</th>
                                        <th>Biaya Jasa</th>
                                        <th>DP</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($completedList as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['created_at']) ?></td>
                                            <td><?= htmlspecialchars($row['note_number'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($row['license_plate'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['owner_name'] ?? '') ?></td>
                                            <td>
                                                <?php 
                                                    $details = [];
                                                    $payRows = $completedPayments[(int)$row['id']] ?? [];
                                                    foreach ($payRows as $p) {
                                                        $label = strtoupper($p['method']);
                                                        $amt = number_format((float)$p['amount'], 0, '.', ',');
                                                        $details[] = "$label: Rp $amt";
                                                    }
                                                    echo count($details) ? implode('; ', $details) : '-';
                                                ?>
                                            </td>
                                            <td><?= number_format((float)($row['samsat_cost'] ?? 0), 0, '.', ',') ?></td>
                                            <td><?= number_format((float)($row['service_fee'] ?? 0), 0, '.', ',') ?></td>
                                            <td><?= number_format((float)($row['down_payment'] ?? 0), 0, '.', ',') ?></td>
                                            <td><?= number_format((float)(($row['samsat_cost'] ?? 0)+($row['service_fee'] ?? 0)-($row['down_payment'] ?? 0)), 0, '.', ',') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (count($completedList) === 0): ?>
                                        <tr><td colspan="9" class="text-center text-muted">Tidak ada transaksi</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= $BASE ?>/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script>
        const periodSel = document.querySelector('select[name="period"]');
        const fromInput = document.querySelector('input[name="from"]');
        const toInput = document.querySelector('input[name="to"]');
        function refreshCustom() {
            const custom = periodSel.value === 'custom';
            fromInput.disabled = !custom;
            toInput.disabled = !custom;
        }
        periodSel.addEventListener('change', refreshCustom);
        refreshCustom();
    </script>
</body>
</html>
