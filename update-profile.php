<?php
/**
 * API: Update User Profile
 * Handles AJAX profile updates
 */

require_once '../config/constants.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login to continue.'
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['csrf_token']) || !verifyCSRFToken($input['csrf_token'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid security token.'
    ]);
    exit();
}

$user_id = $_SESSION['user_id'];
$field = sanitize($input['field'] ?? '');
$value = sanitize($input['value'] ?? '');

$allowed_fields = ['phone', 'address', 'city', 'state', 'zip_code', 'family_size'];

if (!in_array($field, $allowed_fields)) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid field.'
    ]);
    exit();
}

// Validate if needed
if ($field === 'phone' && !empty($value) && !validatePhone($value)) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid phone number format.'
    ]);
    exit();
}

if ($field === 'family_size') {
    $value = intval($value);
    if ($value < 1) $value = 1;
}

global $db;

$query = "UPDATE users SET $field = ? WHERE id = ?";
$stmt = $db->prepare($query);

if ($stmt->execute([$value, $user_id])) {
    logActivity($user_id, 'api_profile_update', "Updated $field");
    
    echo json_encode([
        'success' => true,
        'message' => 'Profile updated successfully.',
        'field' => $field,
        'value' => $value
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update profile.'
    ]);
}
?>