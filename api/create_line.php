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
$lineNumber = trim($data['lineNumber'] ?? '');
$lineName = trim($data['lineName'] ?? '');
$lineUserId = trim($data['lineUserId'] ?? '');
$linePassword = $data['linePassword'] ?? '';

if (empty($lineNumber) || empty($lineName) || empty($lineUserId) || empty($linePassword)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

try {
    // Check if line number already exists
    $checkQuery = "SELECT id FROM production_lines WHERE line_number = ? OR line_user_id = ?";
    $checkStmt = sqlsrv_prepare($conn, $checkQuery, array(&$lineNumber, &$lineUserId));
    
    if (sqlsrv_execute($checkStmt)) {
        if (sqlsrv_fetch($checkStmt)) {
            echo json_encode(['success' => false, 'message' => 'Line number or user ID already exists']);
            sqlsrv_free_stmt($checkStmt);
            exit();
        }
        sqlsrv_free_stmt($checkStmt);
    }
    
    // Insert new line (password stored as plain text as requested)
    $insertQuery = "INSERT INTO production_lines (line_number, line_name, line_user_id, line_password, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, GETDATE(), GETDATE())";
    
    $insertStmt = sqlsrv_prepare($conn, $insertQuery, array(&$lineNumber, &$lineName, &$lineUserId, &$linePassword));
    
    if (sqlsrv_execute($insertStmt)) {
        echo json_encode([
            'success' => true, 
            'message' => 'Production line created successfully'
        ]);
    } else {
        $errors = sqlsrv_errors();
        echo json_encode([
            'success' => false, 
            'message' => 'Failed to create line: ' . $errors[0]['message']
        ]);
    }
    
    sqlsrv_free_stmt($insertStmt);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

sqlsrv_close($conn);
?>
