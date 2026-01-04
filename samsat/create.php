<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../classes/SamsatService.php';
require_once __DIR__ . '/../classes/VehicleService.php';

$session = new Session();
$session->requireLogin();

$samsatService = new SamsatService();
$vehicleService = new VehicleService();

$error = '';
$success = '';

// Get vehicle_id from URL if provided
$selectedVehicleId = isset($_GET['vehicle_id']) ? (int)$_GET['vehicle_id'] : 0;

// Get all vehicles for dropdown
$vehicles = $vehicleService->getAllVehicles();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'vehicle_id' => $_POST['vehicle_id'] ?? '',
        'samsat_type' => $_POST['samsat_type'] ?? '',
        'due_date' => $_POST['due_date'] ?? ''
    ];

    // Validation
    $errors = [];
    if (empty($data['vehicle_id'])) {
        $errors[] = 'Kendaraan wajib dipilih!';
    }
    if (empty($data['samsat_type'])) {
        $errors[] = 'Jenis SAMSAT wajib dipilih!';
    }
    if (empty($data['due_date'])) {
        $errors[] = 'Tanggal jatuh tempo wajib diisi!';
    }

    if (empty($errors)) {
        $result = $samsatService->createSamsatRecord($data);
        if ($result) {
            $_SESSION['success'] = 'Data SAMSAT berhasil ditambahkan!';
            header('Location: index.php');
            exit();
        } else {
            $error = 'Gagal menambahkan data SAMSAT!';
        }
    } else {
        $error = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah SAMSAT - SAMSAT STNK Application</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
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

        .form-label {
            font-weight: 500;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e2e8f0;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(30, 58, 138, 0.25);
        }

        .btn-primary {
            background: var(--primary-color);
            border: none;
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: #1e40af;
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: #64748b;
            border: none;
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background: #475569;
            transform: translateY(-1px);
        }

        .alert {
            border-radius: 10px;
            border: none;
        }

        .input-group-text {
            background: var(--light-bg);
            border: 2px solid #e2e8f0;
            border-radius: 10px 0 0 10px;
            color: var(--primary-color);
        }

        .form-control:not(:last-child) {
            border-left: none;
            border-radius: 0 10px 10px 0;
        }

        .form-section {
            background: #f1f5f9;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .form-section-title {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .vehicle-info {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #10b981 100%);
            color: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .info-item {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 0.75rem;
        }

        .info-label {
            font-size: 0.8rem;
            opacity: 0.8;
            margin-bottom: 0.25rem;
        }

        .info-value {
            font-weight: 600;
            margin: 0;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1rem 0;
            }
            
            .page-header {
                padding: 1rem;
            }
            
            .form-section {
                padding: 1rem;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="/dashboard.php">
                <i class="bi bi-truck"></i> SAMSAT STNK
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/dashboard.php">
                            <i class="bi bi-house-door"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/vehicles/index.php">
                            <i class="bi bi-bicycle"></i> Kendaraan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="/samsat/index.php">
                            <i class="bi bi-calendar-check"></i> SAMSAT
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/reports/index.php">
                            <i class="bi bi-file-earmark-text"></i> Laporan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/transactions/index.php">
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
                            <li><a class="dropdown-item" href="/logout.php">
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
                        <i class="bi bi-calendar-plus"></i> Tambah SAMSAT
                    </h1>
                    <p class="text-muted mb-0">Tambah jadwal layanan SAMSAT untuk kendaraan</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="index.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>

        <!-- Alerts -->
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Form -->
        <div class="card">
            <div class="card-body p-4">
                <form method="POST" action="">
                    <!-- SAMSAT Information -->
                    <div class="form-section">
                        <h5 class="form-section-title">
                            <i class="bi bi-calendar-check"></i> Informasi SAMSAT
                        </h5>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="vehicle_id" class="form-label">
                                        <i class="bi bi-truck"></i> Kendaraan
                                    </label>
                                    <select class="form-select" id="vehicle_id" name="vehicle_id" required>
                                        <option value="">Pilih Kendaraan</option>
                                        <?php foreach ($vehicles as $vehicle): ?>
                                            <option value="<?= $vehicle['id'] ?>" 
                                                    <?= ($selectedVehicleId == $vehicle['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($vehicle['license_plate']) ?> - 
                                                <?= htmlspecialchars($vehicle['owner_name']) ?> - 
                                                <?= htmlspecialchars($vehicle['motorcycle_brand']) ?> <?= htmlspecialchars($vehicle['motorcycle_type']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="samsat_type" class="form-label">
                                        <i class="bi bi-gear"></i> Jenis SAMSAT
                                    </label>
                                    <select class="form-select" id="samsat_type" name="samsat_type" required>
                                        <option value="">Pilih Jenis</option>
                                        <option value="annual" <?= (($_POST['samsat_type'] ?? '') == 'annual') ? 'selected' : '' ?>>
                                            Tahunan
                                        </option>
                                        <option value="five_year" <?= (($_POST['samsat_type'] ?? '') == 'five_year') ? 'selected' : '' ?>>
                                            5 Tahunan
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="due_date" class="form-label">
                                        <i class="bi bi-calendar-date"></i> Tanggal Jatuh Tempo
                                    </label>
                                    <input type="date" class="form-control" id="due_date" name="due_date" 
                                           value="<?= htmlspecialchars($_POST['due_date'] ?? '') ?>" required>
                                    <small class="text-muted">Pilih tanggal jatuh tempo layanan</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="bi bi-info-circle"></i> Informasi
                                    </label>
                                    <div class="alert alert-info">
                                        <small>
                                            <strong>SAMSAT Tahunan:</strong> Dilakukan setiap 1 tahun sekali<br>
                                            <strong>SAMSAT 5 Tahunan:</strong> Dilakukan setiap 5 tahun sekali
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="row">
                        <div class="col-md-6">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-check-circle"></i> Simpan SAMSAT
                            </button>
                        </div>
                        <div class="col-md-6">
                            <a href="index.php" class="btn btn-secondary w-100">
                                <i class="bi bi-x-circle"></i> Batal
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Set minimum date to today
        document.getElementById('due_date').min = new Date().toISOString().split('T')[0];

        // Auto-calculate due date based on SAMSAT type
        document.getElementById('samsat_type').addEventListener('change', function() {
            const type = this.value;
            const dueDateInput = document.getElementById('due_date');
            
            if (type === 'annual') {
                // Set due date to 1 year from now
                const nextYear = new Date();
                nextYear.setFullYear(nextYear.getFullYear() + 1);
                dueDateInput.value = nextYear.toISOString().split('T')[0];
            } else if (type === 'five_year') {
                // Set due date to 5 years from now
                const nextFiveYears = new Date();
                nextFiveYears.setFullYear(nextFiveYears.getFullYear() + 5);
                dueDateInput.value = nextFiveYears.toISOString().split('T')[0];
            }
        });

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const dueDate = new Date(document.getElementById('due_date').value);
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            if (dueDate < today) {
                e.preventDefault();
                alert('Tanggal jatuh tempo tidak boleh kurang dari hari ini!');
                return false;
            }
        });
    </script>
</body>
</html>
