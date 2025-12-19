<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

require_once '../config/database.php';

try {
    $query = "SELECT id, line_number, line_name, line_user_id, line_password, created_at, is_active 
              FROM production_lines 
              ORDER BY created_at DESC";
    
    $stmt = sqlsrv_query($conn, $query);
    
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        echo json_encode([
            'success' => false, 
            'message' => 'Query failed: ' . $errors[0]['message']
        ]);
        exit();
    }
    
    $lines = array();
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        // Format created_at date
        if ($row['created_at'] instanceof DateTime) {
            $row['created_at'] = $row['created_at']->format('Y-m-d H:i:s');
        }
        $lines[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $lines
    ]);
    
    sqlsrv_free_stmt($stmt);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

sqlsrv_close($conn);
?>
