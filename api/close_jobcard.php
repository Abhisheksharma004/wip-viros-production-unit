<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

// Check if user is logged in as line user
if (!isset($_SESSION['line_id']) || $_SESSION['user_type'] !== 'line') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

$id = isset($data['id']) ? intval($data['id']) : 0;
$lineId = $_SESSION['line_id'];

// Validate input
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid material ID']);
    exit();
}

try {
    $conn = getConnection();
    
    // Verify that the material belongs to this line and is not already closed
    $checkQuery = "SELECT id, jobcard_status FROM material_in WHERE id = ? AND line_id = ? AND is_active = 1";
    $checkStmt = sqlsrv_query($conn, $checkQuery, array($id, $lineId));
    
    if ($checkStmt === false) {
        throw new Exception('Failed to verify material: ' . print_r(sqlsrv_errors(), true));
    }
    
    $material = sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC);
    
    if (!$material) {
        echo json_encode(['success' => false, 'message' => 'Material not found or access denied']);
        exit();
    }
    
    if ($material['jobcard_status'] === 'closed') {
        echo json_encode(['success' => false, 'message' => 'Jobcard is already closed']);
        exit();
    }
    
    sqlsrv_free_stmt($checkStmt);
    
    // Close the jobcard
    $closeQuery = "UPDATE material_in 
                   SET jobcard_status = 'closed', 
                       closed_at = GETDATE(), 
                       closed_by = ?,
                       updated_at = GETDATE() 
                   WHERE id = ? AND line_id = ?";
    
    $stmt = sqlsrv_query($conn, $closeQuery, array($lineId, $id, $lineId));
    
    if ($stmt === false) {
        throw new Exception('Failed to close jobcard: ' . print_r(sqlsrv_errors(), true));
    }
    
    sqlsrv_free_stmt($stmt);
    closeConnection($conn);
    
    echo json_encode([
        'success' => true,
        'message' => 'Jobcard closed successfully'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
