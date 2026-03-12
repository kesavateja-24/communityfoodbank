<?php
/**
 * API: Get User Statistics
 * Returns user dashboard statistics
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

$user_id = $_SESSION['user_id'];
global $db;

// Get request statistics
$stats_query = "SELECT 
                    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
                    COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved,
                    COUNT(CASE WHEN status = 'ready' THEN 1 END) as ready,
                    COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed,
                    COUNT(*) as total
                FROM food_requests 
                WHERE user_id = ?";

$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute([$user_id]);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get recent activity
$activity_query = "SELECT created_at, request_number, status 
                  FROM food_requests 
                  WHERE user_id = ? 
                  ORDER BY created_at DESC 
                  LIMIT 5";

$activity_stmt = $db->prepare($activity_query);
$activity_stmt->execute([$user_id]);
$recent = $activity_stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'success' => true,
    'stats' => [
        'pending' => intval($stats['pending']),
        'approved' => intval($stats['approved']),
        'ready' => intval($stats['ready']),
        'completed' => intval($stats['completed']),
        'total' => intval($stats['total'])
    ],
    'recent_activity' => $recent
]);
?>