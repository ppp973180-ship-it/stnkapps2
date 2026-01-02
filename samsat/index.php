<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../classes/SamsatService.php';
require_once __DIR__ . '/../classes/VehicleService.php';

$session = new Session();
$session->requireLogin();

$samsatService = new SamsatService();
$vehicleService = new VehicleService();

// Update all statuses before displaying
$samsatService->updateAllStatuses();

// Get filters
$filters = [];
if (isset($_GET['samsat_type']) && $_GET['samsat_type'] !== '') {
    $filters['samsat_type'] = $_GET['samsat_type'];
}
if (isset($_GET['status']) && $_GET['status'] !== '') {
    $filters['status'] = $_GET['status'];
}
if (isset($_GET['brand']) && $_GET['brand'] !== '') {
    $filters['brand'] = $_GET['brand'];
}
if (isset($_GET['year']) && $_GET['year'] !== '') {
    $filters['year'] = (int)$_GET['year'];
}
if (isset($_GET['due_month']) && $_GET['due_month'] !== '') {
    $filters['due_month'] = (int)$_GET['due_month'];
}

// Get SAMSAT records
$samsatRecords = $samsatService->getAllSamsatRecords($filters);

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $recordId = (int)$_POST['record_id'];
    $newStatus = $_POST['new_status'];
    $downPaymentRaw = $_POST['down_payment'] ?? '';
    $downPayment = (float)str_replace(',', '', $downPaymentRaw);
    
    $ok = $samsatService->updateSamsatStatus($recordId, $newStatus);
    if ($newStatus === 'process') {
        $ok = $samsatService->updateSamsatDownPayment($recordId, $downPayment) && $ok;
    }
    if ($ok) {
        $_SESSION['success'] = 'Status berhasil diperbarui!';
        header('Location: index.php?' . $_SERVER['QUERY_STRING']);
        exit();
    } else {
        $_SESSION['error'] = 'Gagal memperbarui status!';
    }
}

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

