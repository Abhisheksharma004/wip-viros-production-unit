<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

// Check if user is logged in as line user
if (!isset($_SESSION['line_id']) || $_SESSION['user_type'] !== 'line') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

try {
    $conn = getConnection();
    $lineId = $_SESSION['line_id'];
    
    // Get material in records for this line
    $query = "SELECT m.id, m.job_id, m.part_number, p.part_name, m.raw_material, m.units, m.quantity, m.production_quantity, m.production_units, m.batch_number, 
                     m.received_date, m.remarks, m.created_at, m.jobcard_status, m.closed_at
              FROM material_in m
              LEFT JOIN production_parts p ON m.part_number = p.part_number
              WHERE m.line_id = ? AND m.is_active = 1
              ORDER BY m.received_date DESC";
    
    $params = array($lineId);
    $stmt = sqlsrv_query($conn, $query, $params);
    
    if ($stmt === false) {
        throw new Exception('Failed to fetch material in records: ' . print_r(sqlsrv_errors(), true));
    }
    
    $materials = array();
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        // Convert DateTime objects to strings
        if ($row['received_date'] instanceof DateTime) {
            $row['received_date'] = $row['received_date']->format('Y-m-d H:i:s');
        }
        if ($row['created_at'] instanceof DateTime) {
            $row['created_at'] = $row['created_at']->format('Y-m-d H:i:s');
        }
        $materials[] = $row;
    }
    
    sqlsrv_free_stmt($stmt);
    closeConnection($conn);
    
    echo json_encode([
        'success' => true,
        'data' => $materials
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
