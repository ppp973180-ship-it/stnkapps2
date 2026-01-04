<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/classes/SamsatService.php';
require_once __DIR__ . '/classes/VehicleService.php';

$session = new Session();
$session->requireLogin();

$samsatService = new SamsatService();
$vehicleService = new VehicleService();

// Update all statuses before getting statistics
$samsatService->updateAllStatuses();

// Get dashboard statistics
$stats = $samsatService->getStatistics();
$recentReminders = $samsatService->getReminders(7);

// Get user info
$currentUser = [
    'username' => $session->get('username'),
    'role' => $session->get('role')
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SAMSAT STNK Application</title>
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

        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            border: none;
            transition: all 0.3s ease;
            height: 100%;
        }

        .stats-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .stats-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin-bottom: 1rem;
        }

        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }

        .stats-label {
            color: #64748b;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .quick-action-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: var(--card-shadow);
            border: none;
            transition: all 0.3s ease;
            text-align: center;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .quick-action-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            color: inherit;
        }

        .quick-action-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            margin: 0 auto 1rem auto;
        }

        .quick-action-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--primary-color);
        }

        .quick-action-desc {
            color: #64748b;
            font-size: 0.9rem;
        }

        .reminder-card {
            background: white;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            border: none;
            overflow: hidden;
        }

        .reminder-header {
            background: linear-gradient(135deg, var(--accent-color) 0%, #f97316 100%);
            color: white;
            padding: 1rem 1.5rem;
            font-weight: 600;
        }

        .reminder-item {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            transition: background-color 0.3s ease;
        }

        .reminder-item:hover {
            background-color: #f8fafc;
        }

        .reminder-item:last-child {
            border-bottom: none;
        }

        .reminder-plate {
            font-weight: 600;
            color: var(--primary-color);
            font-size: 1.1rem;
        }

        .reminder-owner {
            color: #64748b;
            font-size: 0.9rem;
        }

        .reminder-due {
            font-weight: 600;
            font-size: 0.9rem;
        }

        .badge-urgent {
            background: #fee2e2;
            color: #dc2626;
        }

        .badge-upcoming {
            background: #fef3c7;
            color: #d97706;
        }

        .badge-overdue {
            background: #fee2e2;
            color: #dc2626;
        }

        .welcome-section {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #10b981 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .welcome-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .welcome-subtitle {
            opacity: 0.9;
            margin: 0;
        }

        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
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

        @media (max-width: 768px) {
            .stats-number {
                font-size: 1.5rem;
            }
            
            .quick-action-icon {
                width: 60px;
                height: 60px;
                font-size: 1.5rem;
            }
            
            .welcome-section {
                padding: 1.5rem;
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
                        <a class="nav-link active" href="<?= $BASE ?>/dashboard.php">
                            <i class="bi bi-house-door"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $BASE ?>/vehicles/index.php">
                            <i class="bi bi-bicycle"></i> Kendaraan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $BASE ?>/samsat/index.php">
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
                            <i class="bi bi-person-circle"></i> <?= htmlspecialchars($currentUser['username']) ?>
                            <span class="badge bg-light text-dark ms-1"><?= ucfirst($currentUser['role']) ?></span>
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

    <div class="container-fluid py-4">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <h2 class="welcome-title">
                <i class="bi bi-hand-wave"></i> Selamat Datang, <?= htmlspecialchars($currentUser['username']) ?>!
            </h2>
            <p class="welcome-subtitle">
                Sistem manajemen kendaraan dan pengingat SAMSAT STNK. Pantau jatuh tempo layanan kendaraan dengan mudah.
            </p>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="stats-card">
                    <div class="stats-icon" style="background: linear-gradient(135deg, var(--primary-color) 0%, #1e40af 100%);">
                        <i class="bi bi-truck"></i>
                    </div>
                    <div class="stats-number text-primary"><?= number_format($stats['total_vehicles']) ?></div>
                    <div class="stats-label">Total Kendaraan</div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stats-card">
                    <div class="stats-icon" style="background: linear-gradient(135deg, var(--secondary-color) 0%, #10b981 100%);">
                        <i class="bi bi-calendar-event"></i>
                    </div>
                    <div class="stats-number text-success"><?= number_format($stats['annual_due_this_month']) ?></div>
                    <div class="stats-label">SAMSAT Tahunan Bulan Ini</div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stats-card">
                    <div class="stats-icon" style="background: linear-gradient(135deg, #7c3aed 0%, #8b5cf6 100%);">
                        <i class="bi bi-calendar-range"></i>
                    </div>
                    <div class="stats-number text-purple"><?= number_format($stats['five_year_due_this_month']) ?></div>
                    <div class="stats-label">SAMSAT 5 Tahunan Bulan Ini</div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stats-card">
                    <div class="stats-icon" style="background: linear-gradient(135deg, var(--accent-color) 0%, #f97316 100%);">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                    <div class="stats-number text-warning"><?= number_format($stats['overdue_vehicles']) ?></div>
                    <div class="stats-label">Kendaraan Terlambat</div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Quick Actions -->
            <div class="col-lg-8">
                <h3 class="section-title">
                    <i class="bi bi-lightning"></i> Aksi Cepat
                </h3>
                
                <div class="row g-3">
                    <div class="col-md-4">
                        <a href="<?= $BASE ?>/vehicles/create.php" class="quick-action-card">
                            <div class="quick-action-icon" style="background: linear-gradient(135deg, var(--primary-color) 0%, #1e40af 100%);">
                                <i class="bi bi-plus-circle"></i>
                            </div>
                            <div class="quick-action-title">Tambah Kendaraan</div>
                            <div class="quick-action-desc">Tambah data kendaraan baru</div>
                        </a>
                    </div>
                    
                    <div class="col-md-4">
                        <a href="<?= $BASE ?>/samsat/create.php" class="quick-action-card">
                            <div class="quick-action-icon" style="background: linear-gradient(135deg, var(--secondary-color) 0%, #10b981 100%);">
                                <i class="bi bi-calendar-plus"></i>
                            </div>
                            <div class="quick-action-title">Tambah SAMSAT</div>
                            <div class="quick-action-desc">Buat jadwal SAMSAT baru</div>
                        </a>
                    </div>
                    
                    <div class="col-md-4">
                        <a href="<?= $BASE ?>/reports/index.php" class="quick-action-card">
                            <div class="quick-action-icon" style="background: linear-gradient(135deg, var(--accent-color) 0%, #f97316 100%);">
                                <i class="bi bi-file-earmark-text"></i>
                            </div>
                            <div class="quick-action-title">Lihat Laporan</div>
                            <div class="quick-action-desc">Lihat dan export laporan</div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recent Reminders -->
            <div class="col-lg-4">
                <h3 class="section-title">
                    <i class="bi bi-bell"></i> Pengingat Terbaru
                </h3>
                
                <div class="reminder-card">
                    <div class="reminder-header">
                        <i class="bi bi-exclamation-triangle"></i> Jatuh Tempo Mendekati
                    </div>
                    
                    <div class="reminder-list">
                        <?php if (count($recentReminders) > 0): ?>
                            <?php foreach ($recentReminders as $reminder): ?>
                                <div class="reminder-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <div class="reminder-plate"><?= htmlspecialchars($reminder['license_plate']) ?></div>
                                            <div class="reminder-owner"><?= htmlspecialchars($reminder['owner_name']) ?></div>
                                            <div class="small text-muted">
                                                <?= ucfirst(str_replace('_', ' ', $reminder['samsat_type'])) ?> - 
                                                <?= date('d/m/Y', strtotime($reminder['due_date'])) ?>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <?php if ($reminder['days_until_due'] <= 0): ?>
                                                <span class="badge badge-overdue">Terlambat</span>
                                            <?php elseif ($reminder['days_until_due'] <= 3): ?>
                                                <span class="badge badge-urgent">H-<?= $reminder['days_until_due'] ?></span>
                                            <?php else: ?>
                                                <span class="badge badge-upcoming">H-<?= $reminder['days_until_due'] ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="reminder-item text-center text-muted">
                                <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
                                <p class="mb-0 mt-2">Tidak ada pengingat untuk 7 hari ke depan</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Audio for notifications -->
    <audio id="notificationSound" preload="auto">
        <source src="<?= $BASE ?>/assets/audio/notification.mp3" type="audio/mpeg">
        <source src="<?= $BASE ?>/assets/audio/notification.wav" type="audio/wav">
    </audio>

    <!-- Reminder Modal -->
    <div class="modal fade" id="reminderModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title">
                        <i class="bi bi-bell-fill"></i> Pengingat Jatuh Tempo
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="reminderModalBody">
                    <!-- Content will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <a href="<?= $BASE ?>/samsat/index.php" class="btn btn-primary">
                        <i class="bi bi-arrow-right"></i> Lihat Detail
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= $BASE ?>/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script>
        // Check for reminders every 30 seconds
        function checkReminders() {
            fetch('<?= $BASE ?>/api/reminders.php')
                .then(response => response.json())
                .then(data => {
                    if (data.has_reminders && data.reminders.length > 0) {
                        showReminderModal(data.reminders);
                        playNotificationSound();
                    }
                })
                .catch(error => console.error('Error checking reminders:', error));
        }

        // Show reminder modal
        function showReminderModal(reminders) {
            const modalBody = document.getElementById('reminderModalBody');
            let content = '<div class="list-group">';
            
            reminders.forEach(reminder => {
                const daysText = reminder.days_until_due <= 0 ? 'Terlambat' : `H-${reminder.days_until_due}`;
                const badgeClass = reminder.days_until_due <= 0 ? 'bg-danger' : 
                                 reminder.days_until_due <= 3 ? 'bg-warning' : 'bg-info';
                
                content += `
                    <div class="list-group-item border-0 px-0">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1">${reminder.license_plate}</h6>
                            <small class="badge ${badgeClass}">${daysText}</small>
                        </div>
                        <p class="mb-1">${reminder.owner_name}</p>
                        <small class="text-muted">
                            ${reminder.samsat_type === 'annual' ? 'SAMSAT Tahunan' : 'SAMSAT 5 Tahunan'} - 
                            ${reminder.due_date}
                        </small>
                    </div>
                `;
            });
            
            content += '</div>';
            modalBody.innerHTML = content;
            
            const modal = new bootstrap.Modal(document.getElementById('reminderModal'));
            modal.show();
        }

        // Play notification sound
        function playNotificationSound() {
            const audio = document.getElementById('notificationSound');
            audio.play().catch(error => {
                console.log('Audio play failed:', error);
            });
        }

        // Check reminders on page load and then every 30 seconds
        document.addEventListener('DOMContentLoaded', function() {
            checkReminders();
            setInterval(checkReminders, 30000); // Check every 30 seconds
        });

        // Add hover effects to stats cards
        document.querySelectorAll('.stats-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-2px)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
    </script>
</body>
</html>
