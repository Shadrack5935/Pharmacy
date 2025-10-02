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

// Require authentication
$auth->requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

try {
    switch($method) {
        case 'GET':
            handleGetRequest($db, $action);
            break;
        case 'POST':
            handlePostRequest($db, $action);
            break;
        case 'PUT':
            handlePutRequest($db, $action);
            break;
        case 'DELETE':
            handleDeleteRequest($db, $action);
            break;
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            break;
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}

function handleGetRequest($db, $action) {
    switch($action) {
        case 'providers':
            getInsuranceProviders($db);
            break;
        case 'coverage':
            getCoverageRules($db);
            break;
        case 'patient-insurance':
            getPatientInsurance($db);
            break;
        case 'calculate-cost':
            calculateMedicineCost($db);
            break;
        case 'coverage-check':
            checkCoverage($db);
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
}

function handlePostRequest($db, $action) {
    $data = json_decode(file_get_contents("php://input"), true);
    
    switch($action) {
        case 'add-provider':
            addInsuranceProvider($db, $data);
            break;
        case 'add-coverage':
            addCoverageRule($db, $data);
            break;
        case 'assign-insurance':
            assignPatientInsurance($db, $data);
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
}

function handlePutRequest($db, $action) {
    $data = json_decode(file_get_contents("php://input"), true);
    
    switch($action) {
        case 'update-provider':
            updateInsuranceProvider($db, $data);
            break;
        case 'update-coverage':
            updateCoverageRule($db, $data);
            break;
        case 'update-patient-insurance':
            updatePatientInsurance($db, $data);
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
}

function handleDeleteRequest($db, $action) {
    $id = isset($_GET['id']) ? $_GET['id'] : null;
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID required']);
        return;
    }
    
    switch($action) {
        case 'provider':
            deleteInsuranceProvider($db, $id);
            break;
        case 'coverage':
            deleteCoverageRule($db, $id);
            break;
        case 'patient-insurance':
            removePatientInsurance($db, $id);
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
}

// Insurance Provider Functions
function getInsuranceProviders($db) {
    $query = "SELECT * FROM insurance_providers WHERE is_active = 1 ORDER BY name";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $providers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $providers]);
}

function addInsuranceProvider($db, $data) {
    $query = "INSERT INTO insurance_providers (name, contact_person, phone, email, address, coverage_percentage, deductible, max_coverage_amount, is_active) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        $data['name'],
        $data['contact_person'],
        $data['phone'],
        $data['email'],
        $data['address'],
        $data['coverage_percentage'],
        $data['deductible'],
        $data['max_coverage_amount']
    ]);
    
    echo json_encode(['success' => true, 'message' => 'Insurance provider added successfully', 'id' => $db->lastInsertId()]);
}

function updateInsuranceProvider($db, $data) {
    $query = "UPDATE insurance_providers SET 
              name = ?, contact_person = ?, phone = ?, email = ?, address = ?, 
              coverage_percentage = ?, deductible = ?, max_coverage_amount = ?
              WHERE id = ?";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        $data['name'],
        $data['contact_person'],
        $data['phone'],
        $data['email'],
        $data['address'],
        $data['coverage_percentage'],
        $data['deductible'],
        $data['max_coverage_amount'],
        $data['id']
    ]);
    
    echo json_encode(['success' => true, 'message' => 'Insurance provider updated successfully']);
}

function deleteInsuranceProvider($db, $id) {
    $query = "UPDATE insurance_providers SET is_active = 0 WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$id]);
    
    echo json_encode(['success' => true, 'message' => 'Insurance provider deactivated successfully']);
}

// Coverage Rules Functions
function getCoverageRules($db) {
    $providerId = isset($_GET['provider_id']) ? $_GET['provider_id'] : null;
    
    $query = "SELECT cr.*, ip.name as provider_name, m.name as medicine_name, m.category as medicine_category
              FROM coverage_rules cr
              JOIN insurance_providers ip ON cr.provider_id = ip.id
              LEFT JOIN medicines m ON cr.medicine_id = m.id
              WHERE cr.is_active = 1";
    
    $params = [];
    
    if ($providerId) {
        $query .= " AND cr.provider_id = ?";
        $params[] = $providerId;
    }
    
    $query .= " ORDER BY ip.name, m.name";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $rules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $rules]);
}

