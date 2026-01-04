<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../classes/VehicleService.php';

$session = new Session();
$session->requireLogin();
$session->requireAdmin();

$vehicleService = new VehicleService();

// Get vehicle ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get vehicle data
$vehicle = $vehicleService->getVehicleById($id);
if (!$vehicle) {
    $_SESSION['error'] = 'Kendaraan tidak ditemukan!';
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'license_plate' => $_POST['license_plate'] ?? '',
        'owner_name' => $_POST['owner_name'] ?? '',
        'whatsapp_number' => $_POST['whatsapp_number'] ?? '',
        'address' => $_POST['address'] ?? '',
        'motorcycle_brand' => $_POST['motorcycle_brand'] ?? '',
        'motorcycle_type' => $_POST['motorcycle_type'] ?? '',
        'motorcycle_year' => $_POST['motorcycle_year'] ?? '',
        'motorcycle_color' => $_POST['motorcycle_color'] ?? ''
    ];

    // Validation
    $errors = [];
    if (empty($data['license_plate'])) {
        $errors[] = 'Nomor polisi wajib diisi!';
    }
    if (empty($data['owner_name'])) {
        $errors[] = 'Nama pemilik wajib diisi!';
    }
    if (empty($data['whatsapp_number'])) {
        $errors[] = 'Nomor WhatsApp wajib diisi!';
    }
    if (empty($data['motorcycle_brand'])) {
        $errors[] = 'Merk motor wajib diisi!';
    }
    if (empty($data['motorcycle_type'])) {
        $errors[] = 'Tipe motor wajib diisi!';
    }
    if (empty($data['motorcycle_year'])) {
        $errors[] = 'Tahun motor wajib diisi!';
    }

    if (empty($errors)) {
        $result = $vehicleService->updateVehicle($id, $data);
        if ($result) {
            $_SESSION['success'] = 'Kendaraan berhasil diperbarui!';
            header('Location: index.php');
            exit();
        } else {
            $error = 'Gagal memperbarui kendaraan. Nomor polisi mungkin sudah terdaftar!';
        }
    } else {
        $error = implode('<br>', $errors);
    }
} else {
    // Populate form with existing data
    $_POST['license_plate'] = $vehicle['license_plate'];
    $_POST['owner_name'] = $vehicle['owner_name'];
    $_POST['whatsapp_number'] = $vehicle['whatsapp_number'];
    $_POST['address'] = $vehicle['address'] ?? '';
    $_POST['motorcycle_brand'] = $vehicle['motorcycle_brand'];
    $_POST['motorcycle_type'] = $vehicle['motorcycle_type'];
    $_POST['motorcycle_year'] = $vehicle['motorcycle_year'];
    $_POST['motorcycle_color'] = $vehicle['motorcycle_color'] ?? '';
}

