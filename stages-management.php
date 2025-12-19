<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

require_once 'config/database.php';

// Get user information
$user_name = $_SESSION['user_name'] ?? $_SESSION['username'] ?? 'User';

// Fetch all parts from database
$parts = [];
try {
    $conn = getConnection();
    $sql = "SELECT part_number, part_name FROM production_parts WHERE is_active = 1 ORDER BY part_number ASC";
    $stmt = sqlsrv_query($conn, $sql);
    
    if ($stmt === false) {
        throw new Exception(print_r(sqlsrv_errors(), true));
    }
    
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $parts[] = $row;
    }
    
    sqlsrv_free_stmt($stmt);
    sqlsrv_close($conn);
} catch (Exception $e) {
    error_log("Error fetching parts: " . $e->getMessage());
}

// Set page variables for header
$current_page = 'stages-management';
$page_title = 'Stages Management - Viros Admin Panel';
$page_heading = 'Stages Management';
$page_description = 'Manage and monitor your production stages.';

// Include header (which includes sidebar and top header)
require_once 'includes/header.php';
?>

<!-- Include Stages Management CSS -->
<link rel="stylesheet" href="css/stages-management.css">

        <!-- Stages Management Content -->
        <section class="stages-management-content">
            <div class="content-header">
                <h2>Production Stages</h2>
                <div class="header-actions">
                    <div class="filter-group">
                        <label for="partFilter">Filter by Part:</label>
                        <select id="partFilter" class="part-filter" onchange="filterStagesByPart()">
                            <option value="">All Parts</option>
                            <?php foreach ($parts as $part): ?>
                                <option value="<?php echo htmlspecialchars($part['part_number']); ?>">
                                    <?php echo htmlspecialchars($part['part_number'] . ' - ' . $part['part_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn-create-stage" onclick="openCreateStageModal()">
                        <i class="fas fa-plus"></i> Create Stage
                    </button>
                </div>
            </div>
            
            <div class="stages-container">
                <!-- Stages will be displayed here -->
                <div id="stagesTableContainer">
                    <div class="table-responsive">
                        <table class="stages-table">
                            <thead>
                                <tr>
                                    <th>Part Number</th>
                                    <th>Stage Number</th>
                                    <th>Stage Name</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="stagesTableBody">
                                <tr>
                                    <td colspan="5" class="empty-state-cell">
                                        <!-- <p class="empty-state">Loading stages...</p> -->
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- Create Stage Modal -->
        <div id="createStageModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Create New Stage</h3>
                    <span class="close-modal" onclick="closeCreateStageModal()">&times;</span>
                </div>
                <form id="createStageForm" onsubmit="handleCreateStage(event)">
                    <div class="form-grid">
                        <div class="form-group form-group-full">
                            <label for="partNumber">Part Number:</label>
                            <select id="partNumber" name="partNumber" required onchange="onPartSelected()">
                                <option value="">Select Part Number</option>
                                <?php foreach ($parts as $part): ?>
                                    <option value="<?php echo htmlspecialchars($part['part_number']); ?>">
                                        <?php echo htmlspecialchars($part['part_number'] . ' - ' . $part['part_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div id="addStageSection" style="display: none; padding: 0 1.5rem;">
                        <button type="button" class="btn-add-stage" onclick="addStageInput()">
                            <i class="fas fa-plus-circle"></i> Add Stage
                        </button>
                    </div>
                    
                    <div id="stageInputsContainer" style="display: none; padding: 0 1.5rem;">
                        <div class="stages-list">
                            <!-- Stage inputs will be added here dynamically -->
                        </div>
                    </div>
                    
                    <div class="modal-footer" id="modalFooterCreate">
                        <button type="button" class="btn-cancel" onclick="closeCreateStageModal()">Cancel</button>
                        <button type="submit" class="btn-submit" id="btnCreateStage" style="display: none;">Create Stage</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Update Stage Modal -->
        <div id="updateStageModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Update Stage</h3>
                    <span class="close-modal" onclick="closeUpdateStageModal()">&times;</span>
                </div>
                <form id="updateStageForm" onsubmit="handleUpdateStage(event)">
                    <input type="hidden" id="updateStageId" name="updateStageId">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="updatePartNumber">Part Number:</label>
                            <select id="updatePartNumber" name="updatePartNumber" required>
                                <option value="">Select Part Number</option>
                                <?php foreach ($parts as $part): ?>
                                    <option value="<?php echo htmlspecialchars($part['part_number']); ?>">
                                        <?php echo htmlspecialchars($part['part_number'] . ' - ' . $part['part_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="updateStageNumber">Stage Number:</label>
                            <input type="text" id="updateStageNumber" name="updateStageNumber" required placeholder="Enter stage number">
                        </div>
                        
                        <div class="form-group">
                            <label for="updateStageName">Stage Name:</label>
                            <input type="text" id="updateStageName" name="updateStageName" required placeholder="Enter stage name">
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" onclick="closeUpdateStageModal()">Cancel</button>
                        <button type="submit" class="btn-submit">Update Stage</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            let stageCounter = 0;
            let allStages = [];
            
            // Open create modal
            function openCreateStageModal() {
                console.log('Opening create stage modal...');
                const modal = document.getElementById('createStageModal');
                console.log('Modal element:', modal);
                if (modal) {
                    modal.style.display = 'flex';
                    console.log('Modal display set to flex');
                } else {
                    console.error('Modal element not found!');
                }
            }
            
            // Close create modal
            function closeCreateStageModal() {
                document.getElementById('createStageModal').style.display = 'none';
                document.getElementById('createStageForm').reset();
                document.getElementById('addStageSection').style.display = 'none';
                document.getElementById('stageInputsContainer').style.display = 'none';
                document.getElementById('btnCreateStage').style.display = 'none';
                
                // Clear all stage inputs
                document.querySelector('.stages-list').innerHTML = '';
                stageCounter = 0;
            }
            
            // Handle part selection
            function onPartSelected() {
                const partNumber = document.getElementById('partNumber').value;
                const addStageSection = document.getElementById('addStageSection');
                const stageInputsContainer = document.getElementById('stageInputsContainer');
                const btnCreateStage = document.getElementById('btnCreateStage');
                
                if (partNumber) {
                    addStageSection.style.display = 'block';
                    stageInputsContainer.style.display = 'none';
                    btnCreateStage.style.display = 'none';
                    
                    // Clear previous stages
                    document.querySelector('.stages-list').innerHTML = '';
                    stageCounter = 0;
                } else {
                    addStageSection.style.display = 'none';
                    stageInputsContainer.style.display = 'none';
                    btnCreateStage.style.display = 'none';
                    
                    // Clear previous stages
                    document.querySelector('.stages-list').innerHTML = '';
                    stageCounter = 0;
                }
            }
            
            // Add stage input field
            function addStageInput() {
                stageCounter++;
                const stagesList = document.querySelector('.stages-list');
                
                const stageItem = document.createElement('div');
                stageItem.className = 'stage-item';
                stageItem.id = `stage-item-${stageCounter}`;
                
                stageItem.innerHTML = `
                    <div class="stage-item-header">
                        <span class="stage-number">Stage ${stageCounter}</span>
                        <button type="button" class="btn-remove-stage" onclick="removeStageInput(${stageCounter})">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="form-group">
                        <label for="stageName${stageCounter}">Stage Name:</label>
                        <input type="text" id="stageName${stageCounter}" name="stageName${stageCounter}" 
                               class="stage-name-input" required placeholder="Enter stage name">
                    </div>
                `;
                
                stagesList.appendChild(stageItem);
                
                // Show the container and create button
                document.getElementById('stageInputsContainer').style.display = 'block';
                document.getElementById('btnCreateStage').style.display = 'inline-block';
                
                // Focus on the new input
                document.getElementById(`stageName${stageCounter}`).focus();
            }
            
            // Remove stage input
            function removeStageInput(id) {
                const stageItem = document.getElementById(`stage-item-${id}`);
                if (stageItem) {
                    stageItem.remove();
                }
                
                // Check if there are any remaining stages
                const remainingStages = document.querySelectorAll('.stage-item');
                if (remainingStages.length === 0) {
                    document.getElementById('stageInputsContainer').style.display = 'none';
                    document.getElementById('btnCreateStage').style.display = 'none';
                }
            }

            // Open update modal
            function openUpdateStageModal() {
                document.getElementById('updateStageModal').style.display = 'flex';
            }

            // Close update modal
            function closeUpdateStageModal() {
                document.getElementById('updateStageModal').style.display = 'none';
                document.getElementById('updateStageForm').reset();
            }

            // Close modal when clicking outside
            window.onclick = function(event) {
                const createModal = document.getElementById('createStageModal');
                const updateModal = document.getElementById('updateStageModal');
                
                if (event.target === createModal) {
                    closeCreateStageModal();
                }
                if (event.target === updateModal) {
                    closeUpdateStageModal();
                }
            }

            // Handle create form submission
            function handleCreateStage(event) {
                event.preventDefault();
                
                // Collect all stage names
                const stageInputs = document.querySelectorAll('.stage-name-input');
                if (stageInputs.length === 0) {
                    alert('Please add at least one stage');
                    return;
                }
                
                const stages = [];
                let hasEmptyStage = false;
                
                stageInputs.forEach((input, index) => {
                    const value = input.value.trim();
                    if (!value) {
                        hasEmptyStage = true;
                    } else {
                        stages.push({
                            stageNumber: index + 1,
                            stageName: value
                        });
                    }
                });
                
                if (hasEmptyStage) {
                    alert('Please fill in all stage names');
                    return;
                }
                
                const formData = {
                    partNumber: document.getElementById('partNumber').value,
                    stages: stages
                };
                // Submit to backend
                fetch('api/create_stage.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(formData)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        closeCreateStageModal();
                        loadStages();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while creating stages');
                });
            }

            // Handle update form submission
            function handleUpdateStage(event) {
                event.preventDefault();
                
                const formData = {
                    id: document.getElementById('updateStageId').value,
                    partNumber: document.getElementById('updatePartNumber').value,
                    stageNumber: document.getElementById('updateStageNumber').value,
                    stageName: document.getElementById('updateStageName').value
                };
                
                fetch('api/update_stage.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(formData)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        closeUpdateStageModal();
                        loadStages();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while updating stage');
                });
            }

            // Toggle stage status
            function toggleStageStatus(id) {
                if (!confirm('Are you sure you want to change the status of this stage?')) {
                    return;
                }
                
                fetch('api/toggle_stage_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ id: id })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        loadStages();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while toggling stage status');
                });
            }

            // Delete stage
            function deleteStage(id) {
                if (!confirm('Are you sure you want to delete this stage?')) {
                    return;
                }
                
                fetch('api/delete_stage.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ id: id })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        loadStages();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while deleting stage');
                });
            }
            
            // Open edit modal with stage data
            function openEditStageModal(id, partNumber, stageNumber, stageName) {
                document.getElementById('updateStageId').value = id;
                document.getElementById('updatePartNumber').value = partNumber;
                document.getElementById('updateStageNumber').value = stageNumber;
                document.getElementById('updateStageName').value = stageName;
                openUpdateStageModal();
            }
            
            // Load stages from database
            function loadStages() {
                fetch('api/get_stages.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            allStages = data.stages;
                            filterStagesByPart();
                        } else {
                            alert('Error loading stages: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        document.getElementById('stagesTableBody').innerHTML = `
                            <tr>
                                <td colspan="5" class="empty-state-cell">
                                    <p class="empty-state">Error loading stages. Please refresh the page.</p>
                                </td>
                            </tr>
                        `;
                    });
            }
            
            // Filter stages by part number
            function filterStagesByPart() {
                const selectedPart = document.getElementById('partFilter').value;
                
                if (selectedPart === '') {
                    displayStages(allStages);
                } else {
                    const filteredStages = allStages.filter(stage => stage.part_number === selectedPart);
                    displayStages(filteredStages);
                }
            }
            
            // Display stages in table
            function displayStages(stages) {
                const tbody = document.getElementById('stagesTableBody');
                
                if (!stages || stages.length === 0) {
                    const selectedPart = document.getElementById('partFilter').value;
                    const message = selectedPart 
                        ? 'No stages found for the selected part.' 
                        : 'No production stages yet. Click "Create Stage" to add one.';
                    
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="5" class="empty-state-cell">
                                <p class="empty-state">${message}</p>
                            </td>
                        </tr>
                    `;
                    return;
                }
                
                // Clear existing rows
                tbody.innerHTML = '';
                
                stages.forEach(stage => {
                    const statusClass = stage.is_active ? 'status-active' : 'status-inactive';
                    const statusText = stage.is_active ? 'Active' : 'Inactive';
                    const statusBtnClass = stage.is_active ? 'btn-active' : 'btn-inactive';
                    const statusBtnText = stage.is_active ? 'Active' : 'Inactive';
                    
                    const row = document.createElement('tr');
                    
                    row.innerHTML = `
                        <td><strong>${stage.part_number}</strong> - ${stage.part_name || 'N/A'}</td>
                        <td>${stage.stage_number}</td>
                        <td>${stage.stage_name}</td>
                        <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-action btn-status ${statusBtnClass}">
                                    ${statusBtnText}
                                </button>
                                <button class="btn-action btn-edit">
                                    Edit
                                </button>
                                <button class="btn-action btn-delete">
                                    Delete
                                </button>
                            </div>
                        </td>
                    `;
                    
                    // Add event listeners
                    const buttons = row.querySelectorAll('.btn-action');
                    buttons[0].addEventListener('click', () => toggleStageStatus(stage.id));
                    buttons[1].addEventListener('click', () => openEditStageModal(stage.id, stage.part_number, stage.stage_number, stage.stage_name));
                    buttons[2].addEventListener('click', () => deleteStage(stage.id));
                    
                    tbody.appendChild(row);
                });
            }
            
            // Load stages when page loads
            document.addEventListener('DOMContentLoaded', function() {
                loadStages();
            });
        </script>

<?php
// Include footer
require_once 'includes/footer.php';
?>
