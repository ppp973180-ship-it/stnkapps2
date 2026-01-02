<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../classes/SamsatService.php';
require_once __DIR__ . '/../classes/VehicleService.php';

$session = new Session();
$session->requireLogin();

// Include TCPDF library
require_once __DIR__ . '/../vendor/tecnickcom/tcpdf/tcpdf.php';

// Create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('SAMSAT STNK Application');
$pdf->SetAuthor('SAMSAT STNK Application');
$pdf->SetTitle('Laporan SAMSAT STNK');
$pdf->SetSubject('Laporan Pelayanan SAMSAT');
$pdf->SetKeywords('SAMSAT, STNK, Laporan');

// Set default header data
$pdf->SetHeaderData('', 0, 'LAPORAN SAMSAT STNK', 'Dicetak pada: ' . date('d/m/Y H:i'));

// Set header and footer fonts
$pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// Set margins
$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

// Set auto page breaks
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

// Set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// Set font
$pdf->SetFont('helvetica', '', 10);

// Add a page
$pdf->AddPage();

// Get filter parameters
$samsatType = $_POST['samsat_type'] ?? ($_GET['samsat_type'] ?? '');
$status = $_POST['status'] ?? ($_GET['status'] ?? '');
$brand = $_POST['brand'] ?? ($_GET['brand'] ?? '');
$year = $_POST['year'] ?? ($_GET['year'] ?? '');
$dueMonth = $_POST['due_month'] ?? ($_GET['due_month'] ?? '');

// Initialize services
$samsatService = new SamsatService();
$vehicleService = new VehicleService();

// Get filtered data
$filters = array();
if ($samsatType) $filters['samsat_type'] = $samsatType;
if ($status) $filters['status'] = $status;
if ($brand) $filters['brand'] = $brand;
if ($year) $filters['year'] = $year;
if ($dueMonth) $filters['due_month'] = $dueMonth;

$records = $samsatService->getAllSamsatRecords($filters);
$statistics = $samsatService->getStatistics();
$totalVehicles = $statistics['total_vehicles'] ?? 0;
$annualDue = $statistics['annual_due_this_month'] ?? 0;
$fiveYearDue = $statistics['five_year_due_this_month'] ?? 0;
$overdue = $statistics['overdue_vehicles'] ?? 0;

// Create HTML content
$html = '
<h2>Laporan Pelayanan SAMSAT STNK</h2>
<table border="1" cellpadding="5">
    <tr>
        <td><strong>Total Kendaraan:</strong></td>
        <td>' . $totalVehicles . '</td>
        <td><strong>Tahunan Bulan Ini:</strong></td>
        <td>' . $annualDue . '</td>
    </tr>
    <tr>
        <td><strong>5 Tahunan Bulan Ini:</strong></td>
        <td>' . $fiveYearDue . '</td>
        <td><strong>Terlambat:</strong></td>
        <td>' . $overdue . '</td>
    </tr>
</table>
<br>

<h3>Filter yang Digunakan:</h3>
<table border="1" cellpadding="5">
    <tr>
        <td width="150"><strong>Jenis SAMSAT:</strong></td>
        <td>' . ($samsatType ? $samsatType : 'Semua') . '</td>
    </tr>
    <tr>
        <td><strong>Status:</strong></td>
        <td>' . ($status ? $status : 'Semua') . '</td>
    </tr>
    <tr>
        <td><strong>Merk:</strong></td>
        <td>' . ($brand ? $brand : 'Semua') . '</td>
    </tr>
    <tr>
        <td><strong>Tahun:</strong></td>
        <td>' . ($year ? $year : 'Semua') . '</td>
    </tr>
    <tr>
        <td><strong>Bulan Jatuh Tempo:</strong></td>
        <td>' . ($dueMonth ? date('F', mktime(0, 0, 0, $dueMonth, 1)) : 'Semua') . '</td>
    </tr>
</table>
<br>

<h3>Detail Data:</h3>
<table border="1" cellpadding="5">
    <thead>
        <tr style="background-color: #f5f5f5;">
            <th width="30"><strong>No</strong></th>
            <th><strong>No. Polisi</strong></th>
            <th><strong>Pemilik</strong></th>
            <th><strong>Merk</strong></th>
            <th><strong>Tipe</strong></th>
            <th><strong>Tahun</strong></th>
            <th><strong>Jenis</strong></th>
            <th><strong>Jatuh Tempo</strong></th>
            <th><strong>Sisa Hari</strong></th>
            <th><strong>Status</strong></th>
        </tr>
    </thead>
    <tbody>';

$no = 1;
foreach ($records as $record) {
    $statusColor = '';
    switch ($record['status']) {
        case 'Aktif':
            $statusColor = 'color: #28a745;';
            break;
        case 'Perpanjangan':
            $statusColor = 'color: #ffc107;';
            break;
        case 'Jatuh Tempo':
            $statusColor = 'color: #dc3545;';
            break;
    }
    
    $html .= '
        <tr>
            <td align="center">' . $no++ . '</td>
            <td>' . htmlspecialchars($record['license_plate']) . '</td>
            <td>' . htmlspecialchars($record['owner_name']) . '</td>
            <td>' . htmlspecialchars($record['motorcycle_brand'] ?? '') . '</td>
            <td>' . htmlspecialchars($record['motorcycle_type'] ?? '') . '</td>
            <td align="center">' . htmlspecialchars($record['motorcycle_year'] ?? '') . '</td>
            <td>' . (($record['samsat_type'] === 'annual') ? 'Tahunan' : '5 Tahunan') . '</td>
            <td>' . date('d/m/Y', strtotime($record['due_date'])) . '</td>
            <td align="center">' . (((int)($record['days_until_due'] ?? 0) >= 0) ? ('H-' . (int)$record['days_until_due']) : ('Terlambat ' . abs((int)$record['days_until_due']))) . '</td>
            <td style="' . $statusColor . '"><strong>' . htmlspecialchars((['active'=>'Aktif','upcoming'=>'Mendekati','overdue'=>'Terlambat','completed'=>'Selesai'][$record['status']] ?? $record['status'])) . '</strong></td>
        </tr>';
}

if (empty($records)) {
    $html .= '
        <tr>
            <td colspan="10" align="center" style="color: #6c757d;">Tidak ada data yang ditemukan</td>
        </tr>';
}

$html .= '
    </tbody>
</table>

<p><small>Dicetak oleh: ' . htmlspecialchars($_SESSION['username']) . ' pada ' . date('d/m/Y H:i') . '</small></p>';

// Write HTML to PDF
$pdf->writeHTML($html, true, false, true, false, '');

// Close and output PDF document
if (function_exists('ob_get_length') && ob_get_length()) { ob_end_clean(); }
$pdf->Output('laporan_samsat_stnk_' . date('Y-m-d_H-i') . '.pdf', 'D');
