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
    
    // Convert datetime-local format to SQL Server format
    // Input format: "2025-12-19T13:42" -> Output: "2025-12-19 13:42:00"
    $formattedDate = null;
    if (!empty($receivedDate)) {
        // Replace T with space and add seconds
        $formattedDate = str_replace('T', ' ', $receivedDate) . ':00';
    }
    
    // Generate Job ID in format: DDMMYYYYHHMMSScount
    // Get count of today's records for this line
    $countQuery = "SELECT COUNT(*) as count FROM material_in WHERE line_id = ? AND CAST(created_at AS DATE) = CAST(GETDATE() AS DATE)";
    $countStmt = sqlsrv_query($conn, $countQuery, array($lineId));
    $countRow = sqlsrv_fetch_array($countStmt, SQLSRV_FETCH_ASSOC);
    $count = $countRow['count'] + 1;
    sqlsrv_free_stmt($countStmt);
    
    // Format: DDMMYYYYHHMM + count (padded to 3 digits)
    // Example: 19122025145601 (19th Dec 2025, 14:56, count 001)
    $now = new DateTime();
    $jobId = $now->format('dmYHi') . str_pad($count, 3, '0', STR_PAD_LEFT);
    
    
    // Insert material in record
    $insertQuery = "INSERT INTO material_in (job_id, line_id, part_number, raw_material, units, quantity, production_quantity, production_units, batch_number, remarks, received_date, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, " . ($formattedDate ? "?" : "GETDATE()") . ", GETDATE(), GETDATE())";
    
    $params = $formattedDate 
        ? array($jobId, $lineId, $partNumber, $rawMaterial, $units, $quantity, $productionQuantity, $productionUnits, $batchNumber, $remarks, $formattedDate)
        : array($jobId, $lineId, $partNumber, $rawMaterial, $units, $quantity, $productionQuantity, $productionUnits, $batchNumber, $remarks);
    
    $stmt = sqlsrv_query($conn, $insertQuery, $params);
    
    if ($stmt === false) {
        throw new Exception('Failed to create material in record: ' . print_r(sqlsrv_errors(), true));
    }
    
    sqlsrv_free_stmt($stmt);
    closeConnection($conn);
    
    echo json_encode([
        'success' => true,
        'message' => 'Material received successfully',
        'job_id' => $jobId
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
