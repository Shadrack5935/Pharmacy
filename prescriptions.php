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

// Require authentication for all prescription operations
$auth->requireLogin();

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        getPrescriptions($db);
        break;
    case 'POST':
        addPrescription($db);
        break;
    case 'PUT':
        updatePrescription($db);
        break;
    case 'DELETE':
        deletePrescription($db);
        break;
    default:
        http_response_code(405);
        echo json_encode(['message' => 'Method not allowed']);
        break;
}

function getPrescriptions($db) {
    try {
        $search = isset($_GET['search']) ? $_GET['search'] : '';
        $status = isset($_GET['status']) ? $_GET['status'] : '';
        $user_id = $_SESSION['user_id'];
        
        $query = "SELECT p.*, pt.name as patient_name, m.name as medicine_name, u.full_name as pharmacist_name
                  FROM prescriptions p 
                  JOIN patients pt ON p.patient_id = pt.id 
                  JOIN medicines m ON p.medicine_id = m.id 
                  JOIN users u ON p.user_id = u.id 
                  WHERE 1=1";
        $params = [];
        
        // If user is not admin, only show their prescriptions
        if ($_SESSION['role'] !== 'admin') {
            $query .= " AND p.user_id = ?";
            $params[] = $user_id;
        }
        
        if (!empty($search)) {
            $query .= " AND (pt.name LIKE ? OR p.doctor LIKE ? OR m.name LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        if (!empty($status)) {
            $query .= " AND p.status = ?";
            $params[] = $status;
        }
        
        $query .= " ORDER BY p.created_at DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode($prescriptions);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
    }
}

function addPrescription($db) {
    try {
        $data = json_decode(file_get_contents("php://input"), true);
        
        if (!isset($data['patient_id']) || !isset($data['doctor']) || !isset($data['medicine_id']) || !isset($data['quantity'])) {
            http_response_code(400);
            echo json_encode(['message' => 'Patient, doctor, medicine, and quantity are required']);
            return;
        }
        
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['message' => 'User not authenticated']);
            return;
        }
        
        $user_id = $_SESSION['user_id'];
        
        // Check if medicine has enough stock
        $stockQuery = "SELECT stock, name FROM medicines WHERE id = ?";
        $stockStmt = $db->prepare($stockQuery);
        $stockStmt->execute([$data['medicine_id']]);
        $medicine = $stockStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$medicine) {
            http_response_code(400);
            echo json_encode(['message' => 'Medicine not found']);
            return;
        }
        
        if ($medicine['stock'] < $data['quantity']) {
            http_response_code(400);
            echo json_encode(['message' => 'Insufficient stock for ' . $medicine['name'] . '. Available: ' . $medicine['stock']]);
            return;
        }
        
        // Start transaction
        $db->beginTransaction();
        
        try {
            // Add prescription
            $query = "INSERT INTO prescriptions (patient_id, doctor, medicine_id, quantity, instructions, status, user_id) VALUES (?, ?, ?, ?, ?, 'Active', ?)";
            $stmt = $db->prepare($query);
            $stmt->execute([
                $data['patient_id'],
                $data['doctor'],
                $data['medicine_id'],
                $data['quantity'],
                $data['instructions'] ?? '',
                $user_id
            ]);
            
            $prescription_id = $db->lastInsertId();
            
            // Update medicine stock
            $updateStockQuery = "UPDATE medicines SET stock = stock - ? WHERE id = ?";
            $updateStockStmt = $db->prepare($updateStockQuery);
            $updateStockStmt->execute([$data['quantity'], $data['medicine_id']]);
            
            // Log stock transaction
            $transactionQuery = "INSERT INTO stock_transactions (medicine_id, user_id, transaction_type, quantity, previous_stock, new_stock, notes) 
                               VALUES (?, ?, 'sale', ?, ?, ?, ?)";
            $transactionStmt = $db->prepare($transactionQuery);
            $transactionStmt->execute([
                $data['medicine_id'],
                $user_id,
                $data['quantity'],
                $medicine['stock'],
                $medicine['stock'] - $data['quantity'],
                "Prescription #$prescription_id"
            ]);
            
            // Log audit
            $auth = new Auth($db);
            $auth->logAudit('PRESCRIPTION_CREATE', 'prescriptions', $prescription_id, null, json_encode($data));
            
            $db->commit();
            echo json_encode(['message' => 'Prescription added successfully', 'id' => $prescription_id]);
        } catch (Exception $e) {
            $db->rollback();
            throw $e;
        }
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
    }
}

function updatePrescription($db) {
    try {
        $data = json_decode(file_get_contents("php://input"), true);
        
        if (!isset($data['id'])) {
            http_response_code(400);
            echo json_encode(['message' => 'Prescription ID is required']);
            return;
        }
        
        $query = "UPDATE prescriptions SET status = ? WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([
            $data['status'] ?? 'Active',
            $data['id']
        ]);
        
        // Log audit
        $auth = new Auth($db);
        $auth->logAudit('PRESCRIPTION_UPDATE', 'prescriptions', $data['id'], null, json_encode(['status' => $data['status']]));
        
        echo json_encode(['message' => 'Prescription updated successfully']);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
    }
}

function deletePrescription($db) {
    try {
        $id = isset($_GET['id']) ? $_GET['id'] : '';
        
        if (empty($id)) {
            http_response_code(400);
            echo json_encode(['message' => 'Prescription ID is required']);
            return;
        }
        
        // Get prescription details before deletion for audit
        $getQuery = "SELECT * FROM prescriptions WHERE id = ?";
        $getStmt = $db->prepare($getQuery);
        $getStmt->execute([$id]);
        $prescription = $getStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$prescription) {
            http_response_code(404);
            echo json_encode(['message' => 'Prescription not found']);
            return;
        }
        
        $query = "DELETE FROM prescriptions WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$id]);
        
        // Log audit
        $auth = new Auth($db);
        $auth->logAudit('PRESCRIPTION_DELETE', 'prescriptions', $id, json_encode($prescription), null);
        
        echo json_encode(['message' => 'Prescription deleted successfully']);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
    }
}
?>