// Get unique brands for filter dropdown
$brands = ['Honda', 'Yamaha', 'Suzuki', 'Kawasaki', 'TVS', 'Bajaj', 'Viar', 'Toyota', 'Daihatsu', 'Mitsubishi', 'Volkswagen', 'Mercedes-Benz', 'BMW', 'Tesla', 'Wuling', 'Chery', 'Nissan', 'Lainnya'];
$years = range(date('Y'), 1980);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data SAMSAT - SAMSAT STNK Application</title>
    <?php $BASE = AppConfig::baseUrl(); ?>
    <link href="<?= $BASE ?>/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link href="<?= $BASE ?>/assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1e3a8a;
            --secondary-color: #059669;
            --accent-color: #ea580c;
            --light-bg: #f8fafc;
            --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        body {
            background: var(--light-bg);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, #1e40af 100%);
            box-shadow: var(--card-shadow);
        }

        .navbar-brand {
            font-weight: 600;
            font-size: 1.25rem;
        }

        .navbar-nav .nav-link {
            color: rgba(255, 255, 255, 0.85) !important;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .navbar-nav .nav-link:hover {
            color: white !important;
            transform: translateY(-1px);
        }

        .main-content {
            padding: 2rem 0;
        }

        .page-header {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
        }

        .page-title {
            color: var(--primary-color);
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
        }

        .card:hover {
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .table {
            margin: 0;
        }

        .table thead th {
            background: var(--primary-color);
            color: white;
            font-weight: 500;
            border: none;
            padding: 1rem;
        }

        .table tbody tr {
            transition: background-color 0.3s ease;
        }

        .table tbody tr:hover {
            background-color: #f8fafc;
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
            border-color: #e2e8f0;
        }

        .btn-primary {
            background: var(--primary-color);
            border: none;
            border-radius: 10px;
            padding: 0.5rem 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: #1e40af;
            transform: translateY(-1px);
        }

        .btn-warning {
            background: var(--accent-color);
            border: none;
            border-radius: 10px;
            padding: 0.25rem 0.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-warning:hover {
            background: #dc2626;
            transform: translateY(-1px);
        }

        .btn-success {
            background: var(--secondary-color);
            border: none;
            border-radius: 10px;
            padding: 0.25rem 0.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-success:hover {
            background: #047857;
            transform: translateY(-1px);
        }

        .btn-info {
            background: #0ea5e9;
            border: none;
            border-radius: 10px;
            padding: 0.25rem 0.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-info:hover {
            background: #0284c7;
            transform: translateY(-1px);
        }

        .alert {
            border-radius: 10px;
            border: none;
        }

        .badge {
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
            font-weight: 500;
        }

        .badge-active {
            background: #dcfce7;
            color: #166534;
        }

        .badge-upcoming {
            background: #fef3c7;
            color: #d97706;
        }

        .badge-overdue {
            background: #fee2e2;
            color: #dc2626;
        }

        .badge-completed {
            background: #e0e7ff;
            color: #3730a3;
        }

        .bg-purple {
            background: #7c3aed !important;
            color: #ffffff !important;
        }

        .filter-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
        }

        .form-select, .form-control {
            border-radius: 10px;
            border: 2px solid #e2e8f0;
            padding: 0.5rem 1rem;
            transition: all 0.3s ease;
        }

        .form-select:focus, .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(30, 58, 138, 0.25);
        }

        .days-until-due {
            font-weight: 600;
            font-size: 0.9rem;
        }

        .days-overdue {
            color: #dc2626;
        }

        .days-upcoming {
            color: #d97706;
        }

        .days-active {
            color: #059669;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1rem 0;
            }
            
            .page-header {
                padding: 1rem;
            }
            
            .table-responsive {
                font-size: 0.9rem;
            }
            
            .filter-section {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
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
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $BASE ?>/dashboard.php">
                            <i class="bi bi-house-door"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $BASE ?>/vehicles/index.php">
                            <i class="bi bi-bicycle"></i> Kendaraan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="<?= $BASE ?>/samsat/index.php">
                            <i class="bi bi-calendar-check"></i> SAMSAT
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $BASE ?>/reports/index.php">
                            <i class="bi bi-file-earmark-text"></i> Laporan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $BASE ?>/transactions/index.php">
                            <i class="bi bi-receipt"></i> Transaksi
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['username']) ?>
                            <span class="badge bg-light text-dark ms-1"><?= ucfirst($_SESSION['role']) ?></span>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?= $BASE ?>/logout.php">
                                <i class="bi bi-box-arrow-right"></i> Logout
                            </a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid main-content">
        <!-- Page Header -->
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="page-title">
                        <i class="bi bi-calendar-check"></i> Data SAMSAT
                    </h1>
                    <p class="text-muted mb-0">Kelola jadwal dan status layanan SAMSAT</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="<?= $BASE ?>/samsat/create.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Tambah SAMSAT
                    </a>
                </div>
            </div>
        </div>

        <!-- Alerts -->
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

        <!-- Filter Section -->
        <div class="filter-section">
            <h5 class="mb-3">
                <i class="bi bi-funnel"></i> Filter Data
            </h5>
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label for="samsat_type" class="form-label">Jenis SAMSAT</label>
                    <select class="form-select" id="samsat_type" name="samsat_type">
                        <option value="">Semua</option>
                        <option value="annual" <?= (($_GET['samsat_type'] ?? '') == 'annual') ? 'selected' : '' ?>>
                            Tahunan
                        </option>
                        <option value="five_year" <?= (($_GET['samsat_type'] ?? '') == 'five_year') ? 'selected' : '' ?>>
                            5 Tahunan
                        </option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">Semua</option>
                        <option value="active" <?= (($_GET['status'] ?? '') == 'active') ? 'selected' : '' ?>>
                            Aktif
                        </option>
                        <option value="upcoming" <?= (($_GET['status'] ?? '') == 'upcoming') ? 'selected' : '' ?>>
                            Mendekati
                        </option>
                        <option value="overdue" <?= (($_GET['status'] ?? '') == 'overdue') ? 'selected' : '' ?>>
                            Terlambat
                        </option>
                        <option value="completed" <?= (($_GET['status'] ?? '') == 'completed') ? 'selected' : '' ?>>
                            Selesai
                        </option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="brand" class="form-label">Merk</label>
                    <select class="form-select" id="brand" name="brand">
                        <option value="">Semua</option>
                        <?php foreach ($brands as $brand): ?>
                            <option value="<?= htmlspecialchars($brand) ?>" 
                                    <?= (($_GET['brand'] ?? '') == $brand) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($brand) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="year" class="form-label">Tahun Kendaraan</label>
                    <select class="form-select" id="year" name="year">
                        <option value="">Semua</option>
                        <?php foreach ($years as $year): ?>
                            <option value="<?= $year ?>" 
                                    <?= (($_GET['year'] ?? '') == $year) ? 'selected' : '' ?>>
                                <?= $year ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="due_month" class="form-label">Bulan Jatuh Tempo</label>
                    <select class="form-select" id="due_month" name="due_month">
                        <option value="">Semua</option>
                        <?php for ($month = 1; $month <= 12; $month++): ?>
                            <option value="<?= $month ?>" 
                                    <?= (($_GET['due_month'] ?? '') == $month) ? 'selected' : '' ?>>
                                <?= date('F', mktime(0, 0, 0, $month, 1)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-9 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="bi bi-search"></i> Filter
                    </button>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-clockwise"></i> Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- SAMSAT Records Table -->
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nomor Polisi</th>
                                <th>Nama Pemilik</th>
                                <th>Tipe Motor</th>
                                <th>Jenis SAMSAT</th>
                                <th>Tanggal Jatuh Tempo</th>
                                <th>Sisa Hari</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($samsatRecords) > 0): ?>
                                <?php foreach ($samsatRecords as $index => $record): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($record['license_plate']) ?></strong>
                                        </td>
                                        <td><?= htmlspecialchars($record['owner_name']) ?></td>
                                        <td><?= htmlspecialchars($record['motorcycle_type'] ?? '-') ?></td>
                                        <td>
                                            <?php if ($record['samsat_type'] === 'annual'): ?>
                                                <span class="badge bg-primary">Tahunan</span>
                                            <?php else: ?>
                                                <span class="badge bg-purple">5 Tahunan</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= date('d/m/Y', strtotime($record['due_date'])) ?>
                                        </td>
                                        <td>
                                            <?php if ($record['days_until_due'] < 0): ?>
                                                <span class="days-until-due days-overdue">
                                                    Terlambat <?= abs($record['days_until_due']) ?> hari
                                                </span>
                                            <?php elseif ($record['days_until_due'] <= 7): ?>
                                                <span class="days-until-due days-upcoming">
                                                    H-<?= $record['days_until_due'] ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="days-until-due days-active">
                                                    <?= $record['days_until_due'] ?> hari
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($record['status'] === 'active'): ?>
                                                <span class="badge badge-active">Aktif</span>
                                            <?php elseif ($record['status'] === 'upcoming'): ?>
                                                <span class="badge badge-upcoming">Mendekati</span>
                                            <?php elseif ($record['status'] === 'overdue'): ?>
                                                <span class="badge badge-overdue">Terlambat</span>
                                            <?php else: ?>
                                                <span class="badge badge-completed">Selesai</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button type="button" class="btn btn-warning btn-sm" 
                                                        onclick="updateStatus(<?= $record['id'] ?>, '<?= $record['status'] ?>', this)" 
                                                        title="Update Status"
                                                        data-samsat-cost="<?= isset($record['samsat_cost']) ? (float)$record['samsat_cost'] : 0 ?>"
                                                        data-service-fee="<?= isset($record['service_fee']) ? (float)$record['service_fee'] : 0 ?>"
                                                        data-down-payment="<?= isset($record['down_payment']) ? (float)$record['down_payment'] : 0 ?>">
                                                    <i class="bi bi-arrow-repeat"></i>
                                                </button>
                                                <a href="<?= $BASE ?>/samsat/create.php?vehicle_id=<?= $record['vehicle_id'] ?>" 
                                                   class="btn btn-success btn-sm" title="Tambah Baru">
                                                    <i class="bi bi-plus"></i>
                                                </a>
                                                <?php 
                                                    $raw = $record['whatsapp_number'] ?? '';
                                                    $num = preg_replace('/\D+/', '', $raw);
                                                    if (strpos($num, '+') === 0) { $num = substr($num, 1); }
                                                    if (strpos($num, '62') === 0) { $wa = $num; }
                                                    else if (strpos($num, '0') === 0) { $wa = '62' . substr($num, 1); }
                                                    else { $wa = '62' . $num; }
                                                    $serviceLabel = ($record['samsat_type'] === 'annual') ? 'Tahunan' : '5 Tahunan';
                                                    $due = date('d/m/Y', strtotime($record['due_date']));
                                                    $msg = "Salam sejahtera Bpk/Ibu {$record['owner_name']},\nSTNK kendaraan {$record['license_plate']} Anda akan jatuh tempo pada {$due}.\nLayanan: {$serviceLabel}.\nSilakan hubungi kami untuk proses perpanjangan STNK anda.\n\nTerima kasih,\nNaditya Biro Jasa";
                                                    $waLink = "https://wa.me/{$wa}?text=" . urlencode($msg);
                                                ?>
                                                <?php if (!empty($num)): ?>
                                                    <a href="<?= $waLink ?>" target="_blank" class="btn btn-outline-success btn-sm" title="Kirim WhatsApp">
                                                        <i class="bi bi-whatsapp"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox" style="font-size: 2rem;"></i>
                                        <p class="mb-0 mt-2">Tidak ada data SAMSAT</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Update Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title">
                        <i class="bi bi-arrow-repeat"></i> Update Status SAMSAT
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="record_id" id="recordId">
                        <div class="mb-3">
                            <label for="new_status" class="form-label">Status Baru</label>
                            <select class="form-select" id="new_status" name="new_status" required>
                                <option value="active">Aktif</option>
                                <option value="upcoming">Mendekati</option>
                                <option value="overdue">Terlambat</option>
                                <option value="completed">Selesai</option>
                             </select>
                        </div>
                        <div id="dpSection" class="mb-3" style="display:none;">
                            <label for="down_payment" class="form-label">DP / Down Payment</label>
                            <input type="text" class="form-control" id="down_payment" name="down_payment" inputmode="numeric" placeholder="0">
                            <small class="text-muted" id="dpTotalInfo"></small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="update_status" class="btn btn-primary">
                            <i class="bi bi-check"></i> Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="<?= $BASE ?>/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script>
        function formatCommas(val) {
            val = (val || '').replace(/[^0-9]/g, '');
            if (val === '') return '';
            return val.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        }
        function parseNumber(val) {
            val = (val || '').replace(/,/g, '');
            var n = parseFloat(val);
            return isNaN(n) ? 0 : n;
        }
        let modalCosts = { samsat: 0, fee: 0 };
        function updateStatus(recordId, currentStatus, btn) {
            document.getElementById('recordId').value = recordId;
            document.getElementById('new_status').value = currentStatus;
            if (btn && btn.dataset) {
                modalCosts.samsat = parseFloat(btn.dataset.samsatCost || '0') || 0;
                modalCosts.fee = parseFloat(btn.dataset.serviceFee || '0') || 0;
            }
            const statusSel = document.getElementById('new_status');
            const dpSec = document.getElementById('dpSection');
            const dpInput = document.getElementById('down_payment');
            const dpInfo = document.getElementById('dpTotalInfo');
            let initialDP = 0;
            if (btn && btn.dataset && typeof btn.dataset.downPayment !== 'undefined') {
                initialDP = parseFloat(btn.dataset.downPayment || '0') || 0;
                dpInput.value = formatCommas(String(initialDP));
            }
            function refreshDp() {
                const dp = parseNumber(dpInput.value);
                const total = Math.max(0, Math.round(modalCosts.samsat + modalCosts.fee - dp));
                dpInput.value = formatCommas(dpInput.value);
                dpInfo.textContent = 'Total setelah DP: ' + formatCommas(String(total));
            }
            statusSel.onchange = function() {
                dpSec.style.display = (this.value === 'process') ? '' : 'none';
                if (this.value === 'process' && parseNumber(dpInput.value) === 0 && initialDP > 0) {
                    dpInput.value = formatCommas(String(initialDP));
                }
                refreshDp();
            };
            dpInput.addEventListener('input', refreshDp);
            dpSec.style.display = (currentStatus === 'process') ? '' : 'none';
            refreshDp();
            
            const modal = new bootstrap.Modal(document.getElementById('statusModal'));
            modal.show();
        }

        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Add hover effects to table rows
        document.querySelectorAll('.table tbody tr').forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.backgroundColor = '#f8fafc';
            });
            
            row.addEventListener('mouseleave', function() {
                this.style.backgroundColor = '';
            });
        });
    </script>
</body>
</html>
