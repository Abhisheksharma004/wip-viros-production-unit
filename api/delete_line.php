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

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid line ID']);
    exit();
}

try {
    // Soft delete by setting is_active to 0
    $deleteQuery = "UPDATE production_lines SET is_active = 0, updated_at = GETDATE() WHERE id = ?";
    
    $deleteStmt = sqlsrv_prepare($conn, $deleteQuery, array(&$id));
    
    if (sqlsrv_execute($deleteStmt)) {
        echo json_encode([
            'success' => true, 
            'message' => 'Production line deleted successfully'
        ]);
    } else {
        $errors = sqlsrv_errors();
        echo json_encode([
            'success' => false, 
            'message' => 'Failed to delete line: ' . $errors[0]['message']
        ]);
    }
    
    sqlsrv_free_stmt($deleteStmt);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

sqlsrv_close($conn);
?>
