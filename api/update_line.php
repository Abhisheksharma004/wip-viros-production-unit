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
$lineNumber = trim($data['lineNumber'] ?? '');
$lineName = trim($data['lineName'] ?? '');
$lineUserId = trim($data['lineUserId'] ?? '');
$linePassword = $data['linePassword'] ?? '';

if ($id <= 0 || empty($lineNumber) || empty($lineName) || empty($lineUserId) || empty($linePassword)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

try {
    // Check if line number or user ID already exists for different line
    $checkQuery = "SELECT id FROM production_lines WHERE (line_number = ? OR line_user_id = ?) AND id != ?";
    $checkStmt = sqlsrv_prepare($conn, $checkQuery, array(&$lineNumber, &$lineUserId, &$id));
    
    if (sqlsrv_execute($checkStmt)) {
        if (sqlsrv_fetch($checkStmt)) {
            echo json_encode(['success' => false, 'message' => 'Line number or user ID already exists']);
            sqlsrv_free_stmt($checkStmt);
            exit();
        }
        sqlsrv_free_stmt($checkStmt);
    }
    
    // Update line
    $updateQuery = "UPDATE production_lines 
                    SET line_number = ?, line_name = ?, line_user_id = ?, line_password = ?, updated_at = GETDATE() 
                    WHERE id = ?";
    
    $updateStmt = sqlsrv_prepare($conn, $updateQuery, array(&$lineNumber, &$lineName, &$lineUserId, &$linePassword, &$id));
    
    if (sqlsrv_execute($updateStmt)) {
        echo json_encode([
            'success' => true, 
            'message' => 'Production line updated successfully'
        ]);
    } else {
        $errors = sqlsrv_errors();
        echo json_encode([
            'success' => false, 
            'message' => 'Failed to update line: ' . $errors[0]['message']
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
