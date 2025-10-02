<?php
class Auth {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public function login($username, $password) {
        $query = "SELECT * FROM users WHERE username = :username AND is_active = 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['logged_in'] = true;
            
            // Update last login
            $updateQuery = "UPDATE users SET last_login = NOW() WHERE id = :id";
            $updateStmt = $this->db->prepare($updateQuery);
            $updateStmt->bindParam(':id', $user['id']);
            $updateStmt->execute();
            
            $this->logAudit('LOGIN', 'users', $user['id'], null, null);
            
            return ['success' => true, 'message' => 'Login successful', 'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'full_name' => $user['full_name'],
                'role' => $user['role']
            ]];
        }
        
        return ['success' => false, 'message' => 'Invalid username or password'];
    }
    
    public function register($username, $password, $email, $full_name, $role = 'pharmacist') {
        // Check if user is admin (only admins can register users)
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            return ['success' => false, 'message' => 'Only administrators can register new users.'];
        }
        
        // Validate input
        if (empty($username) || empty($password) || empty($email) || empty($full_name)) {
            return ['success' => false, 'message' => 'All fields are required.'];
        }
        
        // Check if username or email already exists
        $checkQuery = "SELECT id FROM users WHERE username = :username OR email = :email";
        $checkStmt = $this->db->prepare($checkQuery);
        $checkStmt->bindParam(':username', $username);
        $checkStmt->bindParam(':email', $email);
        $checkStmt->execute();
        
        if ($checkStmt->fetch()) {
            return ['success' => false, 'message' => 'Username or email already exists.'];
        }
        
        // Validate role
        if (!in_array($role, ['admin', 'pharmacist'])) {
            return ['success' => false, 'message' => 'Invalid role specified.'];
        }
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert new user
        $query = "INSERT INTO users (username, password, email, full_name, role) 
                  VALUES (:username, :password, :email, :full_name, :role)";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':full_name', $full_name);
        $stmt->bindParam(':role', $role);
        
        if ($stmt->execute()) {
            $userId = $this->db->lastInsertId();
            
            // Log the action
            $this->logAudit('USER_REGISTER', 'users', $userId, null, json_encode([
                'username' => $username,
                'role' => $role,
                'added_by' => $_SESSION['user_id']
            ]));
            
            return ['success' => true, 'message' => 'User registered successfully.'];
        } else {
            return ['success' => false, 'message' => 'Failed to register user.'];
        }
    }
    
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            $this->logAudit('LOGOUT', 'users', $_SESSION['user_id'], null, null);
        }
        
        session_destroy();
        return ['success' => true, 'message' => 'Logout successful'];
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    public function getCurrentUser() {
        if ($this->isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'full_name' => $_SESSION['full_name'],
                'role' => $_SESSION['role']
            ];
        }
        return null;
    }
    
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: login.php');
            exit();
        }
    }
    
    public function requireRole($requiredRole) {
        $this->requireLogin();
        
        if ($_SESSION['role'] !== $requiredRole) {
            http_response_code(403);
            echo json_encode(['message' => 'Access denied. Insufficient permissions.']);
            exit();
        }
    }
    
    public function logAudit($action, $table, $recordId, $oldValues, $newValues) {
        if (!isset($_SESSION['user_id'])) return;
        
        $query = "INSERT INTO audit_log (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) 
                  VALUES (:user_id, :action, :table_name, :record_id, :old_values, :new_values, :ip_address, :user_agent)";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->bindParam(':action', $action);
        $stmt->bindParam(':table_name', $table);
        $stmt->bindParam(':record_id', $recordId);
        $stmt->bindParam(':old_values', $oldValues);
        $stmt->bindParam(':new_values', $newValues);
        $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
        $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);
        
        $stmt->execute();
    }
}
?>