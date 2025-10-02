<?php
require_once 'database.php';

try {
    echo "<p>Creating tables...</p>";
    
    // Medicines table
    $sql_medicine = "CREATE TABLE IF NOT EXISTS medicines (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        category VARCHAR(100) NOT NULL,
        stock INT NOT NULL DEFAULT 0,
        price DECIMAL(10,2) NOT NULL,
        expiry_date DATE NOT NULL,
        supplier VARCHAR(255) NOT NULL,
        status VARCHAR(50) NOT NULL DEFAULT 'In Stock',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql_medicine);
    echo "<p style='color: green;'>✓ Medicines table created!</p>";
    
    // Patients table
    $sql_patient = "CREATE TABLE IF NOT EXISTS patients (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        age INT NOT NULL,
        phone VARCHAR(20) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        address TEXT,
        last_visit DATE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql_patient);
    echo "<p style='color: green;'>✓ Patients table created!</p>";
    
    // Suppliers table
    $sql_suppliers = "CREATE TABLE IF NOT EXISTS suppliers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        contact_person VARCHAR(255) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        address TEXT,
        medicines_supplied INT DEFAULT 0,
        rating DECIMAL(2,1) DEFAULT 0.0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql_suppliers);
    echo "<p style='color: green;'>✓ Suppliers table created!</p>";
    
    // Users table for authentication (create this FIRST because other tables reference it)
    $sql_users = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        full_name VARCHAR(255) NOT NULL,
        role ENUM('admin', 'pharmacist') NOT NULL DEFAULT 'pharmacist',
        is_active BOOLEAN DEFAULT TRUE,
        last_login TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql_users);
    echo "<p style='color: green;'>✓ Users table created!</p>";
    
    // Insurance providers table
    $sql_insurance = "CREATE TABLE IF NOT EXISTS insurance_providers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        contact_person VARCHAR(255),
        phone VARCHAR(20),
        email VARCHAR(255),
        address TEXT,
        coverage_percentage DECIMAL(5,2) DEFAULT 80.00,
        deductible DECIMAL(10,2) DEFAULT 0.00,
        max_coverage_amount DECIMAL(10,2),
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql_insurance);
    echo "<p style='color: green;'>✓ Insurance providers table created!</p>";
    
    // Prescriptions table (now includes user_id foreign key)
    $sql_prescriptions = "CREATE TABLE IF NOT EXISTS prescriptions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_id INT NOT NULL,
        doctor VARCHAR(255) NOT NULL,
        medicine_id INT NOT NULL,
        quantity INT NOT NULL,
        instructions TEXT,
        status VARCHAR(50) NOT NULL DEFAULT 'Active',
        insurance_covered DECIMAL(10,2) DEFAULT 0.00,
        patient_payable DECIMAL(10,2) DEFAULT 0.00,
        total_amount DECIMAL(10,2) DEFAULT 0.00,
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
        FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql_prescriptions);
    echo "<p style='color: green;'>✓ Prescriptions table created!</p>";
    
    // Patient insurance table
    $sql_patient_insurance = "CREATE TABLE IF NOT EXISTS patient_insurance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_id INT NOT NULL,
        provider_id INT NOT NULL,
        policy_number VARCHAR(100) NOT NULL,
        group_number VARCHAR(100),
        effective_date DATE NOT NULL,
        expiry_date DATE,
        copay_amount DECIMAL(10,2) DEFAULT 0.00,
        is_primary BOOLEAN DEFAULT FALSE,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
        FOREIGN KEY (provider_id) REFERENCES insurance_providers(id) ON DELETE CASCADE,
        UNIQUE KEY unique_patient_provider (patient_id, provider_id, is_active)
    )";
    $pdo->exec($sql_patient_insurance);
    echo "<p style='color: green;'>✓ Patient insurance table created!</p>";
    
    // Coverage rules table
    $sql_coverage = "CREATE TABLE IF NOT EXISTS coverage_rules (
        id INT AUTO_INCREMENT PRIMARY KEY,
        provider_id INT NOT NULL,
        medicine_id INT NULL,
        category VARCHAR(100) NULL,
        coverage_type ENUM('percentage', 'fixed_amount', 'not_covered') DEFAULT 'percentage',
        coverage_percentage DECIMAL(5,2) DEFAULT 0.00,
        max_amount DECIMAL(10,2),
        requires_preauth BOOLEAN DEFAULT FALSE,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (provider_id) REFERENCES insurance_providers(id) ON DELETE CASCADE,
        FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql_coverage);
    echo "<p style='color: green;'>✓ Coverage rules table created!</p>";
    
    // Audit log table
    $sql_audit = "CREATE TABLE IF NOT EXISTS audit_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        action VARCHAR(100) NOT NULL,
        table_name VARCHAR(100) NOT NULL,
        record_id INT,
        old_values TEXT,
        new_values TEXT,
        ip_address VARCHAR(45),
        user_agent TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql_audit);
    echo "<p style='color: green;'>✓ Audit log table created!</p>";
    
    // Stock transactions table
    $sql_stockT = "CREATE TABLE IF NOT EXISTS stock_transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        medicine_id INT NOT NULL,
        user_id INT NOT NULL,
        transaction_type ENUM('restock', 'sale', 'adjustment') NOT NULL,
        quantity INT NOT NULL,
        previous_stock INT NOT NULL,
        new_stock INT NOT NULL,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql_stockT);
    echo "<p style='color: green;'>✓ Stock transactions table created!</p>";

    // Create default admin user if no users exist
    $checkUser = $pdo->query("SELECT COUNT(*) as count FROM users")->fetch();
    if ($checkUser['count'] == 0) {
        $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $sql_insert = "INSERT INTO users (username, password, email, full_name, role) 
            VALUES ('admin', '$hashedPassword', 'admin@pharmacy.com', 'System Administrator', 'admin')";
        $pdo->exec($sql_insert);
        echo "<p style='color: green;'>✓ Default admin user created! (username: admin, password: admin123)</p>";
    }
    
    echo "<p style='color: green; font-weight: bold;'>All tables created successfully!</p>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p>Please make sure the database 'hospital_pharmacy' exists and MySQL service is running.</p>";
}
?>