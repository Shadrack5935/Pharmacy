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

// Require authentication for all patient operations
$auth->requireLogin();

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        getPatients($db);
        break;
    case 'POST':
        addPatient($db);
        break;
    case 'PUT':
        updatePatient($db);
        break;
    case 'DELETE':
        deletePatient($db);
        break;
    default:
        http_response_code(405);
        echo json_encode(['message' => 'Method not allowed']);
        break;
}

function getPatients($db) {
    try {
        $search = isset($_GET['search']) ? $_GET['search'] : '';
        
        $query = "SELECT p.*, 
                  (SELECT MAX(pr.created_at) FROM prescriptions pr WHERE pr.patient_id = p.id) as last_visit
                  FROM patients p WHERE 1=1";
        $params = [];
        
        if (!empty($search)) {
            $query .= " AND (p.name LIKE ? OR p.email LIKE ? OR p.phone LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        $query .= " ORDER BY p.name";
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode($patients);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
    }
}

function addPatient($db) {
    try {
        $data = json_decode(file_get_contents("php://input"), true);
        
        if (!isset($data['name']) || !isset($data['age']) || !isset($data['phone']) || !isset($data['email'])) {
            http_response_code(400);
            echo json_encode(['message' => 'Name, age, phone, and email are required']);
            return;
        }
        
        // Check if email already exists
        $checkQuery = "SELECT id FROM patients WHERE email = ?";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->execute([$data['email']]);
        
        if ($checkStmt->fetch()) {
            http_response_code(400);
            echo json_encode(['message' => 'Email already exists']);
            return;
        }
        
        $query = "INSERT INTO patients (name, age, phone, email, address) VALUES (?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->execute([
            $data['name'],
            $data['age'],
            $data['phone'],
            $data['email'],
            $data['address'] ?? ''
        ]);
        
        echo json_encode(['message' => 'Patient added successfully', 'id' => $db->lastInsertId()]);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
    }
}

function updatePatient($db) {
    try {
        $data = json_decode(file_get_contents("php://input"), true);
        
        if (!isset($data['id'])) {
            http_response_code(400);
            echo json_encode(['message' => 'Patient ID is required']);
            return;
        }
        
        $query = "UPDATE patients SET name = ?, age = ?, phone = ?, email = ?, address = ? WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([
            $data['name'],
            $data['age'],
            $data['phone'],
            $data['email'],
            $data['address'] ?? '',
            $data['id']
        ]);
        
        echo json_encode(['message' => 'Patient updated successfully']);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
    }
}

function deletePatient($db) {
    try {
        $id = isset($_GET['id']) ? $_GET['id'] : '';
        
        if (empty($id)) {
            http_response_code(400);
            echo json_encode(['message' => 'Patient ID is required']);
            return;
        }
        
        // Check if patient has prescriptions
        $checkQuery = "SELECT COUNT(*) as count FROM prescriptions WHERE patient_id = ?";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->execute([$id]);
        $result = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            http_response_code(400);
            echo json_encode(['message' => 'Cannot delete patient with existing prescriptions']);
            return;
        }
        
        $query = "DELETE FROM patients WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$id]);
        
        echo json_encode(['message' => 'Patient deleted successfully']);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
    }
}
?>