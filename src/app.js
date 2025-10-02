// API Base URL - CORRECTED
const API_BASE = '';

// Current editing IDs
let currentMedicineId = null;
let currentPrescriptionId = null;
let currentPatientId = null;
let currentSupplierId = null;
let medicineItemCount = 0;

// Initialize the application
document.addEventListener('DOMContentLoaded', function() {
    console.log('App.js loaded successfully');
    checkAuthentication();
});

// Authentication functions
async function checkAuthentication() {
    try {
        console.log('Checking authentication...');
        const response = await fetch(`auths.php?action=check`);
        console.log('Auth response status:', response.status);
        
        const result = await response.json();
        console.log('Auth result:', result);
        
        if (!result.logged_in) {
            console.log('User not logged in, redirecting to login...');
            window.location.href = 'login.php';
            return;
        }
        
        console.log('User is authenticated, loading user info...');
        await loadUserInfo();
        initializeApp();
    } catch (error) {
        console.error('Authentication check failed:', error);
        window.location.href = 'login.php';
    }
}

async function loadUserInfo() {
    try {
        const response = await fetch(`auths.php?action=user`);
        const result = await response.json();
        
        if (result.success) {
            document.getElementById('userFullName').textContent = result.user.full_name;
        }
    } catch (error) {
        console.error('Failed to load user info:', error);
    }
}

async function logout() {
    try {
        const response = await fetch(`auths.php?action=logout`, {
            method: 'POST'
        });
        
        if (response.ok) {
            window.location.href = 'login.php';
        }
    } catch (error) {
        console.error('Logout failed:', error);
        window.location.href = 'login.php';
    }
}

function initializeApp() {
    // Set up event listeners
    setupEventListeners();
    
    // Load initial page
    showPage('dashboard');
    
    // Update dashboard
    updateDashboard();
}

function setupEventListeners() {
    // Navigation
    document.querySelectorAll('.nav-item').forEach(item => {
        item.addEventListener('click', function() {
            const page = this.dataset.page;
            showPage(page);
        });
    });

    // Search and filter functionality
    document.getElementById('searchMedicine')?.addEventListener('input', filterMedicines);
    document.getElementById('categoryFilter')?.addEventListener('change', filterMedicines);
    document.getElementById('prescriptionSearch')?.addEventListener('input', filterPrescriptions);
    document.getElementById('statusFilter')?.addEventListener('change', filterPrescriptions);
    document.getElementById('searchPatient')?.addEventListener('input', filterPatients);

    // Modal close on background click
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('show');
            }
        });
    });
}

function showPage(pageId) {
    // Hide all pages
    document.querySelectorAll('.page').forEach(page => {
        page.style.display = 'none';
    });

    // Show selected page
    const pageElement = document.getElementById(pageId);
    if (pageElement) {
        pageElement.style.display = 'block';
    }

    // Update navigation
    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('active');
    });
    
    const activeNav = document.querySelector(`[data-page="${pageId}"]`);
    if (activeNav) {
        activeNav.classList.add('active');
    }

    // Load page-specific content
    switch(pageId) {
        case 'dashboard':
            updateDashboard();
            break;
        case 'inventory':
            loadMedicines();
            break;
        case 'prescriptions':
            loadPrescriptions();
            break;
        case 'patients':
            loadPatients();
            break;
        case 'suppliers':
            loadSuppliers();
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
            break;
    }
}

