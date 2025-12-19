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
    $query = "SELECT id, part_number, part_name, created_at, is_active 
              FROM production_parts 
              ORDER BY created_at DESC";
    
    $stmt = sqlsrv_query($conn, $query);
    
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        echo json_encode([
            'success' => false, 
            'message' => 'Query failed: ' . ($errors[0]['message'] ?? 'Unknown error'),
            'data' => []
        ]);
        exit();
    }
    
    $parts = array();
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        // Format created_at date
        if ($row['created_at'] instanceof DateTime) {
            $row['created_at'] = $row['created_at']->format('Y-m-d H:i:s');
        }
        $parts[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $parts
    ]);
    
    sqlsrv_free_stmt($stmt);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage(),
        'data' => []
    ]);
}

sqlsrv_close($conn);
?>
