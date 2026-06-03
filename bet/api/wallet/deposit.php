<?php
require_once '../../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method']);
    exit;
}

$user_id = $_SESSION['user_id'];
$amount = (float)$_POST['amount'];
$txid = trim($_POST['txid']);

if ($amount <= 0 || empty($txid)) {
    echo json_encode(['success' => false, 'message' => 'Invalid amount or TXID']);
    exit;
}

try {
    // Check if TXID exists
    $stmt = $conn->prepare("SELECT id FROM deposits WHERE txid = ?");
    $stmt->execute([$txid]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'This transaction hash has already been submitted.']);
        exit;
    }
    
    $stmt = $conn->prepare("INSERT INTO deposits (user_id, amount, txid, status) VALUES (?, ?, ?, 'pending')");
    $stmt->execute([$user_id, $amount, $txid]);
    
    echo json_encode(['success' => true, 'message' => 'Deposit request submitted. Waiting for admin approval.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