// Dashboard Functions
async function updateDashboard() {
    try {
        // Determine which dashboard to load based on user role
        const userRole = '<?php echo isset($_SESSION["role"]) ? $_SESSION["role"] : "pharmacist"; ?>';
        const dashboardFile = userRole === 'admin' ? 'adminDashboard.php' : 'pharmacistDashboard.php';
        
        console.log('Loading dashboard from:', dashboardFile);
        const response = await fetch(dashboardFile);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        console.log('Dashboard data:', data);
        
        if (response.ok) {
            // Update statistics - handle both field naming conventions
            if (document.getElementById('totalMedicines')) {
                document.getElementById('totalMedicines').textContent = data.stats.total_medicines || data.stats.totalMedicines || 0;
            }
            if (document.getElementById('totalPrescriptions')) {
                document.getElementById('totalPrescriptions').textContent = data.stats.active_prescriptions || data.stats.activePrescriptions || 0;
            }
            if (document.getElementById('totalPatients')) {
                document.getElementById('totalPatients').textContent = data.stats.total_patients || data.stats.totalPatients || 0;
            }
            if (document.getElementById('lowStockCount')) {
                document.getElementById('lowStockCount').textContent = data.stats.low_stock_count || data.stats.lowStockCount || 0;
            }
            
            // Handle optional fields
            if (document.getElementById('expiringCount')) {
                document.getElementById('expiringCount').textContent = data.stats.expiring_count || 0;
            }
            if (document.getElementById('expiredCount')) {
                document.getElementById('expiredCount').textContent = data.stats.expired_count || 0;
            }

            // Update recent prescriptions
            const recentPrescriptions = data.recentPrescriptions || [];
            const recentPrescriptionsHTML = recentPrescriptions.map(prescription => `
                <div class="prescription-item">
                    <h4>${prescription.patient_name || 'Unknown Patient'}</h4>
                    <p><strong>Medicine:</strong> ${prescription.medicine_names || 'Unknown Medicine'}</p>
                    <p><strong>Doctor:</strong> ${prescription.doctor || 'Unknown Doctor'}</p>
                    <p><strong>Date:</strong> ${prescription.created_at ? prescription.created_at.split(' ')[0] : 'Unknown Date'}</p>
                    <span class="status-badge status-${(prescription.status || 'pending').toLowerCase()}">${prescription.status || 'Pending'}</span>
                </div>
            `).join('');
            
            if (document.getElementById('recentPrescriptions')) {
                document.getElementById('recentPrescriptions').innerHTML = recentPrescriptionsHTML || '<p class="empty-state">No recent prescriptions</p>';
            }

            // Update low stock alerts
            const lowStockMedicines = data.lowStockMedicines || [];
            const lowStockHTML = lowStockMedicines.map(medicine => `
                <div class="alert-item">
                    <h4>${medicine.name || 'Unknown Medicine'}</h4>
                    <p><strong>Current Stock:</strong> ${medicine.stock || 0} units</p>
                    <p><strong>Category:</strong> ${medicine.category || 'Unknown'}</p>
                </div>
            `).join('');
            
            if (document.getElementById('lowStockAlerts')) {
                document.getElementById('lowStockAlerts').innerHTML = lowStockHTML || '<p class="empty-state">No low stock alerts</p>';
            }

            // Update expiring alerts if element exists
            if (document.getElementById('expiringAlerts')) {
                const expiringMedicines = data.expiringMedicines || [];
                const expiringHTML = expiringMedicines.map(medicine => `
                    <div class="alert-item">
                        <h4>${medicine.name || 'Unknown Medicine'}</h4>
                        <p><strong>Expiry Date:</strong> ${medicine.expiry_date || 'Unknown'}</p>
                        <p><strong>Days Remaining:</strong> ${medicine.days_to_expiry || 0} days</p>
                    </div>
                `).join('');
                document.getElementById('expiringAlerts').innerHTML = expiringHTML || '<p class="empty-state">No expiring medicines</p>';
            }
        }
    } catch (error) {
        console.error('Error updating dashboard:', error);
        showNotification('Error loading dashboard data: ' + error.message, 'error');
    }
}

function refreshDashboard() {
    updateDashboard();
    showNotification('Dashboard refreshed successfully!', 'success');
}

// Medicine Management
async function loadMedicines() {
    try {
        const searchTerm = document.getElementById('searchMedicine')?.value || '';
        const category = document.getElementById('categoryFilter')?.value || '';
        
        const params = new URLSearchParams();
        if (searchTerm) params.append('search', searchTerm);
        if (category) params.append('category', category);
        
        const response = await fetch(`medicines.php?${params}`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const medicines = await response.json();
        
        const tbody = document.getElementById('medicinesTableBody');
        if (!tbody) return;

        tbody.innerHTML = medicines.map(medicine => `
            <tr>
                <td>${medicine.name}</td>
                <td>${medicine.category}</td>
                <td>${medicine.stock}</td>
                <td>$${parseFloat(medicine.price).toFixed(2)}</td>
                <td>${medicine.expiry_date}</td>
                <td>${medicine.supplier}</td>
                <td><span class="status-badge ${getStockStatusClass(medicine.stock)}">${medicine.status}</span></td>
                <td>
                    <div class="action-buttons">
                        <button class="btn btn-sm btn-warning" onclick="editMedicine(${medicine.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deleteMedicine(${medicine.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    } catch (error) {
        console.error('Error loading medicines:', error);
        showNotification('Error loading medicines', 'error');
    }
}

function getStockStatusClass(stock) {
    if (stock === 0) return 'status-out-of-stock';
    if (stock < 20) return 'status-low';
    return 'status-in-stock';
}

function filterMedicines() {
    loadMedicines();
}

function showAddMedicineModal() {
    currentMedicineId = null;
    document.getElementById('medicineModalTitle').textContent = 'Add Medicine';
    document.getElementById('medicineForm').reset();
    document.getElementById('medicineModal').classList.add('show');
}

async function editMedicine(id) {
    try {
        const response = await fetch(`medicines.php`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const medicines = await response.json();
        const medicine = medicines.find(m => m.id == id);
        
        if (!medicine) {
            showNotification('Medicine not found', 'error');
            return;
        }

        currentMedicineId = id;
        document.getElementById('medicineModalTitle').textContent = 'Edit Medicine';
        document.getElementById('medicineName').value = medicine.name;
        document.getElementById('medicineCategory').value = medicine.category;
        document.getElementById('medicineStock').value = medicine.stock;
        document.getElementById('medicinePrice').value = medicine.price;
        document.getElementById('medicineExpiry').value = medicine.expiry_date;
        document.getElementById('medicineSupplier').value = medicine.supplier;
        document.getElementById('medicineModal').classList.add('show');
    } catch (error) {
        console.error('Error loading medicine:', error);
        showNotification('Error loading medicine data', 'error');
    }
}

async function saveMedicine() {
    const name = document.getElementById('medicineName').value;
    const category = document.getElementById('medicineCategory').value;
    const stock = parseInt(document.getElementById('medicineStock').value);
    const price = parseFloat(document.getElementById('medicinePrice').value);
    const expiry_date = document.getElementById('medicineExpiry').value;
    const supplier = document.getElementById('medicineSupplier').value;

    if (!name || !category || isNaN(stock) || isNaN(price) || !expiry_date || !supplier) {
        showNotification('Please fill in all fields', 'error');
        return;
    }

    const medicineData = {
        name, category, stock, price, expiry_date, supplier
    };

    try {
        let response;
        if (currentMedicineId) {
            medicineData.id = currentMedicineId;
            response = await fetch(`medicines.php`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(medicineData)
            });
        } else {
            response = await fetch(`medicines.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(medicineData)
            });
        }

        const result = await response.json();
        
        if (response.ok) {
            showNotification(result.message, 'success');
            loadMedicines();
            closeMedicineModal();
            updateDashboard();
        } else {
            if (response.status === 401) {
                window.location.href = 'login.php';
            } else {
                showNotification(result.message, 'error');
            }
        }
    } catch (error) {
        console.error('Error saving medicine:', error);
        if (error.message.includes('401')) {
            window.location.href = 'login.php';
        } else {
            showNotification('Error saving medicine', 'error');
        }
    }
}

