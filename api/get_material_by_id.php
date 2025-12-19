<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

// Check if user is logged in as line user
if (!isset($_SESSION['line_id']) || $_SESSION['user_type'] !== 'line') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Get material ID from query parameter
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid material ID']);
    exit();
}

try {
    $conn = getConnection();
    $lineId = $_SESSION['line_id'];
    
    // Get material in record by ID (ensure it belongs to this line)
    $query = "SELECT m.id, m.job_id, m.part_number, p.part_name, m.raw_material, m.units, m.quantity, 
                     m.production_quantity, m.production_units, m.batch_number, m.received_date, m.remarks
              FROM material_in m
              LEFT JOIN production_parts p ON m.part_number = p.part_number
              WHERE m.id = ? AND m.line_id = ? AND m.is_active = 1";
    
    $params = array($id, $lineId);
    $stmt = sqlsrv_query($conn, $query, $params);
    
    if ($stmt === false) {
        throw new Exception('Failed to fetch material record: ' . print_r(sqlsrv_errors(), true));
    }
    
    $material = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    
    if (!$material) {
        echo json_encode(['success' => false, 'message' => 'Material not found']);
        exit();
    }
    
    // Convert DateTime objects to strings
    if ($material['received_date'] instanceof DateTime) {
        $material['received_date'] = $material['received_date']->format('Y-m-d H:i:s');
    }
    
    sqlsrv_free_stmt($stmt);
    closeConnection($conn);
    
    echo json_encode([
        'success' => true,
        'data' => $material
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
