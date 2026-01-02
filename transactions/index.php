<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../classes/SamsatService.php';
require_once __DIR__ . '/../classes/TransactionService.php';
require_once __DIR__ . '/../classes/VehicleService.php';

$session = new Session();
$session->requireLogin();

$samsatService = new SamsatService();
$txService = new TransactionService();
$operatorId = $_SESSION['user_id'] ?? null;
$vehicleService = new VehicleService();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_costs'])) {
    $id = (int)($_POST['record_id'] ?? 0);
    $samsatCost = (float)str_replace(',', '', $_POST['samsat_cost'] ?? '0');
    $serviceFee = (float)str_replace(',', '', $_POST['service_fee'] ?? '0');
    $downPayment = (float)str_replace(',', '', $_POST['down_payment'] ?? '0');
    if ($id > 0 && $samsatService->updateSamsatCosts($id, $samsatCost, $serviceFee, $downPayment)) {
        $txService->upsertProcess($id, $samsatCost, $serviceFee, $downPayment, $operatorId);
        $_SESSION['success'] = 'Biaya transaksi berhasil diperbarui';
        header('Location: index.php');
        exit();
    } else {
        $_SESSION['error'] = 'Gagal memperbarui biaya transaksi';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_process'])) {
    $id = (int)($_POST['record_id'] ?? 0);
    $samsatCost = (float)str_replace(',', '', $_POST['samsat_cost'] ?? '0');
    $serviceFee = (float)str_replace(',', '', $_POST['service_fee'] ?? '0');
    $downPayment = (float)str_replace(',', '', $_POST['down_payment'] ?? '0');
    if ($id > 0 && $samsatService->updateSamsatCosts($id, $samsatCost, $serviceFee, $downPayment) && $txService->upsertProcess($id, $samsatCost, $serviceFee, $downPayment, $operatorId)) {
        $_SESSION['success'] = 'Transaksi diset ke Proses';
        header('Location: index.php');
        exit();
    } else {
        $_SESSION['error'] = 'Gagal menyimpan transaksi Proses';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_completed'])) {
    $id = (int)($_POST['record_id'] ?? 0);
    $samsatCost = (float)str_replace(',', '', $_POST['samsat_cost'] ?? '0');
    $serviceFee = (float)str_replace(',', '', $_POST['service_fee'] ?? '0');
    $downPayment = (float)str_replace(',', '', $_POST['down_payment'] ?? '0');
    $paymentMethod = $_POST['payment_method'] ?? 'cash';
    $noteNumber = $_POST['note_number'] ?? '';
    $ok = ($id > 0 && $samsatService->updateSamsatCosts($id, $samsatCost, $serviceFee, $downPayment));
    $ok = $txService->complete($id, $samsatCost, $serviceFee, $downPayment, $operatorId, $paymentMethod, $noteNumber) && $ok;
    // Update samsat status completed
    $ok = $samsatService->updateSamsatStatus($id, 'completed') && $ok;
    if ($ok) {
        $_SESSION['success'] = 'Transaksi selesai dan status SAMSAT ditandai Selesai';
        header('Location: index.php');
        exit();
    } else {
        $_SESSION['error'] = 'Gagal menyelesaikan transaksi';
    }
}

$records = $samsatService->getAllSamsatRecords([]);
$txMap = $txService->getBySamsatIds(array_map(function($r){ return $r['id']; }, $records));
// Hide completed transactions from list
$records = array_values(array_filter($records, function($r) use ($txMap) {
    $txStatus = $txMap[$r['id']]['status'] ?? '';
    return $txStatus !== 'completed' && ($r['status'] ?? '') !== 'completed';
}));

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi - SAMSAT STNK Application</title>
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
        .table thead th { background: var(--primary-color); color: #fff; border: none; padding: 1rem; }
        .table td { vertical-align: middle; }
        .badge { border-radius: 8px; padding: .5rem .75rem; font-weight: 500; }
        .badge-process { background:#cffafe; color:#075985; }
        .badge-active { background:#dcfce7; color:#166534; }
        .badge-upcoming { background:#fef3c7; color:#d97706; }
        .badge-overdue { background:#fee2e2; color:#dc2626; }
        .badge-completed { background:#e0e7ff; color:#3730a3; }
        .input-group-text { min-width: 90px; }
        .bg-purple { background:#7c3aed !important; color:#ffffff !important; }
        .row-status-process { background: #f0f9ff; }
        .row-status-completed { background: #f8f5ff; }
        .money-input { border: 2px solid #e2e8f0; }
        .money-input:focus { border-color: var(--accent-color); box-shadow: 0 0 0 0.2rem rgba(234,88,12,.25); }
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
                    <li class="nav-item"><a class="nav-link" href="<?= $BASE ?>/reports/index.php"><i class="bi bi-file-earmark-text"></i> Laporan</a></li>
                    <li class="nav-item"><a class="nav-link active" href="<?= $BASE ?>/transactions/index.php"><i class="bi bi-receipt"></i> Transaksi</a></li>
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

    <div class="container-fluid main-content">
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="page-title"><i class="bi bi-receipt"></i> Transaksi</h1>
                    <p class="text-muted mb-0">Kelola biaya transaksi layanan SAMSAT</p>
                </div>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nomor Polisi</th>
                                <th>Nama Pemilik</th>
                                <th>WhatsApp</th>
                                <th>Merk</th>
                                <th>Tipe</th>
                                <th>Tahun</th>
                                <th>Jenis</th>
                                <th>Biaya SAMSAT</th>
                                <th>Biaya Jasa</th>
                                <th>DP</th>
                                <th>Total</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($records) > 0): ?>
                                <?php foreach ($records as $index => $r): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><strong><?= htmlspecialchars($r['license_plate']) ?></strong></td>
                                        <td><?= htmlspecialchars($r['owner_name']) ?></td>
                                        <td>
                                            <a href="https://wa.me/<?= htmlspecialchars(preg_replace('/\D+/', '', $r['whatsapp_number'])) ?>" target="_blank" class="text-decoration-none">
                                                <i class="bi bi-whatsapp text-success"></i> <?= htmlspecialchars($r['whatsapp_number']) ?>
                                            </a>
                                        </td>
                                        <td><?= htmlspecialchars($r['motorcycle_brand'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($r['motorcycle_type'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($r['motorcycle_year'] ?? '-') ?></td>
                                        <td class="<?= isset($txMap[$r['id']]) ? ('row-status-' . ($txMap[$r['id']]['status'])) : '' ?>">
                                            <?php if ($r['samsat_type'] === 'annual'): ?>
                                                <span class="badge bg-primary">Tahunan</span>
                                            <?php else: ?>
                                                <span class="badge bg-purple">5 Tahunan</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm money-input" value="<?= number_format((float)($r['samsat_cost'] ?? 0), 0, '.', ',') ?>" data-name="samsat_cost">
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm money-input" value="<?= number_format((float)($r['service_fee'] ?? 0), 0, '.', ',') ?>" data-name="service_fee">
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm money-input" value="<?= number_format((float)($r['down_payment'] ?? 0), 0, '.', ',') ?>" data-name="down_payment">
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm" value="<?= number_format((float)(($r['samsat_cost'] ?? 0)+($r['service_fee'] ?? 0)-($r['down_payment'] ?? 0)), 0, '.', ',') ?>" readonly>
                                        </td>
                                        <td>
                                            <?php $txStatus = $txMap[$r['id']]['status'] ?? 'process'; $isCompleted = ($txStatus === 'completed'); $isAdmin = ($_SESSION['role'] ?? '') === 'admin'; ?>
                                            <form method="POST" class="d-flex gap-2 align-items-center">
                                                <input type="hidden" name="record_id" value="<?= $r['id'] ?>">
                                                <input type="hidden" name="samsat_cost">
                                                <input type="hidden" name="service_fee">
                                                <input type="hidden" name="down_payment">
                                                <button type="submit" name="update_costs" class="btn btn-primary btn-sm" <?= ($isCompleted && !$isAdmin) ? 'disabled' : '' ?> title="Simpan Biaya"><i class="bi bi-check"></i></button>
                                                <button type="submit" name="set_process" class="btn btn-warning btn-sm" <?= ($isCompleted && !$isAdmin) ? 'disabled' : '' ?> title="Set Proses"><i class="bi bi-arrow-repeat"></i></button>
                                                <button type="button" class="btn btn-success btn-sm" <?= ($isCompleted && !$isAdmin) ? 'disabled' : '' ?> title="Selesai Transaksi" onclick="openCompleteModal(this)"><i class="bi bi-check2-circle"></i></button>
                                                <?php 
                                                    $raw = $r['whatsapp_number'] ?? '';
                                                    $num = preg_replace('/\D+/', '', $raw);
                                                    if (strpos($num, '+') === 0) { $num = substr($num, 1); }
                                                    if (strpos($num, '62') === 0) { $wa = $num; }
                                                    else if (strpos($num, '0') === 0) { $wa = '62' . substr($num, 1); }
                                                    else { $wa = '62' . $num; }
                                                    $serviceLabel = ($r['samsat_type'] === 'annual') ? 'Tahunan' : '5 Tahunan';
                                                    $s = number_format((float)($r['samsat_cost'] ?? 0), 0, '.', ',');
                                                    $f = number_format((float)($r['service_fee'] ?? 0), 0, '.', ',');
                                                    $d = number_format((float)($r['down_payment'] ?? 0), 0, '.', ',');
                                                    $t = number_format((float)(($r['samsat_cost'] ?? 0)+($r['service_fee'] ?? 0)-($r['down_payment'] ?? 0)), 0, '.', ',');
                                                    $msg = "Nota Transaksi SAMSAT\nNo Polisi: {$r['license_plate']}\nPemilik: {$r['owner_name']}\nLayanan: {$serviceLabel}\nBiaya SAMSAT: Rp {$s}\nBiaya Jasa: Rp {$f}\nDP: Rp {$d}\nTotal: Rp {$t}\nTerima kasih.";
                                                    $waLink = "https://wa.me/{$wa}?text=" . urlencode($msg);
                                                ?>
                                                <?php if (!empty($num)): ?>
                                                    <a href="<?= $waLink ?>" target="_blank" class="btn btn-outline-success btn-sm" title="Kirim Nota WhatsApp"><i class="bi bi-whatsapp"></i></a>
                                                <?php endif; ?>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="13" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox" style="font-size: 2rem;"></i>
                                        <p class="mb-0 mt-2">Tidak ada data transaksi</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= $BASE ?>/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script>
        function formatCommas(val) { val = (val || '').replace(/[^0-9]/g, ''); if (val === '') return ''; return val.replace(/\B(?=(\d{3})+(?!\d))/g, ','); }
        function parseNumber(val) { val = (val || '').replace(/,/g, ''); var n = parseFloat(val); return isNaN(n) ? 0 : n; }
        document.querySelectorAll('tbody tr').forEach(function(row){
            const inputs = row.querySelectorAll('.money-input');
            const totalEl = row.querySelector('td:nth-child(12) input');
            const form = row.querySelector('form');
            const isCompleted = row.querySelector('td:nth-child(13) form button[disabled]') !== null;
            const isAdmin = <?= (($_SESSION['role'] ?? '') === 'admin') ? 'true' : 'false' ?>;
            if (isCompleted && !isAdmin) {
                inputs.forEach(inp => inp.setAttribute('disabled','disabled'));
            }
            function updateTotal() {
                let s = 0, f = 0, d = 0;
                inputs.forEach(function(inp){
                    const name = inp.dataset.name;
                    const val = parseNumber(inp.value);
                    if (name === 'samsat_cost') s = val;
                    if (name === 'service_fee') f = val;
                    if (name === 'down_payment') d = val;
                });
                totalEl.value = formatCommas(String(Math.round(s + f - d)));
            }
            inputs.forEach(function(inp){
                inp.value = formatCommas(inp.value);
            });
            inputs.forEach(function(inp){
                inp.addEventListener('input', function(e){
                    const cursorPos = e.target.selectionStart;
                    const beforeLen = e.target.value.length;
                    e.target.value = formatCommas(e.target.value);
                    const afterLen = e.target.value.length;
                    if (typeof cursorPos === 'number') {
                        e.target.selectionStart = e.target.selectionEnd = cursorPos + (afterLen - beforeLen);
                    }
                    updateTotal();
                });
            });
            if (form) {
                form.addEventListener('submit', function(e){
                    const sField = form.querySelector('input[name="samsat_cost"]');
                    const fField = form.querySelector('input[name="service_fee"]');
                    const dField = form.querySelector('input[name="down_payment"]');
                    let s = 0, f = 0, d = 0;
                    inputs.forEach(function(inp){
                        const name = inp.dataset.name;
                        const val = parseNumber(inp.value);
                        if (name === 'samsat_cost') s = val;
                        if (name === 'service_fee') f = val;
                        if (name === 'down_payment') d = val;
                    });
                    sField.value = s;
                    fField.value = f;
                    dField.value = d;
                });
            }
            updateTotal();
        });
        setTimeout(function() {
            document.querySelectorAll('.alert').forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
    <!-- Complete Modal -->
    <div class="modal fade" id="completeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="bi bi-check2-circle"></i> Selesaikan Transaksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Metode Pembayaran</label>
                        <select class="form-select" id="payment_method">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nomor Nota</label>
                        <input type="text" class="form-control" id="note_number" readonly>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-success" id="confirmComplete">Selesaikan</button>
                </div>
            </div>
        </div>
    </div>
    <script>
        let modalFormRef = null;
        function genNoteNumber(recordId) {
            const now = new Date();
            const y = now.getFullYear();
            const m = String(now.getMonth()+1).padStart(2,'0');
            const d = String(now.getDate()).padStart(2,'0');
            const hh = String(now.getHours()).padStart(2,'0');
            const mm = String(now.getMinutes()).padStart(2,'0');
            const ss = String(now.getSeconds()).padStart(2,'0');
            return `TX-${y}${m}${d}-${hh}${mm}${ss}-${recordId}`;
        }
        function openCompleteModal(btn) {
            const row = btn.closest('tr');
            modalFormRef = row.querySelector('form');
            const recordId = modalFormRef.querySelector('input[name="record_id"]').value;
            document.getElementById('payment_method').value = 'cash';
            document.getElementById('note_number').value = genNoteNumber(recordId);
            const modal = new bootstrap.Modal(document.getElementById('completeModal'));
            modal.show();
        }
        document.getElementById('confirmComplete').addEventListener('click', function(){
            if (!modalFormRef) return;
            // ensure hidden fields exist
            let pm = modalFormRef.querySelector('input[name="payment_method"]');
            let nn = modalFormRef.querySelector('input[name="note_number"]');
            let action = modalFormRef.querySelector('input[name="set_completed"]');
            if (!pm) { pm = document.createElement('input'); pm.type='hidden'; pm.name='payment_method'; modalFormRef.appendChild(pm); }
            if (!nn) { nn = document.createElement('input'); nn.type='hidden'; nn.name='note_number'; modalFormRef.appendChild(nn); }
            if (!action) { action = document.createElement('input'); action.type='hidden'; action.name='set_completed'; action.value='1'; modalFormRef.appendChild(action); }
            pm.value = document.getElementById('payment_method').value;
            nn.value = document.getElementById('note_number').value;
            // fill cost hidden fields before submit
            const inputs = modalFormRef.closest('tr').querySelectorAll('.money-input');
            const sField = modalFormRef.querySelector('input[name="samsat_cost"]');
            const fField = modalFormRef.querySelector('input[name="service_fee"]');
            const dField = modalFormRef.querySelector('input[name="down_payment"]');
            function parseNumber(val){ val = (val || '').replace(/,/g,''); var n = parseFloat(val); return isNaN(n)?0:n; }
            let s=0,f=0,d=0;
            inputs.forEach(function(inp){ const name=inp.dataset.name; const val=parseNumber(inp.value); if(name==='samsat_cost') s=val; if(name==='service_fee') f=val; if(name==='down_payment') d=val; });
            if (sField) sField.value = s; if (fField) fField.value = f; if (dField) dField.value = d;
            modalFormRef.submit();
        });
    </script>
</body>
</html>
