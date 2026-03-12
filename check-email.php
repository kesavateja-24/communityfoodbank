<?php
/**
 * API: Check Email Availability
 * Checks if an email already exists in the database
 */

require_once '../config/constants.php';
require_once '../includes/functions.php';

// Set header to return JSON
header('Content-Type: application/json');

// Allow only POST requests for security
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
    exit();
}

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    $input = $_POST;
}

// Validate email
$email = isset($input['email']) ? sanitize($input['email']) : '';

if (empty($email) || !validateEmail($email)) {
    echo json_encode([
        'success' => false,
        'message' => 'Please provide a valid email address.'
    ]);
    exit();
}

global $db;

// Check if email exists
$query = "SELECT id FROM users WHERE email = ?";
$stmt = $db->prepare($query);
$stmt->execute([$email]);

if ($stmt->rowCount() > 0) {
    echo json_encode([
        'success' => true,
        'available' => false,
        'message' => 'Email is already registered.'
    ]);
} else {
    echo json_encode([
        'success' => true,
        'available' => true,
        'message' => 'Email is available.'
    ]);
}
?>