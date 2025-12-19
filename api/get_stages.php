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
    $conn = getConnection();
    
    $sql = "SELECT s.id, s.part_number, s.stage_number, s.stage_name, s.is_active, 
                   s.created_at, s.updated_at, p.part_name
            FROM production_stages s
            LEFT JOIN production_parts p ON s.part_number = p.part_number
            ORDER BY s.part_number, s.stage_number";
    
    $stmt = sqlsrv_query($conn, $sql);
    
    if ($stmt === false) {
        throw new Exception(print_r(sqlsrv_errors(), true));
    }
    
    $stages = [];
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        // Format DateTime objects
        if ($row['created_at'] instanceof DateTime) {
            $row['created_at'] = $row['created_at']->format('Y-m-d H:i:s');
        }
        if ($row['updated_at'] instanceof DateTime) {
            $row['updated_at'] = $row['updated_at']->format('Y-m-d H:i:s');
        }
        
        $stages[] = $row;
    }
    
    sqlsrv_free_stmt($stmt);
    sqlsrv_close($conn);
    
    echo json_encode(['success' => true, 'stages' => $stages]);
    
} catch (Exception $e) {
    if (isset($conn)) {
        sqlsrv_close($conn);
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
