<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'database.php';
require_once 'auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Require authentication for dashboard access
$auth->requireLogin();
try {
    // Get total medicines
    $medicinesQuery = "SELECT COUNT(*) as total FROM medicines";
    $medicinesStmt = $db->prepare($medicinesQuery);
    $medicinesStmt->execute();
    $totalMedicines = $medicinesStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get active prescriptions
    $prescriptionsQuery = "SELECT COUNT(*) as total FROM prescriptions WHERE status = 'Active'";
    $prescriptionsStmt = $db->prepare($prescriptionsQuery);
    $prescriptionsStmt->execute();
    $activePrescriptions = $prescriptionsStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get total patients
    $patientsQuery = "SELECT COUNT(*) as total FROM patients";
    $patientsStmt = $db->prepare($patientsQuery);
    $patientsStmt->execute();
    $totalPatients = $patientsStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get low stock count
    $lowStockQuery = "SELECT COUNT(*) as total FROM medicines WHERE stock < 20";
    $lowStockStmt = $db->prepare($lowStockQuery);
    $lowStockStmt->execute();
    $lowStockCount = $lowStockStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get expiring medicines count (within 30 days)
    $expiringQuery = "SELECT COUNT(*) as total FROM medicines WHERE expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND expiry_date > CURDATE()";
    $expiringStmt = $db->prepare($expiringQuery);
    $expiringStmt->execute();
    $expiringCount = $expiringStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get expired medicines count
    $expiredQuery = "SELECT COUNT(*) as total FROM medicines WHERE expiry_date <= CURDATE()";
    $expiredStmt = $db->prepare($expiredQuery);
    $expiredStmt->execute();
    $expiredCount = $expiredStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get recent prescriptions
    $recentPrescriptionsQuery = "SELECT p.*, pt.name as patient_name, m.name as medicine_name 
                                FROM prescriptions p 
                                JOIN patients pt ON p.patient_id = pt.id 
                                JOIN medicines m ON p.medicine_id = m.id 
                                ORDER BY p.created_at DESC LIMIT 5";
    $recentPrescriptionsStmt = $db->prepare($recentPrescriptionsQuery);
    $recentPrescriptionsStmt->execute();
    $recentPrescriptions = $recentPrescriptionsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get low stock medicines
    $lowStockMedicinesQuery = "SELECT * FROM medicines WHERE stock < 20 ORDER BY stock ASC LIMIT 10";
    $lowStockMedicinesStmt = $db->prepare($lowStockMedicinesQuery);
    $lowStockMedicinesStmt->execute();
    $lowStockMedicines = $lowStockMedicinesStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get expiring medicines (within 30 days)
    $expiringMedicinesQuery = "SELECT 
                                 m.*,
                                 DATEDIFF(m.expiry_date, CURDATE()) as days_to_expiry,
                                 CASE 
                                     WHEN m.expiry_date <= CURDATE() THEN 'Expired'
                                     WHEN m.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 'Critical'
                                     WHEN m.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 15 DAY) THEN 'Warning'
                                     WHEN m.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'Attention'
                                     ELSE 'Good'
                                 END as expiry_status
                               FROM medicines m 
                               WHERE m.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                               ORDER BY m.expiry_date ASC 
                               LIMIT 10";
    $expiringMedicinesStmt = $db->prepare($expiringMedicinesQuery);
    $expiringMedicinesStmt->execute();
    $expiringMedicines = $expiringMedicinesStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $dashboardData = [
        'stats' => [
            'totalMedicines' => $totalMedicines,
            'activePrescriptions' => $activePrescriptions,
            'totalPatients' => $totalPatients,
            'lowStockCount' => $lowStockCount,
            'expiringCount' => $expiringCount,
            'expiredCount' => $expiredCount
        ],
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