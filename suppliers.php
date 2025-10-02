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

// Require authentication for all supplier operations
$auth->requireLogin();
$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        getSuppliers($db);
        break;
    case 'POST':
        addSupplier($db);
        break;
    case 'PUT':
        updateSupplier($db);
        break;
    case 'DELETE':
        deleteSupplier($db);
        break;
    default:
        http_response_code(405);
        echo json_encode(['message' => 'Method not allowed']);
        break;
}

function getSuppliers($db) {
    try {
        $query = "SELECT * FROM suppliers ORDER BY name ASC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode($suppliers);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
    }
}

function addSupplier($db) {
    try {
        $data = json_decode(file_get_contents("php://input"), true);
        
        $query = "INSERT INTO suppliers (name, contact_person, phone, email, address, medicines_supplied, rating) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($query);
        $stmt->execute([
            $data['name'],
            $data['contact_person'],
            $data['phone'],
            $data['email'],
            $data['address'],
            0,
            0.0
        ]);
        
        echo json_encode(['message' => 'Supplier added successfully', 'id' => $db->lastInsertId()]);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
    }
}

function updateSupplier($db) {
    try {
        $data = json_decode(file_get_contents("php://input"), true);
        
        $query = "UPDATE suppliers SET name=?, contact_person=?, phone=?, email=?, address=? WHERE id=?";
        
        $stmt = $db->prepare($query);
        $stmt->execute([
            $data['name'],
            $data['contact_person'],
            $data['phone'],
            $data['email'],
            $data['address'],
            $data['id']
        ]);
        
        echo json_encode(['message' => 'Supplier updated successfully']);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
    }
}

function deleteSupplier($db) {
    try {
        $id = $_GET['id'];
        
        $query = "DELETE FROM suppliers WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$id]);
        
        echo json_encode(['message' => 'Supplier deleted successfully']);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
    }
}
?>