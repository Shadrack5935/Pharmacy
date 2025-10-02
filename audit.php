<?php
session_start();
header('Content-Type: application/json');
require_once 'database.php';

$database = new Database();
$db = $database->getConnection();

// Check if user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['message' => 'Access denied. Admin privileges required.']);
    exit();
}

try {
    $query = "SELECT al.*, u.full_name 
              FROM audit_log al 
              JOIN users u ON al.user_id = u.id 
              ORDER BY al.created_at DESC 
              LIMIT 100";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $audits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($audits);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
}
?>