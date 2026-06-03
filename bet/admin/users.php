<?php
require_once 'includes/header.php';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $user_id = $_POST['user_id'];
    
    if ($_POST['action'] == 'ban') {
        $conn->prepare("UPDATE users SET status = 'banned' WHERE id = ?")->execute([$user_id]);
    } elseif ($_POST['action'] == 'unban') {
        $conn->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([$user_id]);
    } elseif ($_POST['action'] == 'update_balance') {
        $new_balance = $_POST['balance'];
        $conn->prepare("UPDATE users SET balance = ? WHERE id = ?")->execute([$new_balance, $user_id]);
    }
    header("Location: users.php");
    exit;
}

$users = $conn->query("SELECT * FROM users WHERE is_admin = 0 ORDER BY id DESC")->fetchAll();
?>

<h2>User Management</h2>
<div class="card">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Balance (USDT)</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($users as $user): ?>
            <tr>
                <td><?= $user['id'] ?></td>
                <td><?= htmlspecialchars($user['username']) ?></td>
                <td><?= htmlspecialchars($user['email']) ?></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                        <input type="hidden" name="action" value="update_balance">
                        <input type="number" step="0.01" name="balance" value="<?= $user['balance'] ?>" style="width: 80px; display:inline-block;">
                        <button type="submit" class="btn btn-success" style="padding: 5px;">Save</button>
                    </form>
                </td>
                <td><?= ucfirst($user['status']) ?></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                        <?php if($user['status'] == 'active'): ?>
                            <input type="hidden" name="action" value="ban">
                            <button type="submit" class="btn btn-danger">Ban</button>
                        <?php else: ?>
                            <input type="hidden" name="action" value="unban">
                            <button type="submit" class="btn btn-success">Unban</button>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>
