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

// Set page variables for header
$current_page = 'part-management';
$page_title = 'Part Management - Viros Admin Panel';
$page_heading = 'Part Management';
$page_description = 'Manage and monitor your production parts.';

// Include header (which includes sidebar and top header)
require_once 'includes/header.php';
?>

<!-- Include Part Management CSS -->
<link rel="stylesheet" href="css/part-management.css">

        <!-- Part Management Content -->
        <section class="part-management-content">
            <div class="content-header">
                <h2>Production Parts</h2>
                <button class="btn-create-part" onclick="openCreatePartModal()">
                    <i class="fas fa-plus"></i> Create Part
                </button>
            </div>
            
            <div class="parts-container">
                <!-- Parts will be displayed here -->
                <div id="partsTableContainer">
                    <p class="empty-state">Loading parts...</p>
                </div>
            </div>
        </section>

        <!-- Create Part Modal -->
        <div id="createPartModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Create New Part</h3>
                    <span class="close-modal" onclick="closeCreatePartModal()">&times;</span>
                </div>
                <form id="createPartForm" onsubmit="handleCreatePart(event)">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="partNumber">Part Number:</label>
                            <input type="text" id="partNumber" name="partNumber" required placeholder="Enter part number">
                        </div>
                        
                        <div class="form-group">
                            <label for="partName">Part Name:</label>
                            <input type="text" id="partName" name="partName" required placeholder="Enter part name">
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" onclick="closeCreatePartModal()">Cancel</button>
                        <button type="submit" class="btn-submit">Create Part</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Update Part Modal -->
        <div id="updatePartModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Update Part</h3>
                    <span class="close-modal" onclick="closeUpdatePartModal()">&times;</span>
                </div>
                <form id="updatePartForm" onsubmit="handleUpdatePart(event)">
                    <input type="hidden" id="updatePartId" name="updatePartId">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="updatePartNumber">Part Number:</label>
                            <input type="text" id="updatePartNumber" name="updatePartNumber" required placeholder="Enter part number">
                        </div>
                        
                        <div class="form-group">
                            <label for="updatePartName">Part Name:</label>
                            <input type="text" id="updatePartName" name="updatePartName" required placeholder="Enter part name">
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" onclick="closeUpdatePartModal()">Cancel</button>
                        <button type="submit" class="btn-submit">Update Part</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            // Load parts on page load
            document.addEventListener('DOMContentLoaded', function() {
                loadParts();
            });

            // Load all parts
            function loadParts() {
                fetch('api/get_parts.php')
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        console.log('API Response:', data);
                        if (data.success) {
                            displayParts(data.data);
                            if (data.message) {
                                console.warn(data.message);
                            }
                        } else {
                            document.getElementById('partsTableContainer').innerHTML = 
                                '<p class="empty-state">Error loading parts: ' + (data.message || 'Unknown error') + '</p>';
                        }
                    })
                    .catch(error => {
                        console.error('Error loading parts:', error);
                        document.getElementById('partsTableContainer').innerHTML = 
                            '<p class="empty-state">Error connecting to server. Please check the browser console for details.</p>';
                    });
            }

            // Display parts in table
            function displayParts(parts) {
                const container = document.getElementById('partsTableContainer');
                
                if (parts.length === 0) {
                    container.innerHTML = '<p class="empty-state">No production parts yet. Click "Create Part" to add one.</p>';
                    return;
                }
                
                let tableHTML = `
                    <div class="table-responsive">
                        <table class="parts-table">
                            <thead>
                                <tr>
                                    <th>Part Number</th>
                                    <th>Part Name</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                `;
                
                parts.forEach(part => {
                    tableHTML += `
                        <tr>
                            <td><strong>${part.part_number}</strong></td>
                            <td>${part.part_name}</td>
                            <td><span class="status-badge ${part.is_active ? 'status-active' : 'status-inactive'}">${part.is_active ? 'Active' : 'Inactive'}</span></td>
                            <td class="action-buttons">
                                <button class="btn-action btn-status ${part.is_active ? 'btn-active' : 'btn-inactive'}" onclick="togglePartStatus(${part.id}, ${part.is_active})">
                                    ${part.is_active ? 'Active' : 'Inactive'}
                                </button>
                                <button class="btn-action btn-edit" onclick="openUpdatePartModal(${part.id}, '${part.part_number}', '${part.part_name}')">
                                    Edit
                                </button>
                                <button class="btn-action btn-delete" onclick="deletePart(${part.id})">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    `;
                });
                
                tableHTML += `
                            </tbody>
                        </table>
                    </div>
                `;
                
                container.innerHTML = tableHTML;
            }

            // Open create modal
            function openCreatePartModal() {
                document.getElementById('createPartModal').style.display = 'flex';
            }

            // Close create modal
            function closeCreatePartModal() {
                document.getElementById('createPartModal').style.display = 'none';
                document.getElementById('createPartForm').reset();
            }

            // Open update modal with part data
            function openUpdatePartModal(id, partNumber, partName) {
                document.getElementById('updatePartId').value = id;
                document.getElementById('updatePartNumber').value = partNumber;
                document.getElementById('updatePartName').value = partName;
                document.getElementById('updatePartModal').style.display = 'flex';
            }

            // Close update modal
            function closeUpdatePartModal() {
                document.getElementById('updatePartModal').style.display = 'none';
                document.getElementById('updatePartForm').reset();
            }

            // Close modal when clicking outside
            window.onclick = function(event) {
                const createModal = document.getElementById('createPartModal');
                const updateModal = document.getElementById('updatePartModal');
                
                if (event.target === createModal) {
                    closeCreatePartModal();
                }
                if (event.target === updateModal) {
                    closeUpdatePartModal();
                }
            }

            // Handle create form submission
            function handleCreatePart(event) {
                event.preventDefault();
                
                const formData = {
                    partNumber: document.getElementById('partNumber').value,
                    partName: document.getElementById('partName').value
                };
                
                // Disable submit button
                const submitBtn = event.target.querySelector('button[type="submit"]');
                submitBtn.disabled = true;
                submitBtn.textContent = 'Creating...';
                
                // Send AJAX request
                fetch('api/create_part.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(formData)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Part created successfully!');
                        closeCreatePartModal();
                        loadParts();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error creating part. Please try again.');
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Create Part';
                });
            }

            // Handle update form submission
            function handleUpdatePart(event) {
                event.preventDefault();
                
                const formData = {
                    id: document.getElementById('updatePartId').value,
                    partNumber: document.getElementById('updatePartNumber').value,
                    partName: document.getElementById('updatePartName').value
                };
                
                // Disable submit button
                const submitBtn = event.target.querySelector('button[type="submit"]');
                submitBtn.disabled = true;
                submitBtn.textContent = 'Updating...';
                
                // Send AJAX request
                fetch('api/update_part.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(formData)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Part updated successfully!');
                        closeUpdatePartModal();
                        loadParts();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error updating part. Please try again.');
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Update Part';
                });
            }

            // Toggle part status
            function togglePartStatus(partId, currentStatus) {
                const newStatus = currentStatus ? 0 : 1;
                const statusText = newStatus ? 'active' : 'inactive';
                
                if (!confirm(`Are you sure you want to change this part status to ${statusText}?`)) {
                    return;
                }
                
                fetch('api/toggle_part_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ id: partId, status: newStatus })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Status updated successfully!');
                        loadParts();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error updating status. Please try again.');
                });
            }

            // Delete part
            function deletePart(partId) {
                if (!confirm('Are you sure you want to delete this production part?')) {
                    return;
                }
                
                fetch('api/delete_part.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ id: partId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Part deleted successfully!');
                        loadParts();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error deleting part. Please try again.');
                });
            }
        </script>

<?php
// Include footer
require_once 'includes/footer.php';
?>