async function deleteMedicine(id) {
    if (confirm('Are you sure you want to delete this medicine?')) {
        try {
            const response = await fetch(`medicines.php?id=${id}`, {
                method: 'DELETE'
            });
            
            const result = await response.json();
            
            if (response.ok) {
                showNotification(result.message, 'success');
                loadMedicines();
                updateDashboard();
            } else {
                showNotification(result.message, 'error');
            }
        } catch (error) {
            console.error('Error deleting medicine:', error);
            showNotification('Error deleting medicine', 'error');
        }
    }
}

function closeMedicineModal() {
    document.getElementById('medicineModal').classList.remove('show');
    currentMedicineId = null;
}

// Prescription Management with Multiple Medicines - FIXED VERSION
async function loadPrescriptions() {
    try {
        const searchTerm = document.getElementById('prescriptionSearch')?.value || '';
        const status = document.getElementById('statusFilter')?.value || '';
        
        const params = new URLSearchParams();
        if (searchTerm) params.append('search', searchTerm);
        if (status) params.append('status', status);
        
        const response = await fetch(`prescriptions.php?${params}`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const prescriptions = await response.json();
        
        const tbody = document.getElementById('prescriptionsTableBody');
        if (!tbody) return;

        tbody.innerHTML = prescriptions.map(prescription => `
            <tr>
                <td>${prescription.patient_name}</td>
                <td>
                    ${prescription.medicines ? prescription.medicines.map(med => `
                        <div><small>• ${med.medicine_name} (${med.quantity})</small></div>
                    `).join('') : prescription.medicine_name}
                </td>
                <td>${prescription.total_quantity || prescription.quantity}</td>
                <td>${prescription.doctor}</td>
                <td><span class="status-badge status-${prescription.status.toLowerCase()}">${prescription.status}</span></td>
                <td>${prescription.created_at.split(' ')[0]}</td>
                <td>
                    <div class="action-buttons">
                        <button class="btn btn-sm btn-info" onclick="viewPrescription(${prescription.id})" title="View Details">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-warning" onclick="editPrescription(${prescription.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deletePrescription(${prescription.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    } catch (error) {
        console.error('Error loading prescriptions:', error);
        showNotification('Error loading prescriptions', 'error');
    }
}

function filterPrescriptions() {
    loadPrescriptions();
}

// Add a new medicine item to the prescription - FIXED
function addMedicineItem(medicineId = '', quantity = 1, instructions = '') {
    medicineItemCount++;
    const medicineItems = document.getElementById('medicineItems');
    
    const medicineItemHTML = `
        <div class="medicine-item" id="medicineItem_${medicineItemCount}" style="border: 1px solid #e5e7eb; padding: 1rem; margin-bottom: 1rem; border-radius: 5px; background: #f9fafb;">
            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                <h4 style="margin: 0;">Medicine #${medicineItemCount}</h4>
                <button type="button" class="btn btn-sm btn-danger" onclick="removeMedicineItem(${medicineItemCount})" ${medicineItemCount === 1 ? 'disabled' : ''}>
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label>Medicine</label>
                    <select class="medicine-select" name="medicine_id[]" required>
                        <option value="">Select Medicine</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Quantity</label>
                    <input type="number" class="quantity-input" name="quantity[]" min="1" value="${quantity}" required>
                </div>
            </div>
            <div class="form-group">
                <label>Instructions</label>
                <textarea class="instructions-input" name="instructions[]" rows="2" placeholder="Take as directed...">${instructions}</textarea>
            </div>
        </div>
    `;
    
    medicineItems.insertAdjacentHTML('beforeend', medicineItemHTML);
    
    // Populate medicine dropdown for this item with delay to ensure DOM is ready
    setTimeout(() => {
        populateMedicineDropdown(medicineItemCount, medicineId);
    }, 100);
}

// Remove a medicine item
function removeMedicineItem(itemId) {
    const item = document.getElementById(`medicineItem_${itemId}`);
    if (item) {
        item.remove();
        // Renumber remaining items
        renumberMedicineItems();
    }
}

// Renumber medicine items after removal
function renumberMedicineItems() {
    const items = document.querySelectorAll('.medicine-item');
    medicineItemCount = 0;
    
    items.forEach((item, index) => {
        medicineItemCount++;
        const header = item.querySelector('h4');
        header.textContent = `Medicine #${medicineItemCount}`;
        item.id = `medicineItem_${medicineItemCount}`;
        
        const removeBtn = item.querySelector('button');
        removeBtn.disabled = medicineItemCount === 1;
        removeBtn.setAttribute('onclick', `removeMedicineItem(${medicineItemCount})`);
    });
}

// Populate medicine dropdown for a specific item - FIXED
async function populateMedicineDropdown(itemId, selectedMedicineId = '') {
    try {
        const response = await fetch(`medicines.php`);
        const medicines = await response.json();
        
        const select = document.querySelector(`#medicineItem_${itemId} .medicine-select`);
        if (!select) {
            console.error(`Medicine select element not found for item ${itemId}`);
            return;
        }
        
        select.innerHTML = '<option value="">Select Medicine</option>' +
            medicines.map(medicine => `
                <option value="${medicine.id}" ${medicine.id == selectedMedicineId ? 'selected' : ''} 
                        data-price="${medicine.price}" data-stock="${medicine.stock}"
                        ${medicine.stock <= 0 ? 'disabled' : ''}>
                    ${medicine.name} - $${parseFloat(medicine.price).toFixed(2)} (Stock: ${medicine.stock})
                </option>
            `).join('');
            
    } catch (error) {
        console.error('Error loading medicines:', error);
        showNotification('Error loading medicines for dropdown', 'error');
    }
}

// Show add prescription modal - FIXED
async function showAddPrescriptionModal() {
    try {
        currentPrescriptionId = null;
        document.getElementById('prescriptionForm').reset();
        document.getElementById('medicineItems').innerHTML = '';
        medicineItemCount = 0;
        
        // Load patients
        const patientsResponse = await fetch(`patients.php`);
        const patients = await patientsResponse.json();
        
        // Populate patient dropdown
        const patientSelect = document.getElementById('patientSelect');
        patientSelect.innerHTML = '<option value="">Select Patient</option>' +
            patients.map(patient => `<option value="${patient.id}">${patient.name}</option>`).join('');
        
        // Add first medicine item
        addMedicineItem();
        
        // Show modal after a short delay to ensure DOM is ready
        setTimeout(() => {
            document.getElementById('prescriptionModal').classList.add('show');
        }, 200);
        
    } catch (error) {
        console.error('Error loading prescription data:', error);
        showNotification('Error loading prescription data: ' + error.message, 'error');
    }
}

// Save prescription - FIXED
async function savePrescription() {
    const patient_id = parseInt(document.getElementById('patientSelect').value);
    const doctor = document.getElementById('doctorName').value;
    const notes = document.getElementById('prescriptionNotes').value;

    if (!patient_id || !doctor) {
        showNotification('Please fill in all required fields', 'error');
        return;
    }

    // Collect medicine items
    const medicineItems = [];
    const medicineSelects = document.querySelectorAll('.medicine-select');
    const quantityInputs = document.querySelectorAll('.quantity-input');
    const instructionInputs = document.querySelectorAll('.instructions-input');

    for (let i = 0; i < medicineSelects.length; i++) {
        const medicine_id = parseInt(medicineSelects[i].value);
        const quantity = parseInt(quantityInputs[i].value);
        const instructions = instructionInputs[i].value;

        if (!medicine_id || isNaN(quantity) || quantity <= 0) {
            showNotification('Please fill in all medicine fields correctly', 'error');
            return;
        }

        // Check stock availability
        const selectedOption = medicineSelects[i].options[medicineSelects[i].selectedIndex];
        const stock = parseInt(selectedOption.getAttribute('data-stock'));
        
        if (quantity > stock) {
            showNotification(`Insufficient stock for ${selectedOption.text}. Available: ${stock}`, 'error');
            return;
        }

        medicineItems.push({
            medicine_id,
            quantity,
            instructions
        });
    }

    if (medicineItems.length === 0) {
        showNotification('Please add at least one medicine', 'error');
        return;
    }

    const prescriptionData = {
        patient_id,
        doctor,
        notes,
        medicine_items: medicineItems
    };

    try {
        const response = await fetch(`prescriptions.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(prescriptionData)
        });

        const result = await response.json();
        
        if (response.ok) {
            showNotification(result.message, 'success');
            loadPrescriptions();
            loadMedicines(); // Refresh medicines to update stock
            closePrescriptionModal();
            updateDashboard();
        } else {
            showNotification(result.message, 'error');
        }
    } catch (error) {
        console.error('Error saving prescription:', error);
        showNotification('Error saving prescription', 'error');
    }
}

// Close prescription modal
function closePrescriptionModal() {
    document.getElementById('prescriptionModal').classList.remove('show');
    currentPrescriptionId = null;
    medicineItemCount = 0;
}

// Edit prescription (placeholder - to be implemented)
async function editPrescription(id) {
    showNotification('Edit prescription functionality coming soon', 'info');
}

// Delete prescription
async function deletePrescription(id) {
    if (confirm('Are you sure you want to delete this prescription?')) {
        try {
            const response = await fetch(`prescriptions.php?id=${id}`, {
                method: 'DELETE'
            });
            
            const result = await response.json();
            
            if (response.ok) {
                showNotification(result.message, 'success');
                loadPrescriptions();
                updateDashboard();
            } else {
                showNotification(result.message, 'error');
            }
        } catch (error) {
            console.error('Error deleting prescription:', error);
            showNotification('Error deleting prescription', 'error');
        }
    }
}

// View prescription details
async function viewPrescription(id) {
    try {
        const response = await fetch(`prescriptions.php?id=${id}`);
        const prescription = await response.json();
        
        // Create a modal to show prescription details
        const modalHTML = `
            <div class="modal show" style="display: flex; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
                <div class="modal-content" style="background: white; padding: 2rem; border-radius: 10px; max-width: 700px; max-height: 90vh; overflow-y: auto;">
                    <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                        <h3 class="modal-title" style="font-size: 1.5rem; font-weight: 600; color: #333;">Prescription Details</h3>
                        <button class="close-btn" onclick="this.closest('.modal').remove()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #666;">&times;</button>
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151;"><strong>Patient:</strong></label>
                        <p>${prescription.patient_name}</p>
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151;"><strong>Doctor:</strong></label>
                        <p>${prescription.doctor}</p>
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151;"><strong>Medicines:</strong></label>
                        <div style="margin-top: 10px;">
                            ${prescription.medicines ? prescription.medicines.map(med => `
                                <div style="border: 1px solid #e5e7eb; padding: 10px; margin-bottom: 10px; border-radius: 5px;">
                                    <strong>${med.medicine_name}</strong><br>
                                    Quantity: ${med.quantity}<br>
                                    Instructions: ${med.instructions || 'Take as directed'}
                                </div>
                            `).join('') : 'No medicines found'}
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151;"><strong>Additional Notes:</strong></label>
                        <p>${prescription.notes || 'None'}</p>
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151;"><strong>Status:</strong></label>
                        <span class="status-badge status-${prescription.status.toLowerCase()}">${prescription.status}</span>
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151;"><strong>Date:</strong></label>
                        <p>${prescription.created_at}</p>
                    </div>
                    <div class="form-actions" style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem;">
                        <button type="button" class="btn btn-secondary" onclick="this.closest('.modal').remove()">Close</button>
                    </div>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modalHTML);
    } catch (error) {
        console.error('Error loading prescription details:', error);
        showNotification('Error loading prescription details', 'error');
    }
}

// Patient Management with Insurance Support
async function loadPatients() {
    try {
        const searchTerm = document.getElementById('searchPatient')?.value || '';
        
        const params = new URLSearchParams();
        if (searchTerm) params.append('search', searchTerm);
        
        const response = await fetch(`patients.php?${params}`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const patients = await response.json();
        
        const tbody = document.getElementById('patientsTableBody');
        if (!tbody) return;

        tbody.innerHTML = patients.map(patient => `
            <tr>
                <td>${patient.name}</td>
                <td>${patient.age}</td>
                <td>${patient.phone}</td>
                <td>${patient.email}</td>
                <td>${patient.last_visit || 'N/A'}</td>
                <td>
                    ${patient.has_insurance ? 
                        `<span class="status-badge status-good" title="${patient.insurance_provider} - ${patient.insurance_coverage}%">Insured</span>` : 
                        `<span class="status-badge status-warning">No Insurance</span>`
                    }
                </td>
                <td>
                    <div class="action-buttons">
                        <button class="btn btn-sm btn-warning" onclick="editPatient(${patient.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deletePatient(${patient.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    } catch (error) {
        console.error('Error loading patients:', error);
        showNotification('Error loading patients', 'error');
    }
}

function filterPatients() {
    loadPatients();
}

// Toggle insurance fields visibility
function toggleInsuranceFields() {
    const hasInsurance = document.getElementById('hasInsurance').checked;
    const insuranceFields = document.getElementById('insuranceFields');
    insuranceFields.style.display = hasInsurance ? 'block' : 'none';
    
    // Set required fields when insurance is enabled
    const insuranceProvider = document.getElementById('insuranceProvider');
    const coveragePercentage = document.getElementById('coveragePercentage');
    
    if (hasInsurance) {
        insuranceProvider.required = true;
        coveragePercentage.required = true;
    } else {
        insuranceProvider.required = false;
        coveragePercentage.required = false;
    }
}

function showAddPatientModal() {
    currentPatientId = null;
    document.getElementById('patientForm').reset();
    document.getElementById('hasInsurance').checked = false;
    toggleInsuranceFields();
    document.getElementById('patientModal').classList.add('show');
}

async function editPatient(id) {
    try {
        const response = await fetch(`patients.php`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const patients = await response.json();
        const patient = patients.find(p => p.id == id);
        
        if (!patient) {
            showNotification('Patient not found', 'error');
            return;
        }

        currentPatientId = id;
        document.getElementById('patientName').value = patient.name;
        document.getElementById('patientAge').value = patient.age;
        document.getElementById('patientPhone').value = patient.phone;
        document.getElementById('patientEmail').value = patient.email;
        document.getElementById('patientAddress').value = patient.address || '';
        
        // Load insurance data
        const hasInsurance = patient.has_insurance || false;
        document.getElementById('hasInsurance').checked = hasInsurance;
        document.getElementById('insuranceProvider').value = patient.insurance_provider || '';
        document.getElementById('coveragePercentage').value = patient.insurance_coverage || 80;
        
        // Show/hide insurance fields
        toggleInsuranceFields();
        
        document.getElementById('patientModal').classList.add('show');
    } catch (error) {
        console.error('Error loading patient:', error);
        showNotification('Error loading patient data', 'error');
    }
}

async function savePatient() {
    const name = document.getElementById('patientName').value;
    const age = parseInt(document.getElementById('patientAge').value);
    const phone = document.getElementById('patientPhone').value;
    const email = document.getElementById('patientEmail').value;
    const address = document.getElementById('patientAddress').value;
    const hasInsurance = document.getElementById('hasInsurance').checked;
    const insuranceProvider = document.getElementById('insuranceProvider').value;
    const coveragePercentage = parseFloat(document.getElementById('coveragePercentage').value) || 0;

    if (!name || isNaN(age) || !phone || !email) {
        showNotification('Please fill in all required fields', 'error');
        return;
    }

    // Validate insurance fields if insurance is checked
    if (hasInsurance && (!insuranceProvider || coveragePercentage === 0)) {
        showNotification('Please fill in all insurance information', 'error');
        return;
    }

    const patientData = {
        name, 
        age, 
        phone, 
        email, 
        address,
        has_insurance: hasInsurance,
        insurance_provider: hasInsurance ? insuranceProvider : '',
        insurance_coverage: hasInsurance ? coveragePercentage : 0
    };

    try {
        let response;
        if (currentPatientId) {
            patientData.id = currentPatientId;
            response = await fetch(`patients.php`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(patientData)
            });
        } else {
            response = await fetch(`patients.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(patientData)
            });
        }

        const result = await response.json();
        
        if (response.ok) {
            showNotification(result.message, 'success');
            loadPatients();
            closePatientModal();
            updateDashboard();
        } else {
            showNotification(result.message, 'error');
        }
    } catch (error) {
        console.error('Error saving patient:', error);
        showNotification('Error saving patient', 'error');
    }
}

