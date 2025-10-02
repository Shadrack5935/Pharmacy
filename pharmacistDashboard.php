<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'database.php';
require_once 'auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Require pharmacist authentication
$auth->requireLogin();

try {
    // Get pharmacist-specific statistics
    $statsQuery = "
        SELECT 
            (SELECT COUNT(*) FROM medicines) as total_medicines,
            (SELECT COUNT(*) FROM prescriptions WHERE status = 'Active') as active_prescriptions,
            (SELECT COUNT(*) FROM patients) as total_patients,
            (SELECT COUNT(*) FROM medicines WHERE stock < 20) as low_stock_count,
            (SELECT COUNT(*) FROM medicines WHERE expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)) as expiring_count,
            (SELECT COUNT(*) FROM prescriptions WHERE DATE(created_at) = CURDATE() AND user_id = :user_id) as my_today_prescriptions
    ";
    $statsStmt = $db->prepare($statsQuery);
    $statsStmt->bindParam(':user_id', $_SESSION['user_id']);
    $statsStmt->execute();
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get recent prescriptions by this pharmacist
    $prescriptionsQuery = "
        SELECT p.*, pt.name as patient_name, m.name as medicine_name 
        FROM prescriptions p 
        JOIN patients pt ON p.patient_id = pt.id 
        JOIN medicines m ON p.medicine_id = m.id 
        WHERE p.user_id = :user_id
        ORDER BY p.created_at DESC 
        LIMIT 5
    ";
    $prescriptionsStmt = $db->prepare($prescriptionsQuery);
    $prescriptionsStmt->bindParam(':user_id', $_SESSION['user_id']);
    $prescriptionsStmt->execute();
    $recentPrescriptions = $prescriptionsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get low stock medicines
    $lowStockQuery = "
        SELECT * FROM medicines 
        WHERE stock < 20 
        ORDER BY stock ASC 
        LIMIT 10
    ";
    $lowStockStmt = $db->prepare($lowStockQuery);
    $lowStockStmt->execute();
    $lowStockMedicines = $lowStockStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get expiring medicines
    $expiringQuery = "
        SELECT *, DATEDIFF(expiry_date, CURDATE()) as days_to_expiry
        FROM medicines 
        WHERE expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
        ORDER BY expiry_date ASC 
        LIMIT 10
    ";
    $expiringStmt = $db->prepare($expiringQuery);
    $expiringStmt->execute();
    $expiringMedicines = $expiringStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $dashboardData = [
        'stats' => $stats,
        'recentPrescriptions' => $recentPrescriptions,
        'lowStockMedicines' => $lowStockMedicines,
        'expiringMedicines' => $expiringMedicines
    ];
    
    echo json_encode($dashboardData);
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
}
?>