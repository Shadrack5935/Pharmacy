<?php
session_start();
require_once 'database.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

// Redirect to appropriate dashboard based on role
if ($_SESSION['role'] === 'admin') {
    $dashboardFile = 'adminDashboard.php';
} else {
    $dashboardFile = 'pharmacistDashboard.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Pharmacy Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            color: #333;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .header h1 {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .container {
            display: flex;
            min-height: calc(100vh - 80px);
        }

        .sidebar {
            width: 250px;
            background: white;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            padding: 2rem 0;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem 2rem;
            cursor: pointer;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .nav-item:hover {
            background-color: #f8f9fa;
            border-left-color: #667eea;
        }

        .nav-item.active {
            background-color: #e8f2ff;
            border-left-color: #667eea;
            color: #667eea;
        }

        .main-content {
            flex: 1;
            padding: 2rem;
            overflow-y: auto;
        }

        .page {
            display: none;
        }

        .page.active {
            display: block;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .page-title {
            font-size: 2rem;
            font-weight: 600;
            color: #333;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: transform 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.8rem;
        }

        .btn-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }

        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .stat-icon.medicines { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
        .stat-icon.prescriptions { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }
        .stat-icon.patients { background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); }
        .stat-icon.alerts { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }
        .stat-icon.expiring { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); }
        .stat-icon.expired { background: linear-gradient(135deg, #991b1b 0%, #7f1d1d 100%); }

        .stat-info h3 {
            font-size: 2rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 0.25rem;
        }

        .stat-info p {
            color: #666;
            font-size: 0.9rem;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }

        .content-grid.three-col {
            grid-template-columns: 1fr 1fr 1fr;
        }

        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .card-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #333;
        }

        .card-content {
            padding: 1.5rem;
            max-height: 400px;
            overflow-y: auto;
        }

        .search-filters {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .search-input, .filter-select {
            padding: 0.75rem;
            border: 2px solid #e5e7eb;
            border-radius: 5px;
            font-size: 0.9rem;
            transition: border-color 0.3s ease;
        }

        .search-input:focus, .filter-select:focus {
            outline: none;
            border-color: #667eea;
        }

        .search-input {
            flex: 1;
            min-width: 200px;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .table th,
        .table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        .table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #374151;
        }

        .table tbody tr:hover {
            background-color: #f8f9fa;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-active { background: #dcfce7; color: #166534; }
        .status-completed { background: #dbeafe; color: #1e40af; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-in-stock { background: #dcfce7; color: #166534; }
        .status-low { background: #fef3c7; color: #92400e; }
        .status-out-of-stock { background: #fee2e2; color: #991b1b; }
        .status-expired { background: #fee2e2; color: #991b1b; }
        .status-critical { background: #fecaca; color: #991b1b; }
        .status-warning { background: #fef3c7; color: #92400e; }
        .status-attention { background: #fed7aa; color: #9a3412; }
        .status-good { background: #dcfce7; color: #166534; }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .modal-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #333;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #374151;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e5e7eb;
            border-radius: 5px;
            font-size: 0.9rem;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
        }

        .btn-secondary {
            background: #6b7280;
            color: white;
        }

        .empty-state {
            text-align: center;
            color: #6b7280;
            font-style: italic;
            padding: 2rem;
        }

        .prescription-item,
        .alert-item {
            padding: 1rem;
            border: 1px solid #e5e7eb;
            border-radius: 5px;
            margin-bottom: 1rem;
        }

        .prescription-item h4,
        .alert-item h4 {
            margin-bottom: 0.5rem;
            color: #333;
        }

        .prescription-item p,
        .alert-item p {
            margin-bottom: 0.25rem;
            color: #666;
            font-size: 0.9rem;
        }

        .rating {
            display: flex;
            gap: 0.25rem;
        }

        .rating i {
            color: #fbbf24;
        }

        .rating i.empty {
            color: #d1d5db;
        }

        .refresh-btn {
            background: none;
            border: none;
            color: #667eea;
            cursor: pointer;
            font-size: 1.2rem;
            padding: 0.5rem;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }

        .refresh-btn:hover {
            background: rgba(102, 126, 234, 0.1);
        }

        .report-filters {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .filter-row {
            display: flex;
            gap: 1rem;
            align-items: end;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .export-btn {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
        }

        .critical-alert {
            border-left: 4px solid #ef4444;
            background: #fef2f2;
        }

        .warning-alert {
            border-left: 4px solid #f59e0b;
            background: #fffbeb;
        }

        .info-alert {
            border-left: 4px solid #3b82f6;
            background: #eff6ff;
        }

        .days-remaining {
            font-weight: bold;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
        }

        .days-critical { background: #fee2e2; color: #991b1b; }
        .days-warning { background: #fef3c7; color: #92400e; }
        .days-attention { background: #fed7aa; color: #9a3412; }

        @media (max-width: 768px) {
            .container {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                padding: 1rem 0;
            }

            .content-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-pills"></i> Hospital Pharmacy</h1>
        <div class="user-info">
            <span>Welcome, <strong id="userFullName"><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></strong> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</span>
            <button class="logout-btn" onclick="logout()">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        </div>
    </div>

    <div class="container">
        <div class="sidebar">
            <div class="nav-item active" data-page="dashboard">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </div>
            
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <!-- Admin Specific Menu -->
                <div class="nav-item" data-page="users">
                    <i class="fas fa-users-cog"></i>
                    <span>User Management</span>
                </div>
                <div class="nav-item" data-page="audit">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Audit Log</span>
                </div>
                <div class="nav-item" data-page="stock-management">
                    <i class="fas fa-boxes"></i>
                    <span>Stock Management</span>
                </div>
            <?php endif; ?>
            
            <!-- Common Menu Items -->
            <div class="nav-item" data-page="inventory">
                <i class="fas fa-pills"></i>
                <span>Medicine Inventory</span>
            </div>
            <div class="nav-item" data-page="prescriptions">
                <i class="fas fa-prescription-bottle-alt"></i>
                <span>Prescriptions</span>
            </div>
            <div class="nav-item" data-page="patients">
                <i class="fas fa-users"></i>
                <span>Patients</span>
            </div>
            <div class="nav-item" data-page="suppliers">
                <i class="fas fa-truck"></i>
                <span>Suppliers</span>
            </div>
            
            <?php if ($_SESSION['role'] === 'pharmacist'): ?>
                <!-- Pharmacist Specific Menu -->
                <div class="nav-item" data-page="billing">
                    <i class="fas fa-receipt"></i>
                    <span>Billing & Printing</span>
                </div>
            <?php endif; ?>
            
            <div class="nav-item" data-page="reports">
                <i class="fas fa-chart-bar"></i>
                <span>Reports</span>
            </div>
        </div>

        <div class="main-content">
            <!-- Dashboard Page -->
            <div id="dashboard" class="page active">
                <div class="page-header">
                    <h2 class="page-title">Dashboard</h2>
                    <button class="refresh-btn" onclick="refreshDashboard()" title="Refresh Dashboard">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </div>
                <div id="dashboardContent">
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon medicines">
                                <i class="fas fa-pills"></i>
                            </div>
                            <div class="stat-info">
                                <h3 id="totalMedicines">0</h3>
                                <p>Total Medicines</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon prescriptions">
                                <i class="fas fa-prescription-bottle-alt"></i>
                            </div>
                            <div class="stat-info">
                                <h3 id="totalPrescriptions">0</h3>
                                <p>Prescriptions</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon patients">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-info">
                                <h3 id="totalPatients">0</h3>
                                <p>Total Patients</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon alerts">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="stat-info">
                                <h3 id="lowStockCount">0</h3>
                                <p>Low Stock Alerts</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon expiring">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stat-info">
                                <h3 id="expiringCount">0</h3>
                                <p>Expiring Soon</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon expired">
                                <i class="fas fa-calendar-times"></i>
                            </div>
                            <div class="stat-info">
                                <h3 id="expiredCount">0</h3>
                                <p>Expired</p>
                            </div>
                        </div>
                    </div>

                    <div class="content-grid three-col">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Recent Prescriptions</h3>
                            </div>
                            <div class="card-content" id="recentPrescriptions">
                                Loading...
                            </div>
                        </div>
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Low Stock Alerts</h3>
                            </div>
                            <div class="card-content" id="lowStockAlerts">
                                Loading...
                            </div>
                        </div>
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Expiring Medicines</h3>
                            </div>
                            <div class="card-content" id="expiringAlerts">
                                Loading...
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User Management Page (Admin Only) -->
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <div id="users" class="page">
                    <div class="page-header">
                        <h2 class="page-title">User Management</h2>
                        <button class="btn" onclick="window.location.href='register.php'">
                            <i class="fas fa-user-plus"></i> Add New User
                        </button>
                    </div>
                    <div class="card">
                        <div class="card-content">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Username</th>
                                        <th>Role</th>
                                        <th>Last Login</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="usersTableBody">
                                    <tr><td colspan="6">Loading...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Audit Log Page -->
                <div id="audit" class="page">
                    <div class="page-header">
                        <h2 class="page-title">Audit Log</h2>
                    </div>
                    <div class="card">
                        <div class="card-content">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Action</th>
                                        <th>Table</th>
                                        <th>Record ID</th>
                                        <th>Timestamp</th>
                                        <th>IP Address</th>
                                    </tr>
                                </thead>
                                <tbody id="auditTableBody">
                                    <tr><td colspan="6">Loading...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Stock Management Page -->
                <div id="stock-management" class="page">
                    <div class="page-header">
                        <h2 class="page-title">Stock Management</h2>
                    </div>
                    <div class="card">
                        <div class="card-content">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Medicine</th>
                                        <th>Transaction Type</th>
                                        <th>Quantity</th>
                                        <th>User</th>
                                        <th>Timestamp</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody id="stockTransactionsTableBody">
                                    <tr><td colspan="6">Loading...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Medicine Inventory Page -->
            <div id="inventory" class="page">
                <div class="page-header">
                    <h2 class="page-title">Medicine Inventory</h2>
                    <button class="btn" onclick="showAddMedicineModal()">
                        <i class="fas fa-plus"></i> Add Medicine
                    </button>
                </div>
                <div class="card">
                    <div class="card-header">
                        <div class="search-filters">
                            <input type="text" id="searchMedicine" class="search-input" placeholder="Search medicines...">
                            <select id="categoryFilter" class="filter-select">
                                <option value="">All Categories</option>
                                <option value="Tablet">Tablet</option>
                                <option value="Capsule">Capsule</option>
                                <option value="Syrup">Syrup</option>
                                <option value="Injection">Injection</option>
                            </select>
                        </div>
                    </div>
                    <div class="card-content">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Stock</th>
                                    <th>Price</th>
                                    <th>Expiry Date</th>
                                    <th>Supplier</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="medicinesTableBody">
                                <tr><td colspan="8">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Patients Page -->
            <div id="patients" class="page">
                <div class="page-header">
                    <h2 class="page-title">Patients</h2>
                    <button class="btn" onclick="showAddPatientModal()">
                        <i class="fas fa-plus"></i> Add Patient
                    </button>
                </div>
                <div class="card">
                    <div class="card-header">
                        <input type="text" id="searchPatient" class="search-input" placeholder="Search patients...">
                    </div>
                    <div class="card-content">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Age</th>
                                    <th>Phone</th>
                                    <th>Email</th>
                                    <th>Last Visit</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="patientsTableBody">
                                <tr><td colspan="6">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Prescriptions Page -->
            <div id="prescriptions" class="page">
                <div class="page-header">
                    <h2 class="page-title">Prescriptions</h2>
                    <button class="btn" onclick="showAddPrescriptionModal()">
                        <i class="fas fa-plus"></i> Add Prescription
                    </button>
                </div>
                <div class="card">
                    <div class="card-header">
                        <div class="search-filters">
                            <input type="text" id="prescriptionSearch" class="search-input" placeholder="Search prescriptions...">
                            <select id="statusFilter" class="filter-select">
                                <option value="">All Status</option>
                                <option value="pending">Pending</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <div class="card-content">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Medicine</th>
                                    <th>Quantity</th>
                                    <th>Doctor</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="prescriptionsTableBody">
                                <tr><td colspan="7">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Suppliers Page -->
            <div id="suppliers" class="page">
                <div class="page-header">
                    <h2 class="page-title">Suppliers</h2>
                    <button class="btn" onclick="showAddSupplierModal()">
                        <i class="fas fa-plus"></i> Add Supplier
                    </button>
                </div>
                <div class="card">
                    <div class="card-content">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Contact Person</th>
                                    <th>Email</th>
                                    <th>Medicines Supplied</th>
                                    <th>Rating</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="supplierTableBody">
                                <tr><td colspan="6">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Billing & Printing Page (Pharmacist Only) -->
            <?php if ($_SESSION['role'] === 'pharmacist'): ?>
                <div id="billing" class="page">
                    <div class="page-header">
                        <h2 class="page-title">Billing & Printing</h2>
                    </div>
                    <div class="content-grid">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Print Prescription</h3>
                            </div>
                            <div class="card-content">
                                <div class="form-group">
                                    <label for="printPrescriptionSelect">Select Prescription</label>
                                    <select id="printPrescriptionSelect" class="filter-select">
                                        <option value="">Select a prescription</option>
                                    </select>
                                </div>
                                <button class="btn" onclick="printPrescription()">
                                    <i class="fas fa-print"></i> Print Prescription
                                </button>
                            </div>
                        </div>
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Print Bill</h3>
                            </div>
                            <div class="card-content">
                                <div class="form-group">
                                    <label for="printBillSelect">Select Prescription</label>
                                    <select id="printBillSelect" class="filter-select">
                                        <option value="">Select a prescription</option>
                                    </select>
                                </div>
                                <button class="btn btn-success" onclick="printBill()">
                                    <i class="fas fa-receipt"></i> Print Bill
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Reports Page -->
            <div id="reports" class="page">
                <div class="page-header">
                    <h2 class="page-title">Reports</h2>
                    <button class="btn export-btn" onclick="generateReport()">
                        <i class="fas fa-download"></i> Generate Report
                    </button>
                </div>
                <div class="report-filters">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label for="reportType">Report Type</label>
                            <select id="reportType" class="filter-select">
                                <option value="sales">Sales Report</option>
                                <option value="inventory">Inventory Report</option>
                                <option value="expiry">Expiry Report</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="startDate">Start Date</label>
                            <input type="date" id="startDate" class="filter-select">
                        </div>
                        <div class="filter-group">
                            <label for="endDate">End Date</label>
                            <input type="date" id="endDate" class="filter-select">
                        </div>
                        <button class="btn" onclick="applyReportFilters()">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                    </div>
                </div>
                <div class="card">
                    <div class="card-content" id="reportContent">
                        <p class="empty-state">Select report type and apply filters to generate report.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Medicine Modal -->
    <div id="medicineModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="medicineModalTitle">Add New Medicine</h3>
                <button class="close-btn" onclick="closeMedicineModal()">&times;</button>
            </div>
            <form id="medicineForm" onsubmit="event.preventDefault(); saveMedicine();">
                <div class="form-group">
                    <label for="medicineName">Medicine Name</label>
                    <input type="text" id="medicineName" required>
                </div>
                <div class="form-group">
                    <label for="medicineCategory">Category</label>
                    <select id="medicineCategory" required>
                        <option value="">Select Category</option>
                        <option value="Tablet">Tablet</option>
                        <option value="Capsule">Capsule</option>
                        <option value="Syrup">Syrup</option>
                        <option value="Injection">Injection</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="medicineStock">Stock Quantity</label>
                    <input type="number" id="medicineStock" min="0" required>
                </div>
                <div class="form-group">
                    <label for="medicinePrice">Price ($)</label>
                    <input type="number" id="medicinePrice" min="0" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="medicineExpiry">Expiry Date</label>
                    <input type="date" id="medicineExpiry" required>
                </div>
                <div class="form-group">
                    <label for="medicineSupplier">Supplier</label>
                    <input type="text" id="medicineSupplier" required>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeMedicineModal()">Cancel</button>
                    <button type="submit" class="btn">Save Medicine</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Patient Modal -->
    <!-- Patient Modal -->
<div id="patientModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Add New Patient</h3>
            <button class="close-btn" onclick="closePatientModal()">&times;</button>
        </div>
        <form id="patientForm" onsubmit="event.preventDefault(); savePatient();">
            <div class="form-group">
                <label for="patientName">Full Name</label>
                <input type="text" id="patientName" required>
            </div>
            <div class="form-group">
                <label for="patientAge">Age</label>
                <input type="number" id="patientAge" min="0" max="120" required>
            </div>
            <div class="form-group">
                <label for="patientPhone">Phone</label>
                <input type="tel" id="patientPhone" required>
            </div>
            <div class="form-group">
                <label for="patientEmail">Email</label>
                <input type="email" id="patientEmail" required>
            </div>
            <div class="form-group">
                <label for="patientAddress">Address</label>
                <textarea id="patientAddress" rows="3"></textarea>
            </div>
            
            <!-- Insurance Section -->
            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 0.5rem;">
                    <input type="checkbox" id="hasInsurance" onchange="toggleInsuranceFields()">
                    <span>This patient has insurance coverage</span>
                </label>
            </div>
            
            <div id="insuranceFields" style="display: none; background: #f8f9fa; padding: 1rem; border-radius: 5px; margin: 1rem 0;">
                <div class="form-group">
                    <label for="insuranceProvider">Insurance Provider</label>
                    <select id="insuranceProvider" class="filter-select">
                        <option value="">Select Insurance Provider</option>
                        <option value="Blue Cross">Blue Cross</option>
                        <option value="Aetna">Aetna</option>
                        <option value="UnitedHealthcare">UnitedHealthcare</option>
                        <option value="Cigna">Cigna</option>
                        <option value="Medicare">Medicare</option>
                        <option value="Medicaid">Medicaid</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="coveragePercentage">Coverage Percentage</label>
                    <select id="coveragePercentage" class="filter-select">
                        <option value="100">100% Covered</option>
                        <option value="90">90% Covered</option>
                        <option value="80" selected>80% Covered</option>
                        <option value="70">70% Covered</option>
                        <option value="60">60% Covered</option>
                        <option value="50">50% Covered</option>
                        <option value="40">40% Covered</option>
                        <option value="30">30% Covered</option>
                        <option value="20">20% Covered</option>
                        <option value="10">10% Covered</option>
                        <option value="0">0% Covered</option>
                    </select>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closePatientModal()">Cancel</button>
                <button type="submit" class="btn">Save Patient</button>
            </div>
        </form>
    </div>
</div>

    <!-- Prescription Modal -->
    <!-- Prescription Modal -->
<div id="prescriptionModal" class="modal">
    <div class="modal-content" style="max-width: 800px;">
        <div class="modal-header">
            <h3 class="modal-title">Add New Prescription</h3>
            <button class="close-btn" onclick="closePrescriptionModal()">&times;</button>
        </div>
        <form id="prescriptionForm" onsubmit="event.preventDefault(); savePrescription();">
            <div class="form-group">
                <label for="patientSelect">Patient</label>
                <select id="patientSelect" required>
                    <option value="">Select Patient</option>
                </select>
            </div>
            <div class="form-group">
                <label for="doctorName">Doctor Name</label>
                <input type="text" id="doctorName" required>
            </div>
            
            <!-- Medicine Items Section -->
            <div class="form-group">
                <label>Medicines</label>
                <div id="medicineItems">
                    <!-- Medicine items will be added here dynamically -->
                </div>
                <button type="button" class="btn btn-sm" onclick="addMedicineItem()" style="margin-top: 10px;">
                    <i class="fas fa-plus"></i> Add Another Medicine
                </button>
            </div>
            
            <div class="form-group">
                <label for="prescriptionNotes">Additional Notes</label>
                <textarea id="prescriptionNotes" rows="3" placeholder="Any additional instructions..."></textarea>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closePrescriptionModal()">Cancel</button>
                <button type="submit" class="btn">Save Prescription</button>
            </div>
        </form>
    </div>
</div>
    <!-- Supplier Modal -->
    <div id="supplierModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Add New Supplier</h3>
                <button class="close-btn" onclick="closeSupplierModal()">&times;</button>
            </div>
            <form id="supplierForm" onsubmit="event.preventDefault(); saveSupplier();">
                <div class="form-group">
                    <label for="supplierName">Supplier Name</label>
                    <input type="text" id="supplierName" required>
                </div>
                <div class="form-group">
                    <label for="supplierContact">Contact Person</label>
                    <input type="text" id="supplierContact" required>
                </div>
                <div class="form-group">
                    <label for="supplierEmail">Email</label>
                    <input type="email" id="supplierEmail" required>
                </div>
                <div class="form-group">
                    <label for="supplierPhone">Phone</label>
                    <input type="tel" id="supplierPhone" required>
                </div>
                <div class="form-group">
                    <label for="supplierAddress">Address</label>
                    <textarea id="supplierAddress" rows="3"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeSupplierModal()">Cancel</button>
                    <button type="submit" class="btn">Save Supplier</button>
                </div>
            </form>
        </div>
    </div>
<script src="src/app.js"></script>
<script>
    // Navigation functionality
    document.querySelectorAll('.nav-item').forEach(item => {
        item.addEventListener('click', function() {
            // Remove active class from all items
            document.querySelectorAll('.nav-item').forEach(nav => nav.classList.remove('active'));
            // Add active class to clicked item
            this.classList.add('active');
            
            // Hide all pages
            document.querySelectorAll('.page').forEach(page => page.classList.remove('active'));
            
            // Show selected page
            const pageId = this.getAttribute('data-page');
            document.getElementById(pageId).classList.add('active');
            
            // Load page-specific data using app.js functions
            loadPageData(pageId);
        });
    });

    function logout() {
        if (confirm('Are you sure you want to logout?')) {
            window.location.href = 'logout.php';
        }
    }

    // Pass PHP session data to JavaScript
    const userRole = '<?php echo $_SESSION["role"] ?? "pharmacist"; ?>';
    
    function loadPageData(pageId) {
        switch(pageId) {
            case 'dashboard':
                updateDashboard(); // Use the function from app.js
                break;
            case 'inventory':
                if (typeof loadMedicines === 'function') loadMedicines();
                break;
            case 'patients':
                if (typeof loadPatients === 'function') loadPatients();
                break;
            case 'prescriptions':
                if (typeof loadPrescriptions === 'function') loadPrescriptions();
                break;
            case 'suppliers':
                if (typeof loadSuppliers === 'function') loadSuppliers();
                break;
            case 'users':
                if (typeof loadUsers === 'function') loadUsers();
                break;
            case 'audit':
                if (typeof loadAuditLog === 'function') loadAuditLog();
                break;
            case 'stock-management':
                if (typeof loadStockTransactions === 'function') loadStockTransactions();
                break;
            case 'reports':
                if (typeof loadReports === 'function') loadReports();
                else console.warn('loadReports function not found');
                break;
        }
    }

    // Add missing function definitions
    function loadReports() {
        console.log('Reports page loaded - functionality to be implemented');
        document.getElementById('reportContent').innerHTML = '<p class="empty-state">Reports functionality coming soon.</p>';
    }

    function generateReport() {
        alert('Report generation functionality will be implemented soon.');
    }

    function applyReportFilters() {
        const reportType = document.getElementById('reportType').value;
        const startDate = document.getElementById('startDate').value;
        const endDate = document.getElementById('endDate').value;
        
        if (!startDate || !endDate) {
            alert('Please select both start and end dates.');
            return;
        }
        
        // Simulate report generation
        document.getElementById('reportContent').innerHTML = `
            <h3>${reportType.charAt(0).toUpperCase() + reportType.slice(1)} Report</h3>
            <p><strong>Period:</strong> ${startDate} to ${endDate}</p>
            <p class="empty-state">Report data will be displayed here once implemented.</p>
        `;
    }

    // Load dashboard data on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize the app from app.js
        if (typeof initializeApp === 'function') {
            initializeApp();
        } else {
            // Fallback: load dashboard directly
            updateDashboard();
        }
    });
</script>
</body>
</html>