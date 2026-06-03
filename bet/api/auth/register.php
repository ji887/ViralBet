<?php
require_once '../../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$referral_code = trim($_POST['referral_code'] ?? '');

if (empty($username) || empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

// Generate unique referral code for this user
$new_referral_code = strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));

$referred_by_id = null;
if (!empty($referral_code)) {
    $stmt = $conn->prepare("SELECT id FROM users WHERE referral_code = ?");
    $stmt->execute([$referral_code]);
    $ref_user = $stmt->fetch();
    if ($ref_user) {
        $referred_by_id = $ref_user['id'];
    }
}

$hashed_password = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, referral_code, referred_by) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$username, $email, $hashed_password, $new_referral_code, $referred_by_id]);
    
    // Automatically log them in
    $user_id = $conn->lastInsertId();
    $_SESSION['user_id'] = $user_id;
    $_SESSION['is_admin'] = 0;
    
    echo json_encode(['success' => true, 'message' => 'Registration successful!']);
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        echo json_encode(['success' => false, 'message' => 'Username or email already exists.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>
