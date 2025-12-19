<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

// Check if user is logged in as line user
if (!isset($_SESSION['line_id']) || $_SESSION['user_type'] !== 'line') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

$id = isset($data['id']) ? intval($data['id']) : 0;
$lineId = $_SESSION['line_id'];
$receivedDate = trim($data['receivedDate'] ?? '');
$partNumber = trim($data['partNumber'] ?? '');
$rawMaterial = trim($data['rawMaterial'] ?? '');
$units = trim($data['units'] ?? '');
$quantity = intval($data['quantity'] ?? 0);
$productionQuantity = !empty($data['productionQuantity']) ? intval($data['productionQuantity']) : null;
$productionUnits = trim($data['productionUnits'] ?? '');
$batchNumber = trim($data['batchNumber'] ?? '');
$remarks = trim($data['remarks'] ?? '');

// Validate input
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid material ID']);
    exit();
}

if (empty($partNumber)) {
    echo json_encode(['success' => false, 'message' => 'Part number is required']);
    exit();
}

if (empty($rawMaterial)) {
    echo json_encode(['success' => false, 'message' => 'Raw material is required']);
    exit();
}

if (empty($units)) {
    echo json_encode(['success' => false, 'message' => 'Units is required']);
    exit();
}

if ($quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Quantity must be greater than 0']);
    exit();
}

if (empty($batchNumber)) {
    echo json_encode(['success' => false, 'message' => 'Batch/Lot number is required']);
    exit();
}

try {
    $conn = getConnection();
    
    // Verify that the material belongs to this line
    $checkQuery = "SELECT id FROM material_in WHERE id = ? AND line_id = ? AND is_active = 1";
    $checkStmt = sqlsrv_query($conn, $checkQuery, array($id, $lineId));
    
    if ($checkStmt === false || !sqlsrv_fetch($checkStmt)) {
        echo json_encode(['success' => false, 'message' => 'Material not found or access denied']);
        exit();
    }
    sqlsrv_free_stmt($checkStmt);
    
    // Convert datetime-local format to SQL Server format
    $formattedDate = null;
    if (!empty($receivedDate)) {
        $formattedDate = str_replace('T', ' ', $receivedDate) . ':00';
    }
    
    // Update material in record
    $updateQuery = "UPDATE material_in 
                    SET part_number = ?, 
                        raw_material = ?, 
                        units = ?, 
                        quantity = ?, 
                        production_quantity = ?, 
                        production_units = ?, 
                        batch_number = ?, 
                        remarks = ?, 
                        received_date = " . ($formattedDate ? "?" : "received_date") . ", 
                        updated_at = GETDATE()
                    WHERE id = ? AND line_id = ?";
    
    $params = $formattedDate 
        ? array($partNumber, $rawMaterial, $units, $quantity, $productionQuantity, $productionUnits, $batchNumber, $remarks, $formattedDate, $id, $lineId)
        : array($partNumber, $rawMaterial, $units, $quantity, $productionQuantity, $productionUnits, $batchNumber, $remarks, $id, $lineId);
    
    $stmt = sqlsrv_query($conn, $updateQuery, $params);
    
    if ($stmt === false) {
        throw new Exception('Failed to update material record: ' . print_r(sqlsrv_errors(), true));
    }
    
    sqlsrv_free_stmt($stmt);
    closeConnection($conn);
    
    echo json_encode([
        'success' => true,
        'message' => 'Material updated successfully'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
