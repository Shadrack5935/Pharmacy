<?php
// Remove session_start() since Auth class handles it
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'database.php';
require_once 'auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

try {
    switch($method) {
        case 'POST':
            if ($action === 'login') {
                handleLogin($auth);
            } elseif ($action === 'register') {
                handleRegister($auth);
            } elseif ($action === 'logout') {
                handleLogout($auth);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
            }
            break;
        case 'GET':
            if ($action === 'check') {
                checkAuthStatus($auth);
            } elseif ($action === 'user') {
                getCurrentUser($auth);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
            }
            break;
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}

function handleLogin($auth) {
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!isset($data['username']) || !isset($data['password'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Username and password required']);
        return;
    }
    
    $username = trim($data['username']);
    $password = trim($data['password']);
    
    if (empty($username) || empty($password)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Username and password cannot be empty']);
        return;
    }
    
    $result = $auth->login($username, $password);
    
    if ($result['success']) {
        echo json_encode($result);
    } else {
        http_response_code(401);
        echo json_encode($result);
    }
}

function handleRegister($auth) {
    // Check if user is already logged in and is admin
    if (!$auth->isLoggedIn() || $_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Only administrators can register new users']);
        return;
    }
    
    $data = json_decode(file_get_contents("php://input"), true);
    
    $requiredFields = ['username', 'password', 'email', 'full_name'];
    foreach ($requiredFields as $field) {
        if (!isset($data[$field]) || empty(trim($data[$field]))) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            return;
        }
    }
    
    $username = trim($data['username']);
    $password = trim($data['password']);
    $email = trim($data['email']);
    $full_name = trim($data['full_name']);
    $role = isset($data['role']) ? trim($data['role']) : 'pharmacist';
    
    // Validate role
    if (!in_array($role, ['admin', 'pharmacist'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid role specified']);
        return;
    }
    
    // Validate password strength
    if (strlen($password) < 6) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters long']);
        return;
    }
    
    $result = $auth->register($username, $password, $email, $full_name, $role);
    
    if ($result['success']) {
        echo json_encode($result);
    } else {
        http_response_code(400);
        echo json_encode($result);
    }
}

function handleLogout($auth) {
    $result = $auth->logout();
    echo json_encode($result);
}

function checkAuthStatus($auth) {
    $isLoggedIn = $auth->isLoggedIn();
    echo json_encode(['logged_in' => $isLoggedIn]);
}

function getCurrentUser($auth) {
    $user = $auth->getCurrentUser();
    if ($user) {
        echo json_encode(['success' => true, 'user' => $user]);
    } else {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    }
}
?>