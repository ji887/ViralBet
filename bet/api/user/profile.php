<?php
require_once '../../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $stmt = $conn->prepare("SELECT id, username, email, balance, referral_code, status, created_at FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit;
    }
    
    // Get total profit/loss and active bets
    $stmt = $conn->prepare("SELECT SUM(CASE WHEN status = 'won' THEN potential_profit - amount WHEN status = 'lost' THEN -amount ELSE 0 END) as total_profit, COUNT(CASE WHEN status = 'pending' THEN 1 END) as active_bets FROM bets WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();
    
    // Get total referral earnings
    $stmt = $conn->prepare("SELECT COALESCE(SUM(commission), 0) as referral_earnings FROM referrals WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $referral = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'user' => $user,
        'stats' => [
            'total_profit' => $stats['total_profit'] ?? 0,
            'active_bets' => $stats['active_bets'] ?? 0,
            'referral_earnings' => $referral['referral_earnings']
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
