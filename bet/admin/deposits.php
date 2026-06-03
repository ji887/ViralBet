<?php
require_once 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $id = $_POST['id'];
    $action = $_POST['action']; // 'approve' or 'reject'
    
    $stmt = $conn->prepare("SELECT * FROM deposits WHERE id = ? AND status = 'pending'");
    $stmt->execute([$id]);
    $deposit = $stmt->fetch();
    
    if ($deposit) {
        if ($action == 'approve') {
            $conn->beginTransaction();
            try {
                $conn->prepare("UPDATE deposits SET status = 'approved' WHERE id = ?")->execute([$id]);
                $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?")->execute([$deposit['amount'], $deposit['user_id']]);
                
                // Check for referral commission on deposit
                $stmt2 = $conn->prepare("SELECT referred_by FROM users WHERE id = ?");
                $stmt2->execute([$deposit['user_id']]);
                $user = $stmt2->fetch();
                
                if ($user['referred_by']) {
                    // Give 5% commission on deposit
                    $commission = $deposit['amount'] * 0.05;
                    $conn->prepare("INSERT INTO referrals (user_id, referred_user_id, commission, type) VALUES (?, ?, ?, 'deposit')")
                         ->execute([$user['referred_by'], $deposit['user_id'], $commission]);
                    $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?")
                         ->execute([$commission, $user['referred_by']]);
                }
                
                $conn->commit();
            } catch (Exception $e) {
                $conn->rollBack();
            }
        } elseif ($action == 'reject') {
            $conn->prepare("UPDATE deposits SET status = 'rejected' WHERE id = ?")->execute([$id]);
        }
    }
    
    header("Location: deposits.php");
    exit;
}

$deposits = $conn->query("
    SELECT d.*, u.username 
    FROM deposits d 
    JOIN users u ON d.user_id = u.id 
    ORDER BY d.created_at DESC
")->fetchAll();
?>

<h2>Deposit Management</h2>
<div class="card">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>User</th>
                <th>Amount (USDT)</th>
                <th>TXID</th>
                <th>Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($deposits as $dep): ?>
            <tr>
                <td><?= $dep['id'] ?></td>
                <td><?= htmlspecialchars($dep['username']) ?></td>
                <td><?= $dep['amount'] ?></td>
                <td style="font-family:monospace;"><?= htmlspecialchars($dep['txid']) ?></td>
                <td><?= $dep['created_at'] ?></td>
                <td><?= ucfirst($dep['status']) ?></td>
                <td>
                    <?php if($dep['status'] == 'pending'): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="id" value="<?= $dep['id'] ?>">
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" class="btn btn-success" onclick="return confirm('Approve deposit?');">Approve</button>
                        </form>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="id" value="<?= $dep['id'] ?>">
                            <input type="hidden" name="action" value="reject">
                            <button type="submit" class="btn btn-danger" onclick="return confirm('Reject deposit?');">Reject</button>
                        </form>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>
