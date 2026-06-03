<?php
require_once '../../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $stmt = $conn->prepare("
        SELECT u.username, u.created_at, SUM(r.commission) as total_commission
        FROM users u
        LEFT JOIN referrals r ON u.id = r.referred_user_id AND r.user_id = ?
        WHERE u.referred_by = ?
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ");
    $stmt->execute([$user_id, $user_id]);
    $referrals = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'referrals' => $referrals
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
