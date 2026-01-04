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

$selectedVehicle = null;
$selectedRecord = null;
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['select_vehicle'])) {
    $vid = (int)($_POST['vehicle_id'] ?? 0);
    if ($vid > 0) {
        $_SESSION['selected_vehicle_id'] = $vid;
        $success = 'Kendaraan dipilih';
    } else {
        $error = 'Pilih kendaraan terlebih dahulu';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_customer_vehicle'])) {
    $data = [
        'owner_name' => trim($_POST['owner_name'] ?? ''),
        'whatsapp_number' => trim($_POST['whatsapp_number'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'license_plate' => trim($_POST['license_plate'] ?? ''),
        'motorcycle_brand' => trim($_POST['motorcycle_brand'] ?? ''),
        'motorcycle_type' => trim($_POST['motorcycle_type'] ?? ''),
        'motorcycle_year' => (int)($_POST['motorcycle_year'] ?? 0),
        'motorcycle_color' => trim($_POST['motorcycle_color'] ?? '')
    ];
    if ($data['owner_name'] && $data['whatsapp_number'] && $data['license_plate'] && $data['motorcycle_brand'] && $data['motorcycle_type'] && $data['motorcycle_year']) {
        if ($vehicleService->createVehicle($data)) {
            $pdo = (new Database())->connect();
            $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE license_plate = ? LIMIT 1");
            $stmt->execute([$data['license_plate']]);
            $row = $stmt->fetch();
            if ($row && isset($row['id'])) {
                $_SESSION['selected_vehicle_id'] = (int)$row['id'];
            }
            $success = 'Customer & Kendaraan baru disimpan';
        } else {
            $error = 'Gagal menyimpan data baru';
        }
    } else {
        $error = 'Lengkapi semua data wajib';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_process'])) {
    $vehicleId = (int)($_SESSION['selected_vehicle_id'] ?? 0);
    $samsatType = $_POST['samsat_type'] ?? 'annual';
    $dueDate = $_POST['due_date'] ?? date('Y-m-d');
    $samsatCost = (float)str_replace(',', '', $_POST['samsat_cost'] ?? '0');
    $serviceFee = (float)str_replace(',', '', $_POST['samsat_fee'] ?? '0');
    $downPayment = (float)str_replace(',', '', $_POST['down_payment'] ?? '0');
    if ($vehicleId > 0) {
        $recordId = $samsatService->createSamsatRecord([
            'vehicle_id' => $vehicleId,
            'samsat_type' => $samsatType,
            'due_date' => $dueDate,
            'samsat_cost' => $samsatCost,
            'service_fee' => $serviceFee,
            'down_payment' => $downPayment
        ]);
        if ($recordId) {
            $_SESSION['selected_record_id'] = (int)$recordId;
            $txService->upsertProcess($recordId, $samsatCost, $serviceFee, $downPayment, $operatorId);
            $samsatService->updateSamsatStatus($recordId, 'process');
            $_SESSION['success'] = 'Transaksi diset ke Proses';
            header('Location: status.php?status=process');
            exit();
        } else {
            $error = 'Gagal membuat transaksi';
        }
    } else {
        $error = 'Pilih atau buat kendaraan terlebih dahulu';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_payment'])) {
    $recordId = (int)($_SESSION['selected_record_id'] ?? 0);
    $amount = (float)str_replace(',', '', $_POST['payment_amount'] ?? '0');
    $method = $_POST['payment_method'] ?? 'cash';
    if ($recordId > 0 && $amount > 0) {
        $txId = $txService->getOrCreateTransactionId($recordId, $operatorId);
        if ($txService->addPayment($txId, $amount, $method)) {
            $success = 'Pembayaran ditambahkan';
        } else {
            $error = 'Gagal menambahkan pembayaran';
        }
    } else {
        $error = 'Nominal pembayaran tidak valid';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['finish_transaction'])) {
    $recordId = (int)($_SESSION['selected_record_id'] ?? 0);
    $method = $_POST['final_payment_method'] ?? 'cash';
    if ($recordId > 0) {
        $pdo = (new Database())->connect();
        $stmt = $pdo->prepare("SELECT samsat_cost, service_fee, down_payment FROM samsat_records WHERE id = ?");
        $stmt->execute([$recordId]);
        $row = $stmt->fetch();
        $total = ((float)$row['samsat_cost'] + (float)$row['service_fee'] - (float)$row['down_payment']);
        $txId = $txService->getOrCreateTransactionId($recordId, $operatorId);
        $paid = $txService->getPaymentSum($txId);
        if (round($paid,2) >= round($total,2)) {
            $note = $txService->generateInvoiceNumber();
            $ok = $txService->complete($recordId, (float)$row['samsat_cost'], (float)$row['service_fee'], (float)$row['down_payment'], $operatorId, $method, $note);
            $ok = $samsatService->updateSamsatStatus($recordId, 'completed') && $ok;
            if ($ok) {
                $_SESSION['success'] = 'Transaksi selesai';
                unset($_SESSION['selected_vehicle_id'], $_SESSION['selected_record_id']);
                header('Location: index.php');
                exit();
            } else {
                $error = 'Gagal menyelesaikan transaksi';
            }
        } else {
            $error = 'Total belum lunas';
        }
    }
}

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

if (isset($_SESSION['selected_vehicle_id'])) {
    $selectedVehicle = $vehicleService->getVehicleById((int)$_SESSION['selected_vehicle_id']);
}
if (isset($_SESSION['selected_record_id'])) {
    $selectedRecord = $samsatService->getSamsatById((int)$_SESSION['selected_record_id']);
}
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
                    <p class="text-muted mb-0">Workflow transaksi: pilih/buat customer → pilih layanan → pembayaran</p>
                </div>
                <div class="col-md-6 text-md-end mt-3 mt-md-0">
                    <a href="<?= $BASE ?>/transactions/status.php" class="btn btn-outline-primary">
                        <i class="bi bi-activity"></i> Status Transaksi
                    </a>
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
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <h5 class="mb-3">Pilih Customer/Kendaraan</h5>
                        <form method="POST" class="mb-3 d-flex gap-2">
                            <input type="text" name="search" class="form-control" placeholder="Cari nama/plat/merk" value="<?= htmlspecialchars($_POST['search'] ?? '') ?>">
                            <button class="btn btn-outline-primary" name="do_search" value="1">Cari</button>
                        </form>
                        <form method="POST">
                            <div class="list-group" style="max-height: 320px; overflow:auto;">
                                <?php 
                                    $search = $_POST['search'] ?? '';
                                    $limit = ($search && trim($search) !== '') ? 50 : 9;
                                    $vehicles = $vehicleService->getAllVehicles($search, $limit, 0);
                                    foreach ($vehicles as $v):
                                ?>
                                    <label class="list-group-item d-flex align-items-center justify-content-between">
                                        <div>
                                            <input class="form-check-input me-2" type="radio" name="vehicle_id" value="<?= $v['id'] ?>" <?= (isset($selectedVehicle['id']) && $selectedVehicle['id']==$v['id'])?'checked':'' ?>>
                                            <strong><?= htmlspecialchars($v['owner_name']) ?></strong> · <?= htmlspecialchars($v['license_plate']) ?> · <?= htmlspecialchars($v['motorcycle_brand']) ?> · <?= htmlspecialchars($v['motorcycle_type']) ?>
                                        </div>
                                        <span class="badge bg-light text-dark"><?= htmlspecialchars($v['motorcycle_year']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <div class="mt-3">
                                <button class="btn btn-primary" name="select_vehicle" value="1"><i class="bi bi-check-circle"></i> Pilih</button>
                            </div>
                        </form>
                    </div>
                    <div class="col-lg-6">
                        <h5 class="mb-3">Customer Baru</h5>
                        <form method="POST" class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama Pemilik</label>
                                <input type="text" name="owner_name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No. WhatsApp</label>
                                <input type="text" name="whatsapp_number" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Alamat</label>
                                <input type="text" name="address" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Nomor Motor</label>
                                <input type="text" name="license_plate" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Brand</label>
                                <input type="text" name="motorcycle_brand" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Type</label>
                                <input type="text" name="motorcycle_type" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tahun</label>
                                <input type="number" name="motorcycle_year" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Warna</label>
                                <input type="text" name="motorcycle_color" class="form-control">
                            </div>
                            <div class="col-12">
                                <button class="btn btn-success" name="create_customer_vehicle" value="1"><i class="bi bi-plus-circle"></i> Simpan</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php if ($selectedVehicle): ?>
                <hr class="my-4">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <h5 class="mb-3">Data Customer</h5>
                        <div class="p-3 border rounded bg-white">
                            <div><strong><?= htmlspecialchars($selectedVehicle['owner_name']) ?></strong></div>
                            <div><?= htmlspecialchars($selectedVehicle['whatsapp_number']) ?></div>
                            <div><?= htmlspecialchars($selectedVehicle['address']) ?></div>
                            <hr>
                            <div><strong><?= htmlspecialchars($selectedVehicle['license_plate']) ?></strong></div>
                            <div><?= htmlspecialchars($selectedVehicle['motorcycle_brand']) ?> · <?= htmlspecialchars($selectedVehicle['motorcycle_type']) ?> · <?= htmlspecialchars($selectedVehicle['motorcycle_year']) ?></div>
                            <div><?= htmlspecialchars($selectedVehicle['motorcycle_color'] ?? '-') ?></div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <h5 class="mb-3">Detail Layanan & Pembayaran</h5>
                        <form method="POST" class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Jenis Layanan</label>
                                <select name="samsat_type" class="form-select" required>
                                    <option value="annual">Perpanjang Tahunan</option>
                                    <option value="five_year">Perpanjang 5 Tahunan</option>
                                    <option value="name_transfer">Balik Nama</option>
                                    <option value="mutation">Mutasi</option>
                                    <option value="etle_block">Blokir ETLE</option>
                                    <option value="color_change">Ganti Warna</option>
                                    <option value="duplicate_stnk">Duplikat STNK</option>
                                    <option value="other">Lainnya</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Jatuh Tempo</label>
                                <input type="date" name="due_date" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Biaya SAMSAT</label>
                                <input type="text" name="samsat_cost" class="form-control money-input" value="0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Biaya Jasa</label>
                                <input type="text" name="samsat_fee" class="form-control money-input" value="0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Down Payment</label>
                                <input type="text" name="down_payment" class="form-control money-input" value="0">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Total</label>
                                <input type="text" id="calc_total" class="form-control" readonly>
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div id="remaining_label" class="fw-semibold"></div>
                            </div>
                            <div class="col-12 d-flex gap-2">
                                <button class="btn btn-warning" name="create_process" value="1"><i class="bi bi-play-circle"></i> Proses</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
                
            </div>
        </div>
    </div>

    <script src="<?= $BASE ?>/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script>
        function formatCommas(val) { val = (val || '').replace(/[^0-9]/g, ''); if (val === '') return ''; return val.replace(/\B(?=(\d{3})+(?!\d))/g, ','); }
        function parseNumber(val) { val = (val || '').replace(/,/g, ''); var n = parseFloat(val); return isNaN(n) ? 0 : n; }
        document.querySelectorAll('tbody tr').forEach(function(row){
            const totalEl = row.querySelector('td:nth-child(12) input');
            if (!totalEl) return;
            const inputs = row.querySelectorAll('.money-input');
            const form = row.querySelector('form');
            // Operator dapat mengakses semua fitur transaksi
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
    <script>
        (function(){
            function fmt(v){ v=(v||'').replace(/[^0-9]/g,''); if(!v) return ''; return v.replace(/\B(?=(\d{3})+(?!\d))/g, ','); }
            function num(v){ v=(v||'').replace(/,/g,''); var n=parseFloat(v); return isNaN(n)?0:n; }
            function updateCalc(){
                var s = num(document.querySelector('input[name="samsat_cost"]')?.value||'0');
                var f = num(document.querySelector('input[name="samsat_fee"]')?.value||'0');
                var d = num(document.querySelector('input[name="down_payment"]')?.value||'0');
                var t = Math.max(0, Math.round(s+f-d));
                var el = document.getElementById('calc_total'); if (el) el.value = fmt(String(t));
                var rem = document.getElementById('remaining_label'); if (rem) rem.textContent = 'Kekurangan Bayar: Rp ' + fmt(String(t));
            }
            document.querySelectorAll('.money-input').forEach(function(inp){
                inp.addEventListener('input', function(e){
                    var p=e.target.selectionStart; var b=e.target.value.length; e.target.value=fmt(e.target.value); var a=e.target.value.length; if(typeof p==='number'){ e.target.selectionStart=e.target.selectionEnd=p+(a-b); }
                    updateCalc();
                });
                inp.value = fmt(inp.value);
            });
            updateCalc();
        })();
    </script>
</body>
</html>
