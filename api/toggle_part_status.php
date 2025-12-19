<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

require_once '../config/database.php';

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);

// Validate input
$id = intval($data['id'] ?? 0);
$status = intval($data['status'] ?? 1);

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid part ID']);
    exit();
}

// Validate status (should be 0 or 1)
if ($status !== 0 && $status !== 1) {
    echo json_encode(['success' => false, 'message' => 'Invalid status value']);
    exit();
}

try {
    // Update part status
    $updateQuery = "UPDATE production_parts SET is_active = ?, updated_at = GETDATE() WHERE id = ?";
    
    $updateStmt = sqlsrv_prepare($conn, $updateQuery, array(&$status, &$id));
    
    if (sqlsrv_execute($updateStmt)) {
        echo json_encode([
            'success' => true, 
            'message' => 'Part status updated successfully',
            'new_status' => $status
        ]);
    } else {
        $errors = sqlsrv_errors();
        echo json_encode([
            'success' => false, 
            'message' => 'Failed to update status: ' . $errors[0]['message']
        ]);
    }
    
    sqlsrv_free_stmt($updateStmt);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

sqlsrv_close($conn);
?>
