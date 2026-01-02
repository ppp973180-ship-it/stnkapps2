<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../classes/SamsatService.php';
require_once __DIR__ . '/../classes/VehicleService.php';

$session = new Session();
$session->requireLogin();

// Include PHPSpreadsheet library
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

// Create new Spreadsheet object
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set document properties
$spreadsheet->getProperties()
    ->setCreator('SAMSAT STNK Application')
    ->setLastModifiedBy('SAMSAT STNK Application')
    ->setTitle('Laporan SAMSAT STNK')
    ->setSubject('Laporan Pelayanan SAMSAT')
    ->setDescription('Laporan Pelayanan SAMSAT STNK')
    ->setKeywords('SAMSAT, STNK, Laporan')
    ->setCategory('Report');

// Set active sheet title
$sheet->setTitle('Laporan SAMSAT');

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

// Set column widths
$sheet->getColumnDimension('A')->setWidth(5);   // No
$sheet->getColumnDimension('B')->setWidth(15);  // No. Polisi
$sheet->getColumnDimension('C')->setWidth(20);  // Pemilik
$sheet->getColumnDimension('D')->setWidth(15);  // Merk
$sheet->getColumnDimension('E')->setWidth(12);  // Tipe
$sheet->getColumnDimension('F')->setWidth(8);   // Tahun
$sheet->getColumnDimension('G')->setWidth(15);  // Jenis
$sheet->getColumnDimension('H')->setWidth(12);  // Jatuh Tempo
$sheet->getColumnDimension('I')->setWidth(12);  // Sisa Hari
$sheet->getColumnDimension('J')->setWidth(12);  // Status

// Header title
$sheet->setCellValue('A1', 'LAPORAN PELAYANAN SAMSAT STNK');
$sheet->mergeCells('A1:J1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Statistics section
$sheet->setCellValue('A3', 'Statistik:');
$sheet->getStyle('A3')->getFont()->setBold(true);

$sheet->setCellValue('A4', 'Total Kendaraan:');
$sheet->setCellValue('B4', $statistics['total_vehicles']);
$sheet->setCellValue('C4', 'Tahunan Bulan Ini:');
$sheet->setCellValue('D4', $statistics['annual_due_this_month']);

$sheet->setCellValue('A5', '5 Tahunan Bulan Ini:');
$sheet->setCellValue('B5', $statistics['five_year_due_this_month']);
$sheet->setCellValue('C5', 'Terlambat:');
$sheet->setCellValue('D5', $statistics['overdue_vehicles']);

// Filter section
$sheet->setCellValue('A7', 'Filter yang Digunakan:');
$sheet->getStyle('A7')->getFont()->setBold(true);

$sheet->setCellValue('A8', 'Jenis SAMSAT:');
$sheet->setCellValue('B8', $samsatType ? $samsatType : 'Semua');
$sheet->setCellValue('C8', 'Status:');
$sheet->setCellValue('D8', $status ? $status : 'Semua');

$sheet->setCellValue('A9', 'Merk:');
$sheet->setCellValue('B9', $brand ? $brand : 'Semua');
$sheet->setCellValue('C9', 'Tahun:');
$sheet->setCellValue('D9', $year ? $year : 'Semua');

$sheet->setCellValue('A10', 'Bulan Jatuh Tempo:');
$sheet->setCellValue('B10', $dueMonth ? date('F', mktime(0, 0, 0, $dueMonth, 1)) : 'Semua');

// Table headers
$row = 12;
$headers = ['No', 'No. Polisi', 'Pemilik', 'Merk', 'Tipe', 'Tahun', 'Jenis', 'Jatuh Tempo', 'Sisa Hari', 'Status'];
$col = 'A';

foreach ($headers as $header) {
    $sheet->setCellValue($col . $row, $header);
    $sheet->getStyle($col . $row)->getFont()->setBold(true);
    $sheet->getStyle($col . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F5F5F5');
    $sheet->getStyle($col . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle($col . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    $col++;
}

// Data rows
$row = 13;
$no = 1;
foreach ($records as $record) {
    $col = 'A';
    
    // No
    $sheet->setCellValue($col++ . $row, $no++);
    $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    
    // No. Polisi
    $sheet->setCellValue($col++ . $row, $record['license_plate']);
    
    // Pemilik
    $sheet->setCellValue($col++ . $row, $record['owner_name']);
    
    // Merk
    $sheet->setCellValue($col++ . $row, $record['motorcycle_brand'] ?? '');

    // Tipe
    $sheet->setCellValue($col++ . $row, $record['motorcycle_type'] ?? '');

    // Tahun
    $sheet->setCellValue($col++ . $row, $record['motorcycle_year'] ?? '');
    $sheet->getStyle('F' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    
    // Jenis
    $sheet->setCellValue($col++ . $row, $record['samsat_type'] === 'annual' ? 'Tahunan' : '5 Tahunan');
    
    // Jatuh Tempo
    $sheet->setCellValue($col++ . $row, date('d/m/Y', strtotime($record['due_date'])));
    $sheet->getStyle('H' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // Sisa Hari
    $days = (int)($record['days_until_due'] ?? 0);
    $sheet->setCellValue($col++ . $row, $days >= 0 ? ('H-' . $days) : ('Terlambat ' . abs($days)));
    $sheet->getStyle('I' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    
    // Status
    $statusMap = [
        'active' => 'Aktif',
        'upcoming' => 'Mendekati',
        'overdue' => 'Terlambat',
        'completed' => 'Selesai'
    ];
    $sheet->setCellValue($col++ . $row, $statusMap[$record['status']] ?? $record['status']);
    
    // Jatuh Tempo
    // Apply alignment for last column (Status)
    $sheet->getStyle('J' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    
    // Apply borders to all cells in this row
    $sheet->getStyle('A' . $row . ':J' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    
    // Apply status colors
    $statusColor = '';
    switch ($record['status']) {
        case 'active':
            $statusColor = '28a745';
            break;
        case 'upcoming':
            $statusColor = 'ffc107';
            break;
        case 'overdue':
            $statusColor = 'dc3545';
            break;
        case 'completed':
            $statusColor = '6c757d';
            break;
    }
    
    if ($statusColor) {
        $sheet->getStyle('I' . $row)->getFont()->getColor()->setRGB($statusColor);
        $sheet->getStyle('I' . $row)->getFont()->setBold(true);
    }
    
    $row++;
}

if (empty($records)) {
    $sheet->setCellValue('A' . $row, 'Tidak ada data yang ditemukan');
    $sheet->mergeCells('A' . $row . ':J' . $row);
    $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('A' . $row)->getFont()->setItalic(true)->getColor()->setRGB('6c757d');
}

// Footer
$footerRow = $row + 2;
$sheet->setCellValue('A' . $footerRow, 'Dicetak oleh: ' . htmlspecialchars($_SESSION['username']) . ' pada ' . date('d/m/Y H:i'));
$sheet->getStyle('A' . $footerRow)->getFont()->setItalic(true)->setSize(8);

// Create Excel file
$filename = 'laporan_samsat_stnk_' . date('Y-m-d_H-i') . '.xlsx';

// Set headers for download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');
header('Cache-Control: max-age=1');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
header('Cache-Control: cache, must-revalidate');
header('Pragma: public');

// Create writer and save to output
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
