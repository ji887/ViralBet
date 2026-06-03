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
$topic_id = (int)$_POST['topic_id'];
$choice = $_POST['choice'];
$amount = (float)$_POST['amount'];

if (!in_array($choice, ['YES', 'NO']) || $amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid bet data']);
    exit;
}

try {
    $conn->beginTransaction();
    
    // Check user balance
    $stmt = $conn->prepare("SELECT balance, referred_by FROM users WHERE id = ? FOR UPDATE");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if ($user['balance'] < $amount) {
        throw new Exception("Insufficient balance.");
    }
    
    // Check topic status
    $stmt = $conn->prepare("SELECT status, close_time, yes_pool, no_pool FROM topics WHERE id = ? FOR UPDATE");
    $stmt->execute([$topic_id]);
    $topic = $stmt->fetch();
    
    if (!$topic || $topic['status'] !== 'open') {
        throw new Exception("Betting is closed for this topic.");
    }
    
    // Calculate potential profit dynamically based on current pool
    // In a real pari-mutuel system, odds change for everyone until close. 
    // Here we'll do fixed potential profit at time of bet, or just an estimate.
    // Let's use a simple multiplier for this demo (e.g. 1.9x for simplicity, or calculated pool ratio)
    $total_pool = $topic['yes_pool'] + $topic['no_pool'] + $amount;
    $choice_pool = ($choice == 'YES' ? $topic['yes_pool'] : $topic['no_pool']) + $amount;
    
    // If pool is very small, give a default multiplier of 1.9
    $multiplier = 1.9; 
    if ($choice_pool > 0 && $total_pool > 0) {
        $multiplier = $total_pool / $choice_pool;
        // Take a 5% platform fee from multiplier
        $multiplier = $multiplier * 0.95;
    }
    
    // Cap multiplier and floor it
    if ($multiplier < 1.05) $multiplier = 1.05;
    
    $potential_profit = $amount * $multiplier;
    
    // Deduct balance
    $stmt = $conn->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
    $stmt->execute([$amount, $user_id]);
    
    // Add bet
    $stmt = $conn->prepare("INSERT INTO bets (user_id, topic_id, choice, amount, potential_profit) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $topic_id, $choice, $amount, $potential_profit]);
    
    // Update pool
    if ($choice == 'YES') {
        $conn->prepare("UPDATE topics SET yes_pool = yes_pool + ? WHERE id = ?")->execute([$amount, $topic_id]);
    } else {
        $conn->prepare("UPDATE topics SET no_pool = no_pool + ? WHERE id = ?")->execute([$amount, $topic_id]);
    }
    
    // Referral commission (if setting says type=bet)
    // We will keep it simple: 1% of bet amount as commission
    if ($user['referred_by']) {
        $commission = $amount * 0.01;
        $conn->prepare("INSERT INTO referrals (user_id, referred_user_id, commission, type) VALUES (?, ?, ?, 'bet')")
             ->execute([$user['referred_by'], $user_id, $commission]);
        $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?")
             ->execute([$commission, $user['referred_by']]);
    }
    
    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Bet placed successfully!', 'potential_profit' => $potential_profit]);
} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
