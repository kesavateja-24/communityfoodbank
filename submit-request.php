<?php
/**
 * API: Submit Food Request
 * Handles AJAX submission of food requests
 */

require_once '../config/constants.php';
require_once '../includes/functions.php';

// Set header to return JSON
header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login to submit a request.'
    ]);
    exit();
}

// Check if it's a POST request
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

// Verify CSRF token
if (!isset($input['csrf_token']) || !verifyCSRFToken($input['csrf_token'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid security token.'
    ]);
    exit();
}

// Validate required fields
$pickup_date = $input['pickup_date'] ?? '';
$pickup_time = $input['pickup_time'] ?? '';
$items = $input['items'] ?? [];
$quantities = $input['quantities'] ?? [];

if (empty($pickup_date)) {
    echo json_encode([
        'success' => false,
        'message' => 'Please select a pickup date.'
    ]);
    exit();
}

if (empty($pickup_time)) {
    echo json_encode([
        'success' => false,
        'message' => 'Please select a pickup time.'
    ]);
    exit();
}

if (empty($items)) {
    echo json_encode([
        'success' => false,
        'message' => 'Please select at least one food item.'
    ]);
    exit();
}

global $db;
$user_id = $_SESSION['user_id'];

try {
    // Begin transaction
    $db->beginTransaction();
    
    // Generate unique request number
    $request_number = 'REQ-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    // Insert food request
    $request_query = "INSERT INTO food_requests 
                     (user_id, request_number, pickup_date, pickup_time, notes, status) 
                     VALUES (?, ?, ?, ?, ?, 'pending')";
    
    $request_stmt = $db->prepare($request_query);
    $request_stmt->execute([
        $user_id,
        $request_number,
        $pickup_date,
        $pickup_time,
        $input['notes'] ?? ''
    ]);
    
    $request_id = $db->lastInsertId();
    $total_items = 0;
    
    // Insert request items
    $item_query = "INSERT INTO request_items 
                  (request_id, food_item_id, item_name, quantity) 
                  VALUES (?, ?, ?, ?)";
    
    $item_stmt = $db->prepare($item_query);
    
    foreach ($items as $item_id) {
        $quantity = isset($quantities[$item_id]) ? intval($quantities[$item_id]) : 1;
        
        if ($quantity > 0) {
            // Get item name and check availability
            $check_query = "SELECT name, quantity FROM food_items WHERE id = ?";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->execute([$item_id]);
            $food_item = $check_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$food_item) {
                throw new Exception("Invalid food item selected.");
            }
            
            if ($food_item['quantity'] < $quantity) {
                throw new Exception("Insufficient quantity for {$food_item['name']}. Available: {$food_item['quantity']}");
            }
            
            $item_stmt->execute([
                $request_id,
                $item_id,
                $food_item['name'],
                $quantity
            ]);
            
            $total_items += $quantity;
            
            // Update inventory
            $update_query = "UPDATE food_items 
                            SET quantity = quantity - ? 
                            WHERE id = ?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([$quantity, $item_id]);
        }
    }
    
    if ($total_items == 0) {
        throw new Exception("No items selected.");
    }
    
    // Update total items in request
    $update_request = "UPDATE food_requests SET total_items = ? WHERE id = ?";
    $update_req_stmt = $db->prepare($update_request);
    $update_req_stmt->execute([$total_items, $request_id]);
    
    // Commit transaction
    $db->commit();
    
    // Log activity
    logActivity($user_id, 'api_submit_request', "Submitted request #$request_number");
    
    echo json_encode([
        'success' => true,
        'message' => 'Request submitted successfully!',
        'request_number' => $request_number,
        'request_id' => $request_id
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    $db->rollBack();
    
    echo json_encode([
        'success' => false,
        'message' => 'Failed to submit request: ' . $e->getMessage()
    ]);
}
?>