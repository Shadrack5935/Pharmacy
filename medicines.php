<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');


require_once 'database.php';
require_once 'auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Require authentication for all medicine operations
$auth->requireLogin();

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        getMedicines($db);
        break;
    case 'POST':
        addMedicine($db);
        break;
    case 'PUT':
        updateMedicine($db);
        break;
    case 'DELETE':
        deleteMedicine($db);
        break;
    default:
        http_response_code(405);
        echo json_encode(['message' => 'Method not allowed']);
        break;
}

function getMedicines($db) {
    try {
        $search = isset($_GET['search']) ? $_GET['search'] : '';
        $category = isset($_GET['category']) ? $_GET['category'] : '';
        
        $query = "SELECT *, 
                  CASE 
                    WHEN stock = 0 THEN 'Out of Stock'
                    WHEN stock < 20 THEN 'Low Stock'
                    ELSE 'In Stock'
                  END as status
                  FROM medicines WHERE 1=1";
        $params = [];
        
        if (!empty($search)) {
            $query .= " AND (name LIKE ? OR supplier LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        if (!empty($category)) {
            $query .= " AND category = ?";
            $params[] = $category;
        }
        
        $query .= " ORDER BY name";
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode($medicines);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
    }
}

function addMedicine($db) {
    try {
        $data = json_decode(file_get_contents("php://input"), true);
        
        if (!isset($data['name']) || !isset($data['category']) || !isset($data['stock']) || 
            !isset($data['price']) || !isset($data['expiry_date']) || !isset($data['supplier'])) {
            http_response_code(400);
            echo json_encode(['message' => 'All fields are required']);
            return;
        }
        
        $query = "INSERT INTO medicines (name, category, stock, price, expiry_date, supplier) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->execute([
            $data['name'],
            $data['category'],
            $data['stock'],
            $data['price'],
            $data['expiry_date'],
            $data['supplier']
        ]);
        
        echo json_encode(['message' => 'Medicine added successfully', 'id' => $db->lastInsertId()]);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
    }
}

function updateMedicine($db) {
    try {
        $data = json_decode(file_get_contents("php://input"), true);
        
        if (!isset($data['id'])) {
            http_response_code(400);
            echo json_encode(['message' => 'Medicine ID is required']);
            return;
        }
        
        $query = "UPDATE medicines SET name = ?, category = ?, stock = ?, price = ?, expiry_date = ?, supplier = ? WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([
            $data['name'],
            $data['category'],
            $data['stock'],
            $data['price'],
            $data['expiry_date'],
            $data['supplier'],
            $data['id']
        ]);
        
        echo json_encode(['message' => 'Medicine updated successfully']);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
    }
}

function deleteMedicine($db) {
    try {
        $id = isset($_GET['id']) ? $_GET['id'] : '';
        
        if (empty($id)) {
            http_response_code(400);
            echo json_encode(['message' => 'Medicine ID is required']);
            return;
        }
        
        $query = "DELETE FROM medicines WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$id]);
        
        echo json_encode(['message' => 'Medicine deleted successfully']);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
    }
}
?>