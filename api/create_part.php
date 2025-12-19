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
$partNumber = trim($data['partNumber'] ?? '');
$partName = trim($data['partName'] ?? '');

if (empty($partNumber) || empty($partName)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

try {
    // Check if part number already exists
    $checkQuery = "SELECT id FROM production_parts WHERE part_number = ?";
    $checkStmt = sqlsrv_prepare($conn, $checkQuery, array(&$partNumber));
    
    if (sqlsrv_execute($checkStmt)) {
        if (sqlsrv_fetch($checkStmt)) {
            echo json_encode(['success' => false, 'message' => 'Part number already exists']);
            sqlsrv_free_stmt($checkStmt);
            exit();
        }
        sqlsrv_free_stmt($checkStmt);
    }
    
    // Insert new part
    $insertQuery = "INSERT INTO production_parts (part_number, part_name, created_at, updated_at) 
                    VALUES (?, ?, GETDATE(), GETDATE())";
    
    $insertStmt = sqlsrv_prepare($conn, $insertQuery, array(&$partNumber, &$partName));
    
    if (sqlsrv_execute($insertStmt)) {
        echo json_encode([
            'success' => true, 
            'message' => 'Production part created successfully'
        ]);
    } else {
        $errors = sqlsrv_errors();
        echo json_encode([
            'success' => false, 
            'message' => 'Failed to create part: ' . $errors[0]['message']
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
