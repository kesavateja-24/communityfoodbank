<?php
/**
 * API: Get Food Items
 * Returns available food items in JSON format
 */

require_once '../config/constants.php';
require_once '../includes/functions.php';

// Set header to return JSON
header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login to access this resource.'
    ]);
    exit();
}

global $db;

// Get parameters
$category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;

// Build query
$query = "SELECT fi.*, c.name as category_name 
          FROM food_items fi
          LEFT JOIN categories c ON fi.category_id = c.id
          WHERE fi.status = 'available' AND fi.quantity > 0";

$params = [];

if ($category_id > 0) {
    $query .= " AND fi.category_id = ?";
    $params[] = $category_id;
}

if (!empty($search)) {
    $query .= " AND (fi.name LIKE ? OR fi.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

$query .= " ORDER BY 
            CASE 
              WHEN fi.quantity <= 10 THEN 0 
              ELSE 1 
            END,
            fi.name ASC
            LIMIT ?";

$params[] = $limit;

$stmt = $db->prepare($query);
$stmt->execute($params);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format response
$response = [
    'success' => true,
    'count' => count($items),
    'items' => []
];

foreach ($items as $item) {
    $response['items'][] = [
        'id' => $item['id'],
        'name' => $item['name'],
        'description' => $item['description'],
        'quantity' => $item['quantity'],
        'unit' => $item['unit'],
        'category_id' => $item['category_id'],
        'category_name' => $item['category_name'],
        'status' => $item['quantity'] > 10 ? 'available' : ($item['quantity'] > 0 ? 'low_stock' : 'out_of_stock')
    ];
}

echo json_encode($response);
?>