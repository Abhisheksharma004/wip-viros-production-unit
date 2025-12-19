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
$partNumber = trim($data['partNumber'] ?? '');
$partName = trim($data['partName'] ?? '');

if ($id <= 0 || empty($partNumber) || empty($partName)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

try {
    // Check if part number already exists for different part
    $checkQuery = "SELECT id FROM production_parts WHERE part_number = ? AND id != ?";
    $checkStmt = sqlsrv_prepare($conn, $checkQuery, array(&$partNumber, &$id));
    
    if (sqlsrv_execute($checkStmt)) {
        if (sqlsrv_fetch($checkStmt)) {
            echo json_encode(['success' => false, 'message' => 'Part number already exists']);
            sqlsrv_free_stmt($checkStmt);
            exit();
        }
        sqlsrv_free_stmt($checkStmt);
    }
    
    // Update part
    $updateQuery = "UPDATE production_parts 
                    SET part_number = ?, part_name = ?, updated_at = GETDATE() 
                    WHERE id = ?";
    
    $updateStmt = sqlsrv_prepare($conn, $updateQuery, array(&$partNumber, &$partName, &$id));
    
    if (sqlsrv_execute($updateStmt)) {
        echo json_encode([
            'success' => true, 
            'message' => 'Production part updated successfully'
        ]);
    } else {
        $errors = sqlsrv_errors();
        echo json_encode([
            'success' => false, 
            'message' => 'Failed to update part: ' . $errors[0]['message']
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
