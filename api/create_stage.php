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
    
    $partNumber = $input['partNumber'] ?? '';
    $stages = $input['stages'] ?? [];
    
    // Validate input
    if (empty($partNumber)) {
        throw new Exception('Part number is required');
    }
    
    if (empty($stages) || !is_array($stages)) {
        throw new Exception('At least one stage is required');
    }
    
    $conn = getConnection();
    
    // Begin transaction
    sqlsrv_begin_transaction($conn);
    
    $createdStages = [];
    
    foreach ($stages as $stage) {
        $stageNumber = $stage['stageNumber'] ?? 0;
        $stageName = trim($stage['stageName'] ?? '');
        
        if (empty($stageName)) {
            throw new Exception('Stage name cannot be empty');
        }
        
        // Check if stage already exists for this part
        $checkSql = "SELECT COUNT(*) as count FROM production_stages 
                     WHERE part_number = ? AND stage_number = ?";
        $checkStmt = sqlsrv_query($conn, $checkSql, [$partNumber, $stageNumber]);
        
        if ($checkStmt === false) {
            throw new Exception(print_r(sqlsrv_errors(), true));
        }
        
        $checkRow = sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC);
        
        if ($checkRow['count'] > 0) {
            throw new Exception("Stage {$stageNumber} already exists for this part");
        }
        
        // Insert stage
        $sql = "INSERT INTO production_stages (part_number, stage_number, stage_name, created_at, updated_at) 
                VALUES (?, ?, ?, GETDATE(), GETDATE())";
        
        $stmt = sqlsrv_query($conn, $sql, [$partNumber, $stageNumber, $stageName]);
        
        if ($stmt === false) {
            throw new Exception(print_r(sqlsrv_errors(), true));
        }
        
        $createdStages[] = [
            'stageNumber' => $stageNumber,
            'stageName' => $stageName
        ];
        
        sqlsrv_free_stmt($checkStmt);
        sqlsrv_free_stmt($stmt);
    }
    
    // Commit transaction
    sqlsrv_commit($conn);
    sqlsrv_close($conn);
    
    echo json_encode([
        'success' => true,
        'message' => count($createdStages) . ' stage(s) created successfully',
        'stages' => $createdStages
    ]);
    
} catch (Exception $e) {
    if (isset($conn)) {
        sqlsrv_rollback($conn);
        sqlsrv_close($conn);
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
