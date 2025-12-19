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
$current_page = 'line-management';
$page_title = 'Line Management - Viros Admin Panel';
$page_heading = 'Line Management';
$page_description = 'Manage and monitor your production lines.';

// Include header (which includes sidebar and top header)
require_once 'includes/header.php';
?>

<!-- Include Line Management CSS -->
<link rel="stylesheet" href="css/line-management.css">

        <!-- Line Management Content -->
        <section class="line-management-content">
            <div class="content-header">
                <h2>Production Lines</h2>
                <button class="btn-create-line" onclick="openCreateLineModal()">
                    <i class="fas fa-plus"></i> Create Line
                </button>
            </div>
            
            <div class="lines-container">
                <!-- Lines will be displayed here -->
                <div id="linesTableContainer">
                    <p class="empty-state">Loading lines...</p>
                </div>
            </div>
        </section>

        <!-- Create Line Modal -->
        <div id="createLineModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Create New Line</h3>
                    <span class="close-modal" onclick="closeCreateLineModal()">&times;</span>
                </div>
                <form id="createLineForm" onsubmit="handleCreateLine(event)">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="lineNumber">Line Number:</label>
                            <input type="text" id="lineNumber" name="lineNumber" required placeholder="Enter line number">
                        </div>
                        
                        <div class="form-group">
                            <label for="lineName">Line Name:</label>
                            <input type="text" id="lineName" name="lineName" required placeholder="Enter line name">
                        </div>
                        
                        <div class="form-group">
                            <label for="lineUserId">Line User Id:</label>
                            <input type="text" id="lineUserId" name="lineUserId" required placeholder="Enter user ID">
                        </div>
                        
                        <div class="form-group">
                            <label for="linePassword">Line Password:</label>
                            <input type="password" id="linePassword" name="linePassword" required placeholder="Enter password">
                        </div>
                        
                        <div class="form-group form-group-full">
                            <label for="lineConfirmPassword">Line Confirm Password:</label>
                            <input type="password" id="lineConfirmPassword" name="lineConfirmPassword" required placeholder="Confirm password">
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" onclick="closeCreateLineModal()">Cancel</button>
                        <button type="submit" class="btn-submit">Create Line</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Update Line Modal -->
        <div id="updateLineModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Update Line</h3>
                    <span class="close-modal" onclick="closeUpdateLineModal()">&times;</span>
                </div>
                <form id="updateLineForm" onsubmit="handleUpdateLine(event)">
                    <input type="hidden" id="updateLineId" name="updateLineId">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="updateLineNumber">Line Number:</label>
                            <input type="text" id="updateLineNumber" name="updateLineNumber" required placeholder="Enter line number">
                        </div>
                        
                        <div class="form-group">
                            <label for="updateLineName">Line Name:</label>
                            <input type="text" id="updateLineName" name="updateLineName" required placeholder="Enter line name">
                        </div>
                        
                        <div class="form-group">
                            <label for="updateLineUserId">Line User Id:</label>
                            <input type="text" id="updateLineUserId" name="updateLineUserId" required placeholder="Enter user ID">
                        </div>
                        
                        <div class="form-group">
                            <label for="updateLinePassword">Line Password:</label>
                            <input type="password" id="updateLinePassword" name="updateLinePassword" required placeholder="Enter password">
                        </div>
                        
                        <div class="form-group form-group-full">
                            <label for="updateLineConfirmPassword">Line Confirm Password:</label>
                            <input type="password" id="updateLineConfirmPassword" name="updateLineConfirmPassword" required placeholder="Confirm password">
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" onclick="closeUpdateLineModal()">Cancel</button>
                        <button type="submit" class="btn-submit">Update Line</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            // Load lines on page load
            document.addEventListener('DOMContentLoaded', function() {
                loadLines();
            });

            // Load all lines
            function loadLines() {
                fetch('api/get_lines.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            displayLines(data.data);
                        } else {
                            document.getElementById('linesTableContainer').innerHTML = 
                                '<p class="empty-state">Error loading lines: ' + data.message + '</p>';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        document.getElementById('linesTableContainer').innerHTML = 
                            '<p class="empty-state">Error loading lines. Please try again.</p>';
                    });
            }

            // Display lines in table
            function displayLines(lines) {
                const container = document.getElementById('linesTableContainer');
                
                if (lines.length === 0) {
                    container.innerHTML = '<p class="empty-state">No production lines yet. Click "Create Line" to add one.</p>';
                    return;
                }
                
                let tableHTML = `
                    <div class="table-responsive">
                        <table class="lines-table">
                            <thead>
                                <tr>
                                    <th>Line Number</th>
                                    <th>Line Name</th>
                                    <th>User ID</th>
                                    <th>Password</th>
                                    <th>Created Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                `;
                
                lines.forEach(line => {
                    const createdDate = new Date(line.created_at).toLocaleDateString('en-US', {
                        year: 'numeric',
                        month: 'short',
                        day: 'numeric'
                    });
                    
                    const lineData = encodeURIComponent(JSON.stringify(line));
                    
                    tableHTML += `
                        <tr>
                            <td><strong>${line.line_number}</strong></td>
                            <td>${line.line_name}</td>
                            <td>${line.line_user_id}</td>
                            <td><code>${line.line_password}</code></td>
                            <td>${createdDate}</td>
                            <td><span class="status-badge ${line.is_active ? 'status-active' : 'status-inactive'}">${line.is_active ? 'Active' : 'Inactive'}</span></td>
                            <td class="action-buttons">
                                <button class="btn-action btn-status ${line.is_active ? 'btn-active' : 'btn-inactive'}" onclick="toggleLineStatus(${line.id}, ${line.is_active})">
                                    ${line.is_active ? 'Active' : 'Inactive'}
                                </button>
                                <button class="btn-action btn-edit" onclick="openUpdateModal(${line.id}, '${line.line_number}', '${line.line_name}', '${line.line_user_id}', '${line.line_password}')">
                                    Edit
                                </button>
                                <button class="btn-action btn-delete" onclick="deleteLine(${line.id})">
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

            // Open modal
            function openCreateLineModal() {
                document.getElementById('createLineModal').style.display = 'flex';
            }

            // Close modal
            function closeCreateLineModal() {
                document.getElementById('createLineModal').style.display = 'none';
                document.getElementById('createLineForm').reset();
            }

            // Close modal when clicking outside
            window.onclick = function(event) {
                const createModal = document.getElementById('createLineModal');
                const updateModal = document.getElementById('updateLineModal');
                
                if (event.target === createModal) {
                    closeCreateLineModal();
                }
                if (event.target === updateModal) {
                    closeUpdateLineModal();
                }
            }

            // Handle form submission
            function handleCreateLine(event) {
                event.preventDefault();
                
                const password = document.getElementById('linePassword').value;
                const confirmPassword = document.getElementById('lineConfirmPassword').value;
                
                if (password !== confirmPassword) {
                    alert('Passwords do not match!');
                    return;
                }
                
                const formData = {
                    lineNumber: document.getElementById('lineNumber').value,
                    lineName: document.getElementById('lineName').value,
                    lineUserId: document.getElementById('lineUserId').value,
                    linePassword: password
                };
                
                // Disable submit button
                const submitBtn = event.target.querySelector('button[type="submit"]');
                submitBtn.disabled = true;
                submitBtn.textContent = 'Creating...';
                
                // Send AJAX request
                fetch('api/create_line.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(formData)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Line created successfully!');
                        closeCreateLineModal();
                        loadLines(); // Reload the lines table
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error creating line. Please try again.');
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Create Line';
                });
            }

            // Open update modal with line data
            function openUpdateModal(id, lineNumber, lineName, lineUserId, linePassword) {
                document.getElementById('updateLineId').value = id;
                document.getElementById('updateLineNumber').value = lineNumber;
                document.getElementById('updateLineName').value = lineName;
                document.getElementById('updateLineUserId').value = lineUserId;
                document.getElementById('updateLinePassword').value = linePassword;
                document.getElementById('updateLineConfirmPassword').value = linePassword;
                document.getElementById('updateLineModal').style.display = 'flex';
            }

            // Close update modal
            function closeUpdateLineModal() {
                document.getElementById('updateLineModal').style.display = 'none';
                document.getElementById('updateLineForm').reset();
            }

            // Handle update form submission
            function handleUpdateLine(event) {
                event.preventDefault();
                
                const password = document.getElementById('updateLinePassword').value;
                const confirmPassword = document.getElementById('updateLineConfirmPassword').value;
                
                if (password !== confirmPassword) {
                    alert('Passwords do not match!');
                    return;
                }
                
                const formData = {
                    id: document.getElementById('updateLineId').value,
                    lineNumber: document.getElementById('updateLineNumber').value,
                    lineName: document.getElementById('updateLineName').value,
                    lineUserId: document.getElementById('updateLineUserId').value,
                    linePassword: password
                };
                
                // Disable submit button
                const submitBtn = event.target.querySelector('button[type="submit"]');
                submitBtn.disabled = true;
                submitBtn.textContent = 'Updating...';
                
                // Send AJAX request
                fetch('api/update_line.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(formData)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Line updated successfully!');
                        closeUpdateLineModal();
                        loadLines(); // Reload the lines table
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error updating line. Please try again.');
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Update Line';
                });
            }

            // Toggle line status
            function toggleLineStatus(lineId, currentStatus) {
                const newStatus = currentStatus ? 0 : 1;
                const statusText = newStatus ? 'active' : 'inactive';
                
                if (!confirm(`Are you sure you want to change this line status to ${statusText}?`)) {
                    return;
                }
                
                fetch('api/toggle_line_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ id: lineId, status: newStatus })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Status updated successfully!');
                        loadLines(); // Reload the lines table
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error updating status. Please try again.');
                });
            }

            // Delete line
            function deleteLine(lineId) {
                if (!confirm('Are you sure you want to delete this production line?')) {
                    return;
                }
                
                fetch('api/delete_line.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ id: lineId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Line deleted successfully!');
                        loadLines(); // Reload the lines table
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error deleting line. Please try again.');
                });
            }
        </script>

<?php
// Include footer
require_once 'includes/footer.php';
?>
