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
    
    // Validate input
    if (empty($id)) {
        throw new Exception('Stage ID is required');
    }
    
    $conn = getConnection();
    
    // Toggle is_active status
    $sql = "UPDATE production_stages 
            SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END, 
                updated_at = GETDATE() 
            WHERE id = ?";
    
    $stmt = sqlsrv_query($conn, $sql, [$id]);
    
    if ($stmt === false) {
        throw new Exception(print_r(sqlsrv_errors(), true));
    }
    
    sqlsrv_free_stmt($stmt);
    sqlsrv_close($conn);
    
    echo json_encode(['success' => true, 'message' => 'Stage status updated successfully']);
    
} catch (Exception $e) {
    if (isset($conn)) {
        sqlsrv_close($conn);
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
