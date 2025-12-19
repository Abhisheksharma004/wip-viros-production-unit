<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once '../config/database.php';

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid input data');
    }
    
    $id = $input['id'] ?? 0;
    $partNumber = trim($input['partNumber'] ?? '');
    $stageNumber = $input['stageNumber'] ?? 0;
    $stageName = trim($input['stageName'] ?? '');
    
    // Validate input
    if (empty($id)) {
        throw new Exception('Stage ID is required');
    }
    
    if (empty($partNumber)) {
        throw new Exception('Part number is required');
    }
    
    if (empty($stageName)) {
        throw new Exception('Stage name is required');
    }
    
    $conn = getConnection();
    
    // Check if trying to change to a stage number that already exists for this part
    $checkSql = "SELECT COUNT(*) as count FROM production_stages 
                 WHERE part_number = ? AND stage_number = ? AND id != ?";
    $checkStmt = sqlsrv_query($conn, $checkSql, [$partNumber, $stageNumber, $id]);
    
    if ($checkStmt === false) {
        throw new Exception(print_r(sqlsrv_errors(), true));
    }
    
    $checkRow = sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC);
    
    if ($checkRow['count'] > 0) {
        throw new Exception('Stage number already exists for this part');
    }
    
    sqlsrv_free_stmt($checkStmt);
    
    // Update stage
    $sql = "UPDATE production_stages 
            SET part_number = ?, stage_number = ?, stage_name = ?, updated_at = GETDATE() 
            WHERE id = ?";
    
    $stmt = sqlsrv_query($conn, $sql, [$partNumber, $stageNumber, $stageName, $id]);
    
    if ($stmt === false) {
        throw new Exception(print_r(sqlsrv_errors(), true));
    }
    
    sqlsrv_free_stmt($stmt);
    sqlsrv_close($conn);
    
    echo json_encode(['success' => true, 'message' => 'Stage updated successfully']);
    
} catch (Exception $e) {
    if (isset($conn)) {
        sqlsrv_close($conn);
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
