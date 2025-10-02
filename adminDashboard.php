<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');
session_start();

require_once 'database.php';
require_once 'auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Require admin authentication
$auth->requireRole('admin');

try {
    // Get total statistics
    $statsQuery = "
        SELECT 
            (SELECT COUNT(*) FROM users) as total_users,
            (SELECT COUNT(*) FROM medicines) as total_medicines,
            (SELECT COUNT(*) FROM patients) as total_patients,
            (SELECT COUNT(*) FROM prescriptions WHERE DATE(created_at) = CURDATE()) as today_prescriptions,
            (SELECT COUNT(*) FROM medicines WHERE stock < 20) as low_stock_count,
            (SELECT COUNT(*) FROM medicines WHERE expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)) as expiring_count
    ";
    $statsStmt = $db->prepare($statsQuery);
    $statsStmt->execute();
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get recent audit logs
    $auditQuery = "
        SELECT al.*, u.full_name 
        FROM audit_log al 
        JOIN users u ON al.user_id = u.id 
        ORDER BY al.created_at DESC 
        LIMIT 10
    ";
    $auditStmt = $db->prepare($auditQuery);
    $auditStmt->execute();
    $recentAudits = $auditStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get stock transactions
    $transactionsQuery = "
        SELECT st.*, m.name as medicine_name, u.full_name as user_name
        FROM stock_transactions st
        JOIN medicines m ON st.medicine_id = m.id
        JOIN users u ON st.user_id = u.id
        ORDER BY st.created_at DESC
        LIMIT 10
    ";
    $transactionsStmt = $db->prepare($transactionsQuery);
    $transactionsStmt->execute();
    $recentTransactions = $transactionsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get user activity
    $usersQuery = "
        SELECT id, full_name, role, last_login 
        FROM users 
        WHERE is_active = 1 
        ORDER BY last_login DESC
    ";
    $usersStmt = $db->prepare($usersQuery);
    $usersStmt->execute();
    $users = $usersStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $dashboardData = [
        'stats' => $stats,
        'recentAudits' => $recentAudits,
        'recentTransactions' => $recentTransactions,
        'users' => $users
    ];
    
    echo json_encode($dashboardData);
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
}
?>