function addCoverageRule($db, $data) {
    $query = "INSERT INTO coverage_rules (provider_id, medicine_id, category, coverage_type, coverage_percentage, max_amount, requires_preauth, is_active) 
              VALUES (?, ?, ?, ?, ?, ?, ?, 1)";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        $data['provider_id'],
        $data['medicine_id'] ?? null,
        $data['category'] ?? null,
        $data['coverage_type'],
        $data['coverage_percentage'],
        $data['max_amount'] ?? null,
        $data['requires_preauth'] ?? 0
    ]);
    
    echo json_encode(['success' => true, 'message' => 'Coverage rule added successfully', 'id' => $db->lastInsertId()]);
}

function updateCoverageRule($db, $data) {
    $query = "UPDATE coverage_rules SET 
              provider_id = ?, medicine_id = ?, category = ?, coverage_type = ?, 
              coverage_percentage = ?, max_amount = ?, requires_preauth = ?
              WHERE id = ?";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        $data['provider_id'],
        $data['medicine_id'] ?? null,
        $data['category'] ?? null,
        $data['coverage_type'],
        $data['coverage_percentage'],
        $data['max_amount'] ?? null,
        $data['requires_preauth'] ?? 0,
        $data['id']
    ]);
    
    echo json_encode(['success' => true, 'message' => 'Coverage rule updated successfully']);
}

function deleteCoverageRule($db, $id) {
    $query = "UPDATE coverage_rules SET is_active = 0 WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$id]);
    
    echo json_encode(['success' => true, 'message' => 'Coverage rule deactivated successfully']);
}

// Patient Insurance Functions
function getPatientInsurance($db) {
    $patientId = isset($_GET['patient_id']) ? $_GET['patient_id'] : null;
    
    $query = "SELECT pi.*, ip.name as provider_name, ip.coverage_percentage as default_coverage, 
                     ip.deductible, ip.max_coverage_amount, p.name as patient_name
              FROM patient_insurance pi
              JOIN insurance_providers ip ON pi.provider_id = ip.id
              JOIN patients p ON pi.patient_id = p.id
              WHERE pi.is_active = 1";
    
    $params = [];
    
    if ($patientId) {
        $query .= " AND pi.patient_id = ?";
        $params[] = $patientId;
    }
    
    $query .= " ORDER BY p.name, ip.name";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $insurance = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $insurance]);
}

function assignPatientInsurance($db, $data) {
    // Check if patient already has this insurance
    $checkQuery = "SELECT id FROM patient_insurance WHERE patient_id = ? AND provider_id = ? AND is_active = 1";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$data['patient_id'], $data['provider_id']]);
    
    if ($checkStmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Patient already has this insurance provider']);
        return;
    }
    
    $query = "INSERT INTO patient_insurance (patient_id, provider_id, policy_number, group_number, effective_date, expiry_date, copay_amount, is_primary, is_active) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        $data['patient_id'],
        $data['provider_id'],
        $data['policy_number'],
        $data['group_number'] ?? null,
        $data['effective_date'],
        $data['expiry_date'] ?? null,
        $data['copay_amount'] ?? 0,
        $data['is_primary'] ?? 0
    ]);
    
    echo json_encode(['success' => true, 'message' => 'Patient insurance assigned successfully', 'id' => $db->lastInsertId()]);
}

function updatePatientInsurance($db, $data) {
    $query = "UPDATE patient_insurance SET 
              policy_number = ?, group_number = ?, effective_date = ?, expiry_date = ?, 
              copay_amount = ?, is_primary = ?
              WHERE id = ?";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        $data['policy_number'],
        $data['group_number'] ?? null,
        $data['effective_date'],
        $data['expiry_date'] ?? null,
        $data['copay_amount'] ?? 0,
        $data['is_primary'] ?? 0,
        $data['id']
    ]);
    
    echo json_encode(['success' => true, 'message' => 'Patient insurance updated successfully']);
}

function removePatientInsurance($db, $id) {
    $query = "UPDATE patient_insurance SET is_active = 0 WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$id]);
    
    echo json_encode(['success' => true, 'message' => 'Patient insurance removed successfully']);
}

