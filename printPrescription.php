<?php
session_start();
require_once 'database.php';
require_once 'auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->requireRole('pharmacist');

$prescriptionId = $_GET['id'] ?? 0;

$query = "
    SELECT p.*, pt.name as patient_name, pt.age, pt.phone, 
           m.name as medicine_name, m.price, u.full_name as pharmacist_name
    FROM prescriptions p
    JOIN patients pt ON p.patient_id = pt.id
    JOIN medicines m ON p.medicine_id = m.id
    JOIN users u ON p.user_id = u.id
    WHERE p.id = :id
";

$stmt = $db->prepare($query);
$stmt->bindParam(':id', $prescriptionId);
$stmt->execute();
$prescription = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Prescription</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 30px; }
        .patient-info, .prescription-info { margin-bottom: 20px; }
        .footer { margin-top: 50px; text-align: right; }
        @media print {
            body { margin: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <button class="no-print" onclick="window.print()">Print</button>
    
    <div class="header">
        <h1>Hospital Pharmacy</h1>
        <h2>PRESCRIPTION</h2>
    </div>
    
    <div class="patient-info">
        <h3>Patient Information</h3>
        <p><strong>Name:</strong> <?= $prescription['patient_name'] ?></p>
        <p><strong>Age:</strong> <?= $prescription['age'] ?></p>
        <p><strong>Phone:</strong> <?= $prescription['phone'] ?></p>
    </div>
    
    <div class="prescription-info">
        <h3>Prescription Details</h3>
        <p><strong>Medicine:</strong> <?= $prescription['medicine_name'] ?></p>
        <p><strong>Quantity:</strong> <?= $prescription['quantity'] ?></p>
        <p><strong>Instructions:</strong> <?= $prescription['instructions'] ?></p>
        <p><strong>Prescribed by:</strong> <?= $prescription['pharmacist_name'] ?></p>
        <p><strong>Date:</strong> <?= $prescription['created_at'] ?></p>
    </div>
    
    <div class="footer">
        <p><strong>Pharmacist Signature:</strong> ___________________</p>
    </div>
</body>
</html>