async function deletePatient(id) {
    if (confirm('Are you sure you want to delete this patient?')) {
        try {
            const response = await fetch(`patients.php?id=${id}`, {
                method: 'DELETE'
            });
            
            const result = await response.json();
            
            if (response.ok) {
                showNotification(result.message, 'success');
                loadPatients();
                updateDashboard();
            } else {
                showNotification(result.message, 'error');
            }
        } catch (error) {
            console.error('Error deleting patient:', error);
            showNotification('Error deleting patient', 'error');
        }
    }
}

function closePatientModal() {
    document.getElementById('patientModal').classList.remove('show');
    currentPatientId = null;
}

// Supplier Management
async function loadSuppliers() {
    try {
        const response = await fetch(`suppliers.php`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const suppliers = await response.json();
        
        const tbody = document.getElementById('supplierTableBody');
        if (!tbody) return;

        tbody.innerHTML = suppliers.map(supplier => `
            <tr>
                <td>${supplier.name}</td>
                <td>${supplier.contact_person}</td>
                <td>${supplier.email}</td>
                <td>${supplier.medicines_supplied}</td>
                <td>
                    <div class="rating">
                        ${generateStars(supplier.rating)}
                    </div>
                </td>
                <td>
                    <div class="action-buttons">
                        <button class="btn btn-sm btn-warning" onclick="editSupplier(${supplier.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deleteSupplier(${supplier.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    } catch (error) {
        console.error('Error loading suppliers:', error);
        showNotification('Error loading suppliers', 'error');
    }
}

function generateStars(rating) {
    const fullStars = Math.floor(rating);
    const hasHalfStar = rating % 1 !== 0;
    const emptyStars = 5 - fullStars - (hasHalfStar ? 1 : 0);
    
    let stars = '';
    for (let i = 0; i < fullStars; i++) {
        stars += '<i class="fas fa-star"></i>';
    }
    if (hasHalfStar) {
        stars += '<i class="fas fa-star-half-alt"></i>';
    }
    for (let i = 0; i < emptyStars; i++) {
        stars += '<i class="far fa-star empty"></i>';
    }
    return stars;
}

function showAddSupplierModal() {
    currentSupplierId = null;
    document.getElementById('supplierForm').reset();
    document.getElementById('supplierModal').classList.add('show');
}

async function editSupplier(id) {
    try {
        const response = await fetch(`suppliers.php`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const suppliers = await response.json();
        const supplier = suppliers.find(s => s.id == id);
        
        if (!supplier) {
            showNotification('Supplier not found', 'error');
            return;
        }

        currentSupplierId = id;
        document.getElementById('supplierName').value = supplier.name;
        document.getElementById('supplierContact').value = supplier.contact_person;
        document.getElementById('supplierPhone').value = supplier.phone;
        document.getElementById('supplierEmail').value = supplier.email;
        document.getElementById('supplierAddress').value = supplier.address || '';
        document.getElementById('supplierModal').classList.add('show');
    } catch (error) {
        console.error('Error loading supplier:', error);
        showNotification('Error loading supplier data', 'error');
    }
}

async function saveSupplier() {
    const name = document.getElementById('supplierName').value;
    const contact_person = document.getElementById('supplierContact').value;
    const phone = document.getElementById('supplierPhone').value;
    const email = document.getElementById('supplierEmail').value;
    const address = document.getElementById('supplierAddress').value;

    if (!name || !contact_person || !phone || !email) {
        showNotification('Please fill in all required fields', 'error');
        return;
    }

    const supplierData = {
        name, contact_person, phone, email, address
    };

    try {
        let response;
        if (currentSupplierId) {
            supplierData.id = currentSupplierId;
            response = await fetch(`suppliers.php`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(supplierData)
            });
        } else {
            response = await fetch(`suppliers.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(supplierData)
            });
        }

        const result = await response.json();
        
        if (response.ok) {
            showNotification(result.message, 'success');
            loadSuppliers();
            closeSupplierModal();
        } else {
            showNotification(result.message, 'error');
        }
    } catch (error) {
        console.error('Error saving supplier:', error);
        showNotification('Error saving supplier', 'error');
    }
}

