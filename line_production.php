<?php
session_start();

// Check if user is logged in as line user
if (!isset($_SESSION['line_id']) || !isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_type'] !== 'line') {
    header('Location: line_login.php');
    exit();
}

require_once 'config/database.php';

// Get line user information
$line_name = $_SESSION['line_name'] ?? 'Line User';
$line_number = $_SESSION['line_number'] ?? '';
$line_id = $_SESSION['line_id'];
$user_display = $line_number . ' - ' . $line_name;

// Fetch active parts for dropdown
$conn = getConnection();
$parts = [];
$sqlParts = "SELECT part_number, part_name FROM production_parts WHERE is_active = 1 ORDER BY part_number ASC";
$stmtParts = sqlsrv_query($conn, $sqlParts);
if ($stmtParts) {
    while ($row = sqlsrv_fetch_array($stmtParts, SQLSRV_FETCH_ASSOC)) {
        $parts[] = $row;
    }
    sqlsrv_free_stmt($stmtParts);
}
closeConnection($conn);

// Set page variables
$current_page = 'line-production';
$page_title = 'Material In - ' . $line_number;
$page_heading = 'Material In';
$page_description = 'Record incoming materials for production';
$user_name = $user_display;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/line-management.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .line-sidebar {
            background: linear-gradient(180deg, #27ae60 0%, #229954 100%);
        }
        
        .line-sidebar .nav-item.active {
            border-left-color: #f1c40f;
        }

        .material-form-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2c3e50;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.95rem;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #27ae60;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .submit-btn {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
            color: white;
            padding: 0.9rem 2rem;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
        }

        .submit-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .materials-table-container {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            overflow-x: auto;
        }

        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #ecf0f1;
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .section-title i {
            color: #27ae60;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table thead {
            background-color: #f8f9fa;
        }

        .data-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #dee2e6;
            white-space: nowrap;
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid #ecf0f1;
            color: #495057;
        }

        .data-table tbody tr:hover {
            background-color: #f8f9fa;
        }

        .badge {
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge-success {
            background-color: #d4edda;
            color: #155724;
        }

        .no-data {
            text-align: center;
            padding: 3rem;
            color: #95a5a6;
        }

        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.6);
            animation: fadeIn 0.3s ease;
        }

        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-dialog {
            background-color: white;
            border-radius: 12px;
            width: 90%;
            max-width: 1100px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            animation: slideDown 0.3s ease;
        }

        .modal-header {
            padding: 1.5rem 2rem;
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
            color: white;
            border-radius: 12px 12px 0 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .modal-close {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.25rem 0.75rem;
            border-radius: 5px;
            transition: background-color 0.2s ease;
            line-height: 1;
        }

        .modal-close:hover {
            background-color: rgba(255, 255, 255, 0.3);
        }

        .modal-body {
            padding: 2rem;
        }

        /* View Modal Styles */
        .view-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 1rem;
        }

        .view-field {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 6px;
            border-left: 3px solid #27ae60;
        }

        .view-field-label {
            font-size: 0.85rem;
            color: #7f8c8d;
            font-weight: 600;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .view-field-value {
            font-size: 1rem;
            color: #2c3e50;
            font-weight: 500;
        }

        .view-field-full {
            grid-column: 1 / -1;
        }

        .modal-footer {
            padding: 1.5rem 2rem;
            border-top: 1px solid #ecf0f1;
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }

        .btn-close-modal {
            padding: 0.65rem 1.5rem;
            border: none;
            border-radius: 5px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            background-color: #95a5a6;
            color: white;
        }

        .btn-close-modal:hover {
            background-color: #7f8c8d;
        }

        .add-material-btn {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
            color: white;
            padding: 0.85rem 1.75rem;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 2px 8px rgba(39, 174, 96, 0.2);
        }

        .add-material-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
        }

        /* Action Button Styles */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            white-space: nowrap;
        }

        .btn-view {
            background-color: #3498db;
            color: white;
        }

        .btn-view:hover {
            background-color: #2980b9;
            transform: translateY(-1px);
        }

        .btn-edit {
            background-color: #f39c12;
            color: white;
        }

        .btn-edit:hover {
            background-color: #e67e22;
            transform: translateY(-1px);
        }

        .btn-delete {
            background-color: #e74c3c;
            color: white;
        }

        .btn-delete:hover {
            background-color: #c0392b;
            transform: translateY(-1px);
        }

        .btn-print {
            background-color: #9b59b6;
            color: white;
        }

        .btn-print:hover {
            background-color: #8e44ad;
            transform: translateY(-1px);
        }

        .btn-close-job {
            background-color: #34495e;
            color: white;
        }

        .btn-close-job:hover {
            background-color: #2c3e50;
            transform: translateY(-1px);
        }

        .btn-action:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-open {
            background-color: #d4edda;
            color: #155724;
        }

        .status-closed {
            background-color: #f8d7da;
            color: #721c24;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideDown {
            from { 
                transform: translateY(-30px);
                opacity: 0;
            }
            to { 
                transform: translateY(0);
                opacity: 1;
            }
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .view-grid {
                grid-template-columns: 1fr;
            }
            
            .modal-dialog {
                width: 95%;
                max-height: 95vh;
            }
            
            .modal-body {
                padding: 1.5rem;
            }
            
            .modal-header h2 {
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body class="dashboard-body">
    <!-- Line Sidebar -->
    <aside class="sidebar line-sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-industry"></i>
                <span><?php echo htmlspecialchars($line_number); ?></span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="line_dashboard.php" class="nav-item">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="line_production.php" class="nav-item active">
                <i class="fas fa-tasks"></i>
                <span>Production</span>
            </a>
            <a href="line_parts.php" class="nav-item">
                <i class="fas fa-cogs"></i>
                <span>Parts</span>
            </a>
            <a href="line_reports.php" class="nav-item">
                <i class="fas fa-chart-bar"></i>
                <span>Reports</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="logout.php" class="nav-item logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Header -->
        <header class="dashboard-header">
            <div class="header-left">
                <h1><?php echo $page_heading; ?></h1>
                <p><?php echo $page_description; ?></p>
            </div>
            <div class="header-right">
                <div class="notification-icon">
                    <i class="fas fa-bell"></i>
                    <span class="badge">0</span>
                </div>
                <div class="user-profile">
                    <div class="user-avatar" style="background: linear-gradient(135deg, #27ae60 0%, #229954 100%);">
                        <i class="fas fa-industry"></i>
                    </div>
                    <span class="user-name"><?php echo htmlspecialchars($user_name); ?></span>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <section class="dashboard-content">
            <!-- Material In Records -->
            <div class="materials-table-container">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-history"></i>
                        Material In Records
                    </h2>
                    <button type="button" class="add-material-btn" id="addMaterialBtn">
                        <i class="fas fa-plus"></i>
                        Add Material In
                    </button>
                </div>

                <table class="data-table" id="materialsTable">
                    <thead>
                        <tr>
                            <th>Job ID</th>
                            <th>Date & Time</th>
                            <th>Part Number</th>
                            <th>Raw Material</th>
                            <th>Batch Number</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="materialsTableBody">
                        <tr>
                            <td colspan="6" class="no-data">
                                <i class="fas fa-spinner fa-spin" style="font-size: 2rem;"></i>
                                <p>Loading materials...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Material In Modal -->
    <div id="materialModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h2>
                    <i class="fas fa-inbox"></i>
                    Record Material Receipt
                </h2>
                <button type="button" class="modal-close" id="closeModalBtn">&times;</button>
            </div>
            <div class="modal-body">
                <div id="alertContainer"></div>

                <form id="materialInForm">
                    <input type="hidden" id="materialId" name="materialId" value="">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="receivedDate">Date & Time</label>
                            <input type="datetime-local" id="receivedDate" name="receivedDate" required>
                        </div>

                        <div class="form-group">
                            <label for="partNumber">Part Number</label>
                            <select id="partNumber" name="partNumber" required>
                                <option value="">Select Part Number</option>
                                <?php foreach ($parts as $part): ?>
                                    <option value="<?php echo htmlspecialchars($part['part_number']); ?>">
                                        <?php echo htmlspecialchars($part['part_number'] . ' - ' . $part['part_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="rawMaterial">Raw Material</label>
                            <input type="text" id="rawMaterial" name="rawMaterial" placeholder="Enter raw material name" required>
                        </div>

                        <div class="form-group">
                            <label for="units">Units</label>
                            <select id="units" name="units" required>
                                <option value="">Select Units</option>
                                <option value="Pcs">Pcs (Pieces)</option>
                                <option value="Kg">Kg (Kilograms)</option>
                                <option value="g">g (Grams)</option>
                                <option value="Ltr">Ltr (Liters)</option>
                                <option value="ml">ml (Milliliters)</option>
                                <option value="m">m (Meters)</option>
                                <option value="cm">cm (Centimeters)</option>
                                <option value="Box">Box</option>
                                <option value="Carton">Carton</option>
                                <option value="Dozen">Dozen</option>
                                <option value="Set">Set</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="quantity">Quantity</label>
                            <input type="number" id="quantity" name="quantity" min="1" placeholder="Enter quantity" required>
                        </div>

                        <div class="form-group">
                            <label for="productionQuantity">Production Quantity</label>
                            <input type="number" id="productionQuantity" name="productionQuantity" min="0" placeholder="Enter production quantity">
                        </div>

                        <div class="form-group">
                            <label for="productionUnits">Production Units</label>
                            <select id="productionUnits" name="productionUnits">
                                <option value="">Select Units</option>
                                <option value="Pcs">Pcs (Pieces)</option>
                                <option value="Kg">Kg (Kilograms)</option>
                                <option value="g">g (Grams)</option>
                                <option value="Ltr">Ltr (Liters)</option>
                                <option value="ml">ml (Milliliters)</option>
                                <option value="m">m (Meters)</option>
                                <option value="cm">cm (Centimeters)</option>
                                <option value="Box">Box</option>
                                <option value="Carton">Carton</option>
                                <option value="Dozen">Dozen</option>
                                <option value="Set">Set</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="batchNumber">Batch/Lot Number</label>
                            <input type="text" id="batchNumber" name="batchNumber" placeholder="Enter batch number" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="remarks">Remarks</label>
                        <textarea id="remarks" name="remarks" placeholder="Enter any remarks or notes"></textarea>
                    </div>

                    <button type="submit" class="submit-btn" id="submitBtn">
                        <i class="fas fa-check"></i>
                        Record Material In
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- View Material Modal -->
    <div id="viewMaterialModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h2>
                    <i class="fas fa-eye"></i>
                    Material Details
                </h2>
                <button type="button" class="modal-close" id="closeViewModalBtn">&times;</button>
            </div>
            <div class="modal-body">
                <div class="view-grid">
                    <div class="view-field">
                        <div class="view-field-label">Job ID</div>
                        <div class="view-field-value" id="viewJobId">-</div>
                    </div>
                    <div class="view-field">
                        <div class="view-field-label">Date & Time</div>
                        <div class="view-field-value" id="viewDateTime">-</div>
                    </div>
                    <div class="view-field">
                        <div class="view-field-label">Part Number</div>
                        <div class="view-field-value" id="viewPartNumber">-</div>
                    </div>
                    <div class="view-field">
                        <div class="view-field-label">Raw Material</div>
                        <div class="view-field-value" id="viewRawMaterial">-</div>
                    </div>
                    <div class="view-field">
                        <div class="view-field-label">Units</div>
                        <div class="view-field-value" id="viewUnits">-</div>
                    </div>
                    <div class="view-field">
                        <div class="view-field-label">Quantity</div>
                        <div class="view-field-value" id="viewQuantity">-</div>
                    </div>
                    <div class="view-field">
                        <div class="view-field-label">Production Quantity</div>
                        <div class="view-field-value" id="viewProductionQuantity">-</div>
                    </div>
                    <div class="view-field">
                        <div class="view-field-label">Production Units</div>
                        <div class="view-field-value" id="viewProductionUnits">-</div>
                    </div>
                    <div class="view-field">
                        <div class="view-field-label">Batch/Lot Number</div>
                        <div class="view-field-value" id="viewBatchNumber">-</div>
                    </div>
                    <div class="view-field view-field-full">
                        <div class="view-field-label">Remarks</div>
                        <div class="view-field-value" id="viewRemarks">-</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-close-modal" onclick="closeViewModal()">Close</button>
            </div>
        </div>
    </div>

    <script>
        // Modal control functions
        function openModal() {
            const modal = document.getElementById('materialModal');
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
            setDefaultDateTime();
        }

        function closeModal() {
            const modal = document.getElementById('materialModal');
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
            document.getElementById('materialInForm').reset();
            document.getElementById('materialId').value = '';
            document.getElementById('alertContainer').innerHTML = '';
            document.getElementById('submitBtn').innerHTML = '<i class="fas fa-check"></i> Record Material In';
        }

        // Load materials on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadMaterials();
            
            // Add Material button click
            document.getElementById('addMaterialBtn').addEventListener('click', openModal);
            
            // Close modal button click
            document.getElementById('closeModalBtn').addEventListener('click', closeModal);
            
            // Click outside modal to close
            document.getElementById('materialModal').addEventListener('click', function(e) {
                if (e.target === this) {
                    closeModal();
                }
            });
            
            // Close view modal button click
            document.getElementById('closeViewModalBtn').addEventListener('click', closeViewModal);
            
            // Click outside view modal to close
            document.getElementById('viewMaterialModal').addEventListener('click', function(e) {
                if (e.target === this) {
                    closeViewModal();
                }
            });
            
            // Escape key to close
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    const modal = document.getElementById('materialModal');
                    const viewModal = document.getElementById('viewMaterialModal');
                    if (modal.classList.contains('active')) {
                        closeModal();
                    }
                    if (viewModal.classList.contains('active')) {
                        closeViewModal();
                    }
                }
            });
        });

        // Function to set default date time
        function setDefaultDateTime() {
            const now = new Date();
            // Format to YYYY-MM-DDTHH:MM for datetime-local input
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const dateTimeString = `${year}-${month}-${day}T${hours}:${minutes}`;
            document.getElementById('receivedDate').value = dateTimeString;
        }

        // Handle form submission
        document.getElementById('materialInForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitBtn');
            const alertContainer = document.getElementById('alertContainer');
            const materialId = document.getElementById('materialId').value;
            
            // Determine if this is an update or create
            const isUpdate = materialId !== '';
            const apiUrl = isUpdate ? 'api/update_material_in.php' : 'api/create_material_in.php';
            
            // Get form data
            const formData = {
                receivedDate: document.getElementById('receivedDate').value,
                partNumber: document.getElementById('partNumber').value,
                rawMaterial: document.getElementById('rawMaterial').value,
                units: document.getElementById('units').value,
                quantity: parseInt(document.getElementById('quantity').value),
                productionQuantity: document.getElementById('productionQuantity').value ? parseInt(document.getElementById('productionQuantity').value) : null,
                productionUnits: document.getElementById('productionUnits').value,
                batchNumber: document.getElementById('batchNumber').value,
                remarks: document.getElementById('remarks').value
            };
            
            // Add material ID if updating
            if (isUpdate) {
                formData.id = parseInt(materialId);
            }
            
            // Disable submit button
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            
            try {
                const response = await fetch(apiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(formData)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Show success message
                    alertContainer.innerHTML = `
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            ${result.message}
                        </div>
                    `;
                    
                    // Reload materials table
                    loadMaterials();
                    
                    // Close modal after short delay
                    setTimeout(() => {
                        closeModal();
                    }, 1500);
                } else {
                    // Show error message
                    alertContainer.innerHTML = `
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i>
                            ${result.message}
                        </div>
                    `;
                }
            } catch (error) {
                alertContainer.innerHTML = `
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        An error occurred. Please try again.
                    </div>
                `;
            } finally {
                // Re-enable submit button
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-check"></i> Record Material In';
            }
        });

        // Load materials function
        async function loadMaterials() {
            const tbody = document.getElementById('materialsTableBody');
            
            try {
                const response = await fetch('api/get_material_in.php');
                const result = await response.json();
                
                if (result.success && result.data.length > 0) {
                    tbody.innerHTML = result.data.map(material => {
                        const isClosed = material.jobcard_status === 'closed';
                        const statusBadge = isClosed 
                            ? '<span class="status-badge status-closed">Closed</span>' 
                            : '<span class="status-badge status-open">Open</span>';
                        
                        return `
                        <tr style="${isClosed ? 'opacity: 0.7;' : ''}">
                            <td>
                                <strong style="color: #27ae60;">${material.job_id || '-'}</strong><br>
                                ${statusBadge}
                            </td>
                            <td>${formatDateTime(material.received_date)}</td>
                            <td><strong>${material.part_number}</strong></td>
                            <td>${material.raw_material || '-'}</td>
                            <td>${material.batch_number || '-'}</td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-action btn-view" onclick="viewMaterial(${material.id})">
                                        View
                                    </button>
                                    <button class="btn-action btn-edit" onclick="editMaterial(${material.id})" ${isClosed ? 'disabled' : ''}>
                                        Update
                                    </button>
                                    <button class="btn-action btn-delete" onclick="deleteMaterial(${material.id}, '${material.job_id}')" ${isClosed ? 'disabled' : ''}>
                                        Delete
                                    </button>
                                    <button class="btn-action btn-print" onclick="printJobcard(${material.id})">
                                        Print Jobcard
                                    </button>
                                    <button class="btn-action btn-close-job" onclick="closeJobcard(${material.id}, '${material.job_id}')" ${isClosed ? 'disabled' : ''}>
                                        Close Jobcard
                                    </button>
                                </div>
                            </td>
                        </tr>
                        `;
                    }).join('');
                } else {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="6" class="no-data">
                                <i class="fas fa-inbox" style="font-size: 2rem; color: #bdc3c7;"></i>
                                <p>No material records found.</p>
                            </td>
                        </tr>
                    `;
                }
            } catch (error) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="no-data">
                            <i class="fas fa-exclamation-triangle" style="font-size: 2rem; color: #e74c3c;"></i>
                            <p>Failed to load materials. Please refresh the page.</p>
                        </td>
                    </tr>
                `;
            }
        }

        // Format date time
        function formatDateTime(dateString) {
            const date = new Date(dateString);
            return date.toLocaleString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }

        // View Material Details
        async function viewMaterial(id) {
            try {
                const response = await fetch(`api/get_material_by_id.php?id=${id}`);
                const result = await response.json();
                
                if (result.success) {
                    const material = result.data;
                    
                    // Populate view modal
                    document.getElementById('viewJobId').textContent = material.job_id || '-';
                    document.getElementById('viewDateTime').textContent = formatDateTime(material.received_date);
                    document.getElementById('viewPartNumber').textContent = material.part_number || '-';
                    document.getElementById('viewRawMaterial').textContent = material.raw_material || '-';
                    document.getElementById('viewUnits').textContent = material.units || '-';
                    document.getElementById('viewQuantity').textContent = material.quantity || '-';
                    document.getElementById('viewProductionQuantity').textContent = material.production_quantity || '-';
                    document.getElementById('viewProductionUnits').textContent = material.production_units || '-';
                    document.getElementById('viewBatchNumber').textContent = material.batch_number || '-';
                    document.getElementById('viewRemarks').textContent = material.remarks || '-';
                    
                    // Open view modal
                    openViewModal();
                } else {
                    alert('Failed to load material details: ' + result.message);
                }
            } catch (error) {
                alert('Error loading material details');
            }
        }

        // Open View Modal
        function openViewModal() {
            const modal = document.getElementById('viewMaterialModal');
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        // Close View Modal
        function closeViewModal() {
            const modal = document.getElementById('viewMaterialModal');
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        // Edit Material (opens modal with data pre-filled)
        async function editMaterial(id) {
            try {
                const response = await fetch(`api/get_material_by_id.php?id=${id}`);
                const result = await response.json();
                
                if (result.success) {
                    const material = result.data;
                    
                    // Open modal
                    openModal();
                    
                    // Pre-fill form
                    document.getElementById('materialId').value = material.id;
                    
                    // Format date for datetime-local input
                    const date = new Date(material.received_date);
                    const formattedDate = date.getFullYear() + '-' + 
                        String(date.getMonth() + 1).padStart(2, '0') + '-' + 
                        String(date.getDate()).padStart(2, '0') + 'T' + 
                        String(date.getHours()).padStart(2, '0') + ':' + 
                        String(date.getMinutes()).padStart(2, '0');
                    
                    document.getElementById('receivedDate').value = formattedDate;
                    document.getElementById('partNumber').value = material.part_number;
                    document.getElementById('rawMaterial').value = material.raw_material || '';
                    document.getElementById('units').value = material.units || '';
                    document.getElementById('quantity').value = material.quantity;
                    document.getElementById('productionQuantity').value = material.production_quantity || '';
                    document.getElementById('productionUnits').value = material.production_units || '';
                    document.getElementById('batchNumber').value = material.batch_number || '';
                    document.getElementById('remarks').value = material.remarks || '';
                    
                    // Change submit button text
                    document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Update Material';
                } else {
                    alert('Failed to load material details: ' + result.message);
                }
            } catch (error) {
                alert('Error loading material details');
            }
        }

        // Delete Material
        async function deleteMaterial(id, jobId) {
            if (!confirm(`Are you sure you want to delete material with Job ID: ${jobId}?\n\nThis action cannot be undone.`)) {
                return;
            }
            
            try {
                const response = await fetch('api/delete_material_in.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ id: id })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Material deleted successfully');
                    loadMaterials();
                } else {
                    alert('Failed to delete material: ' + result.message);
                }
            } catch (error) {
                alert('Error deleting material');
            }
        }

        // Print Jobcard
        async function printJobcard(id) {
            try {
                const response = await fetch(`api/get_material_by_id.php?id=${id}`);
                const result = await response.json();
                
                if (result.success) {
                    const material = result.data;
                    
                    // Open print window
                    const printWindow = window.open('', '_blank', 'width=800,height=600');
                    printWindow.document.write(`
                        <!DOCTYPE html>
                        <html>
                        <head>
                            <title>Jobcard - ${material.job_id}</title>
                            <style>
                                body {
                                    font-family: Arial, sans-serif;
                                    padding: 20px;
                                    max-width: 800px;
                                    margin: 0 auto;
                                }
                                .header {
                                    text-align: center;
                                    border-bottom: 3px solid #27ae60;
                                    padding-bottom: 20px;
                                    margin-bottom: 30px;
                                }
                                .header h1 {
                                    color: #27ae60;
                                    margin: 0;
                                }
                                .jobcard-info {
                                    display: grid;
                                    grid-template-columns: repeat(2, 1fr);
                                    gap: 20px;
                                    margin-bottom: 20px;
                                }
                                .info-field {
                                    border: 1px solid #ddd;
                                    padding: 15px;
                                    border-radius: 5px;
                                }
                                .info-label {
                                    font-size: 12px;
                                    color: #7f8c8d;
                                    font-weight: bold;
                                    margin-bottom: 5px;
                                    text-transform: uppercase;
                                }
                                .info-value {
                                    font-size: 16px;
                                    color: #2c3e50;
                                    font-weight: 600;
                                }
                                .full-width {
                                    grid-column: 1 / -1;
                                }
                                .footer {
                                    margin-top: 40px;
                                    padding-top: 20px;
                                    border-top: 2px solid #ecf0f1;
                                    text-align: center;
                                    color: #95a5a6;
                                    font-size: 12px;
                                }
                                @media print {
                                    body { padding: 10px; }
                                    .no-print { display: none; }
                                }
                            </style>
                        </head>
                        <body>
                            <div class="header">
                                <h1>MATERIAL RECEIPT JOBCARD</h1>
                                <p style="margin: 5px 0; color: #7f8c8d;">Job ID: ${material.job_id}</p>
                            </div>
                            
                            <div class="jobcard-info">
                                <div class="info-field">
                                    <div class="info-label">Job ID</div>
                                    <div class="info-value">${material.job_id || '-'}</div>
                                </div>
                                <div class="info-field">
                                    <div class="info-label">Date & Time</div>
                                    <div class="info-value">${formatDateTime(material.received_date)}</div>
                                </div>
                                <div class="info-field">
                                    <div class="info-label">Part Number</div>
                                    <div class="info-value">${material.part_number || '-'}</div>
                                </div>
                                <div class="info-field">
                                    <div class="info-label">Raw Material</div>
                                    <div class="info-value">${material.raw_material || '-'}</div>
                                </div>
                                <div class="info-field">
                                    <div class="info-label">Units</div>
                                    <div class="info-value">${material.units || '-'}</div>
                                </div>
                                <div class="info-field">
                                    <div class="info-label">Quantity</div>
                                    <div class="info-value">${material.quantity || '-'}</div>
                                </div>
                                <div class="info-field">
                                    <div class="info-label">Production Quantity</div>
                                    <div class="info-value">${material.production_quantity || '-'}</div>
                                </div>
                                <div class="info-field">
                                    <div class="info-label">Production Units</div>
                                    <div class="info-value">${material.production_units || '-'}</div>
                                </div>
                                <div class="info-field">
                                    <div class="info-label">Batch/Lot Number</div>
                                    <div class="info-value">${material.batch_number || '-'}</div>
                                </div>
                                <div class="info-field full-width">
                                    <div class="info-label">Remarks</div>
                                    <div class="info-value">${material.remarks || '-'}</div>
                                </div>
                            </div>
                            
                            <div class="footer">
                                <p>Generated on ${new Date().toLocaleString()}</p>
                                <p>WIP-VIROS Production Management System</p>
                            </div>
                            
                            <div class="no-print" style="text-align: center; margin-top: 20px;">
                                <button onclick="window.print()" style="padding: 10px 20px; background: #27ae60; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 16px;">Print</button>
                                <button onclick="window.close()" style="padding: 10px 20px; background: #95a5a6; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; margin-left: 10px;">Close</button>
                            </div>
                        </body>
                        </html>
                    `);
                    printWindow.document.close();
                } else {
                    alert('Failed to load jobcard details: ' + result.message);
                }
            } catch (error) {
                alert('Error loading jobcard details');
            }
        }

        // Close Jobcard
        async function closeJobcard(id, jobId) {
            if (!confirm(`Are you sure you want to close jobcard ${jobId}?\n\nThis will mark the material intake as completed.`)) {
                return;
            }
            
            try {
                const response = await fetch('api/close_jobcard.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ id: id })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Jobcard closed successfully');
                    loadMaterials();
                } else {
                    alert('Failed to close jobcard: ' + result.message);
                }
            } catch (error) {
                alert('Error closing jobcard');
            }
        }
    </script>
</body>
</html>
