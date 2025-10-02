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
    SELECT p.*, pt.name as patient_name, m.name as medicine_name, m.price,
           pt.has_insurance, pt.insurance_provider, pt.insurance_coverage,
           u.full_name as pharmacist_name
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

if (!$prescription) {
    die("Prescription not found");
}

// Calculate amounts
$quantity = $prescription['quantity'];
$unitPrice = $prescription['price'];
$totalAmount = $quantity * $unitPrice;

// Insurance calculations
$hasInsurance = $prescription['has_insurance'];
$insuranceProvider = $prescription['insurance_provider'];
$coveragePercentage = $prescription['insurance_coverage'];

if ($hasInsurance && $coveragePercentage > 0) {
    $insuranceCovered = ($totalAmount * $coveragePercentage) / 100;
    $patientPayable = $totalAmount - $insuranceCovered;
} else {
    $insuranceCovered = 0;
    $patientPayable = $totalAmount;
    $insuranceProvider = 'No Insurance';
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Bill</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 30px; }
        .bill-details { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .bill-details th, .bill-details td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .total-row { font-weight: bold; background-color: #f5f5f5; }
        .insurance-row { background-color: #f0f8ff; }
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
        <h2>BILL RECEIPT</h2>
    </div>
    
    <table class="bill-details">
        <tr>
            <th>Patient Name</th>
            <td><?= htmlspecialchars($prescription['patient_name']) ?></td>
        </tr>
        <tr>
            <th>Medicine</th>
            <td><?= htmlspecialchars($prescription['medicine_name']) ?></td>
        </tr>
        <tr>
            <th>Quantity</th>
            <td><?= $prescription['quantity'] ?></td>
        </tr>
        <tr>
            <th>Unit Price</th>
            <td>$<?= number_format($unitPrice, 2) ?></td>
        </tr>
        <tr>
            <th>Total Amount</th>
            <td>$<?= number_format($totalAmount, 2) ?></td>
        </tr>
        
        <?php if ($hasInsurance): ?>
        <tr class="insurance-row">
            <th>Insurance Provider</th>
            <td><?= htmlspecialchars($insuranceProvider) ?></td>
        </tr>
        <tr class="insurance-row">
            <th>Coverage Percentage</th>
            <td><?= $coveragePercentage ?>%</td>
        </tr>
        <tr class="insurance-row">
            <th>Insurance Covered</th>
            <td>$<?= number_format($insuranceCovered, 2) ?></td>
        </tr>
        <?php endif; ?>
        
        <tr class="total-row">
            <th>Patient Payable</th>
            <td>$<?= number_format($patientPayable, 2) ?></td>
        </tr>
    </table>
    
    <div class="footer">
        <p><strong>Date:</strong> <?= date('Y-m-d H:i:s') ?></p>
        <p><strong>Pharmacist:</strong> <?= htmlspecialchars($prescription['pharmacist_name']) ?></p>
    </div>
</body>
</html>