async function deleteSupplier(id) {
    if (confirm('Are you sure you want to delete this supplier?')) {
        try {
            const response = await fetch(`suppliers.php?id=${id}`, {
                method: 'DELETE'
            });
            
            const result = await response.json();
            
            if (response.ok) {
                showNotification(result.message, 'success');
                loadSuppliers();
            } else {
                showNotification(result.message, 'error');
            }
        } catch (error) {
            console.error('Error deleting supplier:', error);
            showNotification('Error deleting supplier', 'error');
        }
    }
}

function closeSupplierModal() {
    document.getElementById('supplierModal').classList.remove('show');
    currentSupplierId = null;
}

// User Management (Admin Only)
async function loadUsers() {
    try {
        const response = await fetch(`users.php`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const users = await response.json();
        
        const tbody = document.getElementById('usersTableBody');
        if (!tbody) return;

        tbody.innerHTML = users.map(user => `
            <tr>
                <td>${user.full_name}</td>
                <td>${user.username}</td>
                <td>${user.role}</td>
                <td>${user.last_login || 'Never'}</td>
                <td><span class="status-badge status-${user.status || 'active'}">${user.status || 'Active'}</span></td>
                <td>
                    <div class="action-buttons">
                        <button class="btn btn-sm btn-warning" onclick="editUser(${user.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deleteUser(${user.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    } catch (error) {
        console.error('Error loading users:', error);
        showNotification('Error loading users', 'error');
    }
}

// Audit Log (Admin Only)
async function loadAuditLog() {
    try {
        const response = await fetch(`audit.php`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const auditLogs = await response.json();
        
        const tbody = document.getElementById('auditTableBody');
        if (!tbody) return;

        tbody.innerHTML = auditLogs.map(log => `
            <tr>
                <td>${log.username}</td>
                <td>${log.action}</td>
                <td>${log.table_name}</td>
                <td>${log.record_id}</td>
                <td>${log.timestamp}</td>
                <td>${log.ip_address}</td>
            </tr>
        `).join('');
    } catch (error) {
        console.error('Error loading audit log:', error);
        showNotification('Error loading audit log', 'error');
    }
}

// Stock Transactions (Admin Only)
async function loadStockTransactions() {
    try {
        const response = await fetch(`stock.php`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const transactions = await response.json();
        
        const tbody = document.getElementById('stockTransactionsTableBody');
        if (!tbody) return;

        tbody.innerHTML = transactions.map(transaction => `
            <tr>
                <td>${transaction.medicine_name}</td>
                <td>${transaction.transaction_type}</td>
                <td>${transaction.quantity}</td>
                <td>${transaction.username}</td>
                <td>${transaction.timestamp}</td>
                <td>${transaction.notes}</td>
            </tr>
        `).join('');
    } catch (error) {
        console.error('Error loading stock transactions:', error);
        showNotification('Error loading stock transactions', 'error');
    }
}

// Reports Functionality
async function loadReports() {
    try {
        // Load available prescriptions for printing
        const response = await fetch(`prescriptions.php`);
        const prescriptions = await response.json();
        
        // Populate prescription selects for printing
        const printPrescriptionSelect = document.getElementById('printPrescriptionSelect');
        const printBillSelect = document.getElementById('printBillSelect');
        
        if (printPrescriptionSelect) {
            printPrescriptionSelect.innerHTML = '<option value="">Select a prescription</option>' +
                prescriptions.map(p => `<option value="${p.id}">${p.patient_name} - ${p.medicine_names}</option>`).join('');
        }
        
        if (printBillSelect) {
            printBillSelect.innerHTML = '<option value="">Select a prescription</option>' +
                prescriptions.map(p => `<option value="${p.id}">${p.patient_name} - ${p.medicine_names}</option>`).join('');
        }
        
        // Initialize report content
        document.getElementById('reportContent').innerHTML = 
            '<p class="empty-state">Select report type and apply filters to generate report.</p>';
            
    } catch (error) {
        console.error('Error loading reports data:', error);
        showNotification('Error loading reports data', 'error');
    }
}

function generateReport() {
    const reportType = document.getElementById('reportType').value;
    const startDate = document.getElementById('startDate').value;
    const endDate = document.getElementById('endDate').value;
    
    if (!startDate || !endDate) {
        showNotification('Please select both start and end dates.', 'error');
        return;
    }
    
    // Show loading state
    document.getElementById('reportContent').innerHTML = '<p>Generating report...</p>';
    
    // Simulate API call
    setTimeout(() => {
        const reportContent = document.getElementById('reportContent');
        reportContent.innerHTML = `
            <h3>${reportType.charAt(0).toUpperCase() + reportType.slice(1)} Report</h3>
            <p><strong>Period:</strong> ${startDate} to ${endDate}</p>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>125</h3>
                        <p>Total ${reportType === 'sales' ? 'Sales' : reportType === 'inventory' ? 'Items' : 'Medicines'}</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>$${reportType === 'sales' ? '15,250' : '0'}</h3>
                        <p>Total Revenue</p>
                    </div>
                </div>
            </div>
            <p class="empty-state">Detailed report data will be implemented with backend integration.</p>
        `;
        
        showNotification('Report generated successfully!', 'success');
    }, 1000);
}

function applyReportFilters() {
    generateReport(); // Reuse the same functionality
}

// Placeholder functions for user management (to be implemented)
function editUser(id) {
    showNotification('User edit functionality coming soon', 'info');
}

function deleteUser(id) {
    if (confirm('Are you sure you want to delete this user?')) {
        showNotification('User delete functionality coming soon', 'info');
    }
}

// Alias function for compatibility with index.php
function loadDashboardData() {
    updateDashboard();
}

// Print Functions
function printPrescription() {
    const select = document.getElementById('printPrescriptionSelect');
    if (select && select.value) {
        window.open(`printPrescription.php?id=${select.value}`, '_blank');
    } else {
        showNotification('Please select a prescription to print', 'error');
    }
}

function printBill() {
    const select = document.getElementById('printBillSelect');
    if (select && select.value) {
        window.open(`printbill.php?id=${select.value}`, '_blank');
    } else {
        showNotification('Please select a prescription to print bill', 'error');
    }
}

// Utility Functions
function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        <span>${message}</span>
        <button onclick="this.parentElement.remove()" class="notification-close">
            <i class="fas fa-times"></i>
        </button>
    `;

    // Add to body
    document.body.appendChild(notification);

    // Style the notification
    notification.style.cssText = `
        position: fixed;
        top: 100px;
        right: 20px;
        background: ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#3b82f6'};
        color: white;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        z-index: 9999;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        animation: slideIn 0.3s ease;
        max-width: 400px;
    `;

    // Auto remove after 3 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 3000);
}

// Add notification styles
const style = document.createElement('style');
style.textContent = `
    .notification-close {
        background: none;
        border: none;
        color: white;
        cursor: pointer;
        font-size: 1rem;
        margin-left: 0.5rem;
        padding: 0.25rem;
        border-radius: 4px;
        transition: background-color 0.3s ease;
    }
    
    .notification-close:hover {
        background: rgba(255, 255, 255, 0.2);
    }
    
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
`;
document.head.appendChild(style);