// Cost Calculation Functions
function calculateMedicineCost($db) {
    $patientId = $_GET['patient_id'] ?? null;
    $medicineId = $_GET['medicine_id'] ?? null;
    $quantity = $_GET['quantity'] ?? 1;
    
    if (!$patientId || !$medicineId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Patient ID and Medicine ID required']);
        return;
    }
    
    // Get medicine details
    $medicineQuery = "SELECT * FROM medicines WHERE id = ?";
    $medicineStmt = $db->prepare($medicineQuery);
    $medicineStmt->execute([$medicineId]);
    $medicine = $medicineStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$medicine) {
        echo json_encode(['success' => false, 'message' => 'Medicine not found']);
        return;
    }
    
    $totalCost = $medicine['price'] * $quantity;
    
    // Get patient's primary insurance
    $insuranceQuery = "SELECT pi.*, ip.* FROM patient_insurance pi
                       JOIN insurance_providers ip ON pi.provider_id = ip.id
                       WHERE pi.patient_id = ? AND pi.is_primary = 1 AND pi.is_active = 1
                       AND (pi.expiry_date IS NULL OR pi.expiry_date >= CURDATE())";
    
    $insuranceStmt = $db->prepare($insuranceQuery);
    $insuranceStmt->execute([$patientId]);
    $insurance = $insuranceStmt->fetch(PDO::FETCH_ASSOC);
    
    $costBreakdown = [
        'medicine_name' => $medicine['name'],
        'unit_price' => $medicine['price'],
        'quantity' => $quantity,
        'total_cost' => $totalCost,
        'insurance_coverage' => 0,
        'patient_payment' => $totalCost,
        'copay' => 0,
        'coverage_details' => null
    ];
    
    if ($insurance) {
        // Check for specific coverage rules
        $coverageQuery = "SELECT * FROM coverage_rules 
                         WHERE provider_id = ? AND is_active = 1
                         AND (medicine_id = ? OR (medicine_id IS NULL AND category = ?))
                         ORDER BY medicine_id DESC LIMIT 1";
        
        $coverageStmt = $db->prepare($coverageQuery);
        $coverageStmt->execute([$insurance['provider_id'], $medicineId, $medicine['category']]);
        $coverage = $coverageStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($coverage) {
            $coveragePercentage = $coverage['coverage_percentage'];
            $maxAmount = $coverage['max_amount'];
            
            $insuranceCoverage = ($totalCost * $coveragePercentage) / 100;
            
            if ($maxAmount && $insuranceCoverage > $maxAmount) {
                $insuranceCoverage = $maxAmount;
            }
            
            $costBreakdown['insurance_coverage'] = $insuranceCoverage;
            $costBreakdown['patient_payment'] = $totalCost - $insuranceCoverage + $insurance['copay_amount'];
            $costBreakdown['copay'] = $insurance['copay_amount'];
            $costBreakdown['coverage_details'] = [
                'provider_name' => $insurance['name'],
                'coverage_percentage' => $coveragePercentage,
                'max_amount' => $maxAmount,
                'requires_preauth' => $coverage['requires_preauth']
            ];
        } else {
            // Use default insurance coverage
            $insuranceCoverage = ($totalCost * $insurance['coverage_percentage']) / 100;
            
            if ($insurance['max_coverage_amount'] && $insuranceCoverage > $insurance['max_coverage_amount']) {
                $insuranceCoverage = $insurance['max_coverage_amount'];
            }
            
            $costBreakdown['insurance_coverage'] = $insuranceCoverage;
            $costBreakdown['patient_payment'] = $totalCost - $insuranceCoverage + $insurance['copay_amount'];
            $costBreakdown['copay'] = $insurance['copay_amount'];
            $costBreakdown['coverage_details'] = [
                'provider_name' => $insurance['name'],
                'coverage_percentage' => $insurance['coverage_percentage'],
                'max_amount' => $insurance['max_coverage_amount'],
                'requires_preauth' => false
            ];
        }
    }
    
    echo json_encode(['success' => true, 'data' => $costBreakdown]);
}

function checkCoverage($db) {
    $patientId = $_GET['patient_id'] ?? null;
    $medicineId = $_GET['medicine_id'] ?? null;
    
    if (!$patientId || !$medicineId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Patient ID and Medicine ID required']);
        return;
    }
    
    // Get patient's insurance and coverage details
    $query = "SELECT pi.*, ip.name as provider_name, ip.coverage_percentage as default_coverage,
                     cr.coverage_percentage as specific_coverage, cr.max_amount, cr.requires_preauth,
                     m.name as medicine_name, m.category
              FROM patient_insurance pi
              JOIN insurance_providers ip ON pi.provider_id = ip.id
              JOIN medicines m ON m.id = ?
              LEFT JOIN coverage_rules cr ON (cr.provider_id = ip.id AND cr.is_active = 1 
                                             AND (cr.medicine_id = ? OR (cr.medicine_id IS NULL AND cr.category = m.category)))
              WHERE pi.patient_id = ? AND pi.is_active = 1
              AND (pi.expiry_date IS NULL OR pi.expiry_date >= CURDATE())
              ORDER BY pi.is_primary DESC, cr.medicine_id DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$medicineId, $medicineId, $patientId]);
    $coverageInfo = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $coverageInfo]);
}
?>