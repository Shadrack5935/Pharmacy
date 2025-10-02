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

// Require authentication for reports access
$auth->requireLogin();

$action = isset($_GET['action']) ? $_GET['action'] : '';

try {
    switch($action) {
        case 'inventory':
            generateInventoryReport($db);
            break;
        case 'sales':
            generateSalesReport($db);
            break;
        case 'expiring':
            generateExpiringReport($db);
            break;
        case 'lowstock':
            generateLowStockReport($db);
            break;
        case 'summary':
            generateSummaryReport($db);
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid report type']);
            break;
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

function generateInventoryReport($db) {
    $query = "SELECT 
                m.*, 
                s.name as supplier_name,
                CASE 
                    WHEN m.stock = 0 THEN 'Out of Stock'
                    WHEN m.stock < 20 THEN 'Low Stock'
                    ELSE 'In Stock'
                END as stock_status,
                CASE 
                    WHEN m.expiry_date <= CURDATE() THEN 'Expired'
                    WHEN m.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'Expiring Soon'
                    ELSE 'Good'
                END as expiry_status
              FROM medicines m 
              LEFT JOIN suppliers s ON m.supplier_id = s.id 
              ORDER BY m.name";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $medicines,
        'generated_at' => date('Y-m-d H:i:s')
    ]);
}

function generateSalesReport($db) {
    $period = isset($_GET['period']) ? $_GET['period'] : '30';
    
    $query = "SELECT 
                DATE(p.created_at) as sale_date,
                COUNT(p.id) as total_prescriptions,
                SUM(p.quantity) as total_quantity,
                SUM(p.quantity * m.price) as total_revenue,
                m.name as medicine_name,
                m.category,
                p.quantity,
                p.quantity * m.price as revenue
              FROM prescriptions p
              JOIN medicines m ON p.medicine_id = m.id
              WHERE p.created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
              AND p.status = 'Completed'
              ORDER BY p.created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$period]);
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get summary data
    $summaryQuery = "SELECT 
                       COUNT(p.id) as total_prescriptions,
                       SUM(p.quantity) as total_quantity,
                       SUM(p.quantity * m.price) as total_revenue,
                       AVG(p.quantity * m.price) as avg_prescription_value
                     FROM prescriptions p
                     JOIN medicines m ON p.medicine_id = m.id
                     WHERE p.created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
                     AND p.status = 'Completed'";
    
    $summaryStmt = $db->prepare($summaryQuery);
    $summaryStmt->execute([$period]);
    $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $sales,
        'summary' => $summary,
        'period' => $period,
        'generated_at' => date('Y-m-d H:i:s')
    ]);
}

function generateExpiringReport($db) {
    $days = isset($_GET['days']) ? $_GET['days'] : '30';
    
    $query = "SELECT 
                m.*,
                s.name as supplier_name,
                DATEDIFF(m.expiry_date, CURDATE()) as days_to_expiry,
                CASE 
                    WHEN m.expiry_date <= CURDATE() THEN 'Expired'
                    WHEN m.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 'Critical'
                    WHEN m.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'Warning'
                    ELSE 'Good'
                END as expiry_status,
                (m.stock * m.price) as total_value
              FROM medicines m 
              LEFT JOIN suppliers s ON m.supplier_id = s.id 
              WHERE m.expiry_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
              ORDER BY m.expiry_date ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$days]);
    $medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate total value at risk
    $totalValueQuery = "SELECT 
                          SUM(stock * price) as total_value_at_risk,
                          COUNT(*) as total_items
                        FROM medicines 
                        WHERE expiry_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)";
    
    $totalValueStmt = $db->prepare($totalValueQuery);
    $totalValueStmt->execute([$days]);
    $summary = $totalValueStmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $medicines,
        'summary' => $summary,
        'days' => $days,
        'generated_at' => date('Y-m-d H:i:s')
    ]);
}

function generateLowStockReport($db) {
    $threshold = isset($_GET['threshold']) ? $_GET['threshold'] : '20';
    
    $query = "SELECT 
                m.*,
                s.name as supplier_name,
                CASE 
                    WHEN m.stock = 0 THEN 'Out of Stock'
                    WHEN m.stock <= 5 THEN 'Critical'
                    WHEN m.stock <= 10 THEN 'Very Low'
                    WHEN m.stock <= 20 THEN 'Low'
                    ELSE 'Normal'
                END as stock_level,
                (m.stock * m.price) as current_value
              FROM medicines m 
              LEFT JOIN suppliers s ON m.supplier_id = s.id 
              WHERE m.stock <= ?
              ORDER BY m.stock ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$threshold]);
    $medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $medicines,
        'threshold' => $threshold,
        'generated_at' => date('Y-m-d H:i:s')
    ]);
}

function generateSummaryReport($db) {
    // Get comprehensive summary data
    $queries = [
        'total_medicines' => "SELECT COUNT(*) as count FROM medicines",
        'total_patients' => "SELECT COUNT(*) as count FROM patients",
        'total_suppliers' => "SELECT COUNT(*) as count FROM suppliers",
        'active_prescriptions' => "SELECT COUNT(*) as count FROM prescriptions WHERE status = 'Active'",
        'total_inventory_value' => "SELECT SUM(stock * price) as value FROM medicines",
        'low_stock_count' => "SELECT COUNT(*) as count FROM medicines WHERE stock < 20",
        'expiring_soon' => "SELECT COUNT(*) as count FROM medicines WHERE expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)",
        'expired_medicines' => "SELECT COUNT(*) as count FROM medicines WHERE expiry_date <= CURDATE()",
        'monthly_prescriptions' => "SELECT COUNT(*) as count FROM prescriptions WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)",
        'monthly_revenue' => "SELECT SUM(p.quantity * m.price) as revenue FROM prescriptions p JOIN medicines m ON p.medicine_id = m.id WHERE p.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND p.status = 'Completed'"
    ];
    
    $summary = [];
    
    foreach($queries as $key => $query) {
        $stmt = $db->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $summary[$key] = $result[array_keys($result)[0]] ?? 0;
    }
    
    // Get top selling medicines
    $topSellingQuery = "SELECT 
                          m.name,
                          m.category,
                          SUM(p.quantity) as total_sold,
                          SUM(p.quantity * m.price) as total_revenue
                        FROM prescriptions p
                        JOIN medicines m ON p.medicine_id = m.id
                        WHERE p.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                        AND p.status = 'Completed'
                        GROUP BY m.id, m.name, m.category
                        ORDER BY total_sold DESC
                        LIMIT 5";
    
    $topSellingStmt = $db->prepare($topSellingQuery);
    $topSellingStmt->execute();
    $topSelling = $topSellingStmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'summary' => $summary,
        'top_selling' => $topSelling,
        'generated_at' => date('Y-m-d H:i:s')
    ]);
}
?>