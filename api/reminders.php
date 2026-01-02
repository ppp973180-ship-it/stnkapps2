<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../classes/SamsatService.php';

header('Content-Type: application/json');

$session = new Session();

// Check if user is logged in
if (!$session->isLoggedIn()) {
    echo json_encode(['error' => 'Unauthorized']);
    http_response_code(401);
    exit();
}

$samsatService = new SamsatService();

// Get check date parameter (optional)
$checkDate = $_GET['check_date'] ?? date('Y-m-d');

// Get reminders for the next 7 days
$reminders = $samsatService->getReminders(7);

// Format response
$response = [
    'has_reminders' => count($reminders) > 0,
    'reminders' => array_map(function($reminder) {
        return [
            'id' => $reminder['id'],
            'license_plate' => $reminder['license_plate'],
            'owner_name' => $reminder['owner_name'],
            'whatsapp_number' => $reminder['whatsapp_number'],
            'samsat_type' => $reminder['samsat_type'],
            'due_date' => $reminder['due_date'],
            'days_until_due' => $reminder['days_until_due']
        ];
    }, $reminders),
    'check_date' => $checkDate
];

echo json_encode($response);