// Get common motorcycle brands for dropdown
$brands = ['Honda', 'Yamaha', 'Suzuki', 'Kawasaki', 'TVS', 'Bajaj', 'Viar', 'Toyota', 'Daihatsu', 'Mitsubishi', 'Volkswagen', 'Mercedes-Benz', 'BMW', 'Tesla', 'Wuling', 'Chery', 'Nissan', 'Lainnya'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Kendaraan - SAMSAT STNK Application</title>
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
                        <a class="nav-link active" href="/vehicles/index.php">
                            <i class="bi bi-bicycle"></i> Kendaraan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/samsat/index.php">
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
                        <i class="bi bi-pencil"></i> Edit Kendaraan
                    </h1>
                    <p class="text-muted mb-0">Perbarui data kendaraan dan pemilik</p>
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

        <!-- Current Vehicle Info -->
        <div class="vehicle-info">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h5 class="mb-1">
                        <i class="bi bi-truck"></i> <?= htmlspecialchars($vehicle['license_plate']) ?>
                    </h5>
                    <p class="mb-0">
                        <?= htmlspecialchars($vehicle['motorcycle_brand']) ?> <?= htmlspecialchars($vehicle['motorcycle_type']) ?> (<?= htmlspecialchars($vehicle['motorcycle_year']) ?>)
                    </p>
                </div>
                <div class="col-md-4 text-md-end">
                    <small>Pemilik: <?= htmlspecialchars($vehicle['owner_name']) ?></small>
                </div>
            </div>
        </div>

        <!-- Form -->
        <div class="card">
            <div class="card-body p-4">
                <form method="POST" action="">
                    <!-- Vehicle Information -->
                    <div class="form-section">
                        <h5 class="form-section-title">
                            <i class="bi bi-truck"></i> Informasi Kendaraan
                        </h5>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="license_plate" class="form-label">
                                        <i class="bi bi-card-text"></i> Nomor Polisi
                                    </label>
                                    <input type="text" class="form-control" id="license_plate" name="license_plate" 
                                           value="<?= htmlspecialchars($_POST['license_plate'] ?? '') ?>" 
                                           placeholder="Contoh: B1234XYZ" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="motorcycle_year" class="form-label">
                                        <i class="bi bi-calendar"></i> Tahun Kendaraan
                                    </label>
                                    <select class="form-select" id="motorcycle_year" name="motorcycle_year" required>
                                        <option value="">Pilih Tahun</option>
                                        <?php for ($year = date('Y'); $year >= 1980; $year--): ?>
                                            <option value="<?= $year ?>" 
                                                    <?= (($_POST['motorcycle_year'] ?? '') == $year) ? 'selected' : '' ?>>
                                                <?= $year ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="motorcycle_brand" class="form-label">
                                        <i class="bi bi-building"></i> Merk Motor
                                    </label>
                                    <select class="form-select" id="motorcycle_brand" name="motorcycle_brand" required>
                                        <option value="">Pilih Merk</option>
                                        <?php foreach ($brands as $brand): ?>
                                            <option value="<?= htmlspecialchars($brand) ?>" 
                                                    <?= (($_POST['motorcycle_brand'] ?? '') == $brand) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($brand) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="motorcycle_type" class="form-label">
                                        <i class="bi bi-gear"></i> Tipe Motor
                                    </label>
                                    <input type="text" class="form-control" id="motorcycle_type" name="motorcycle_type" 
                                           value="<?= htmlspecialchars($_POST['motorcycle_type'] ?? '') ?>" 
                                           placeholder="Contoh: Beat, Vario, Jupiter" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="motorcycle_color" class="form-label">
                                        <i class="bi bi-palette"></i> Warna Motor
                                    </label>
                                    <input type="text" class="form-control" id="motorcycle_color" name="motorcycle_color" 
                                           value="<?= htmlspecialchars($_POST['motorcycle_color'] ?? '') ?>" 
                                           placeholder="Contoh: Hitam, Merah, Putih">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Owner Information -->
                    <div class="form-section">
                        <h5 class="form-section-title">
                            <i class="bi bi-person"></i> Informasi Pemilik
                        </h5>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="owner_name" class="form-label">
                                        <i class="bi bi-person-fill"></i> Nama Pemilik
                                    </label>
                                    <input type="text" class="form-control" id="owner_name" name="owner_name" 
                                           value="<?= htmlspecialchars($_POST['owner_name'] ?? '') ?>" 
                                           placeholder="Masukkan nama lengkap pemilik" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="whatsapp_number" class="form-label">
                                        <i class="bi bi-whatsapp"></i> Nomor WhatsApp
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">+62</span>
                                        <input type="tel" class="form-control" id="whatsapp_number" name="whatsapp_number" 
                                               value="<?= htmlspecialchars($_POST['whatsapp_number'] ?? '') ?>" 
                                               placeholder="81234567890" required>
                                    </div>
                                    <small class="text-muted">Masukkan nomor tanpa 0 di depan</small>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="address" class="form-label">
                                        <i class="bi bi-geo-alt"></i> Alamat
                                    </label>
                                    <textarea class="form-control" id="address" name="address" rows="2" 
                                              placeholder="Masukkan alamat lengkap pemilik"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="row">
                        <div class="col-md-6">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-check-circle"></i> Perbarui Kendaraan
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

        // Format WhatsApp number input
        document.getElementById('whatsapp_number').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, ''); // Remove non-digits
            if (value.startsWith('0')) {
                value = value.substring(1); // Remove leading 0
            }
            if (value.startsWith('62')) {
                value = value.substring(2); // Remove leading 62
            }
            e.target.value = value;
        });

        // Format license plate input
        document.getElementById('license_plate').addEventListener('input', function(e) {
            let value = e.target.value.toUpperCase();
            value = value.replace(/[^A-Z0-9 ]/g, '');
            e.target.value = value;
        });

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const whatsapp = document.getElementById('whatsapp_number').value;
            const license = document.getElementById('license_plate').value;
            
            if (whatsapp.length < 8 || whatsapp.length > 15) {
                e.preventDefault();
                alert('Nomor WhatsApp harus antara 8-15 digit!');
                return false;
            }
            
            if (license.length < 4) {
                e.preventDefault();
                alert('Nomor polisi terlalu pendek!');
                return false;
            }
        });
    </script>
</body>
</html>
