<?php
require_once __DIR__ . '/../classes/VehicleService.php';

$svc = new VehicleService();
$data = [
  'license_plate' => 'BUNITTEST01',
  'owner_name' => 'Unit Test',
  'whatsapp_number' => '081234567891',
  'motorcycle_brand' => 'Honda',
  'motorcycle_type' => 'Vario',
  'motorcycle_year' => 2021
];
$id = $svc->createVehicle($data);
echo json_encode(['id' => $id], JSON_PRETTY_PRINT), "\n";

