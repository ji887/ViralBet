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
$wallet_address = trim($_POST['wallet_address']);

if ($amount <= 0 || empty($wallet_address)) {
    echo json_encode(['success' => false, 'message' => 'Invalid amount or wallet address']);
    exit;
}

try {
    $conn->beginTransaction();
    
    $stmt = $conn->prepare("SELECT balance FROM users WHERE id = ? FOR UPDATE");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if ($user['balance'] < $amount) {
        throw new Exception("Insufficient balance.");
    }
    
    // Deduct balance immediately
    $stmt = $conn->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
    $stmt->execute([$amount, $user_id]);
    
    // Create withdrawal request
    $stmt = $conn->prepare("INSERT INTO withdrawals (user_id, amount, wallet_address, status) VALUES (?, ?, ?, 'pending')");
    $stmt->execute([$user_id, $amount, $wallet_address]);
    
    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Withdrawal request submitted successfully.']);
} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
