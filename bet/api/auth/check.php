<?php
require_once '../../config/database.php';

header('Content-Type: application/json');

if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT id, username, email, balance, referral_code, is_admin FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if ($user) {
        echo json_encode([
            'success' => true,
            'user' => $user
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
}
?>
