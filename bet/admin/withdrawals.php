<?php
require_once 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $id = $_POST['id'];
    $action = $_POST['action']; // 'approve' or 'reject'
    
    $stmt = $conn->prepare("SELECT * FROM withdrawals WHERE id = ? AND status = 'pending'");
    $stmt->execute([$id]);
    $withdrawal = $stmt->fetch();
    
    if ($withdrawal) {
        if ($action == 'approve') {
            // Balance was already deducted when requesting. Just update status.
            $conn->prepare("UPDATE withdrawals SET status = 'approved' WHERE id = ?")->execute([$id]);
        } elseif ($action == 'reject') {
            $conn->beginTransaction();
            try {
                $conn->prepare("UPDATE withdrawals SET status = 'rejected' WHERE id = ?")->execute([$id]);
                // Refund balance
                $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?")->execute([$withdrawal['amount'], $withdrawal['user_id']]);
                $conn->commit();
            } catch (Exception $e) {
                $conn->rollBack();
            }
        }
    }
    
    header("Location: withdrawals.php");
    exit;
}

$withdrawals = $conn->query("
    SELECT w.*, u.username 
    FROM withdrawals w 
    JOIN users u ON w.user_id = u.id 
    ORDER BY w.created_at DESC
")->fetchAll();
?>

<h2>Withdrawal Management</h2>
<div class="card">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>User</th>
                <th>Amount (USDT)</th>
                <th>Wallet Address</th>
                <th>Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($withdrawals as $wit): ?>
            <tr>
                <td><?= $wit['id'] ?></td>
                <td><?= htmlspecialchars($wit['username']) ?></td>
                <td><?= $wit['amount'] ?></td>
                <td style="font-family:monospace;"><?= htmlspecialchars($wit['wallet_address']) ?></td>
                <td><?= $wit['created_at'] ?></td>
                <td><?= ucfirst($wit['status']) ?></td>
                <td>
                    <?php if($wit['status'] == 'pending'): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="id" value="<?= $wit['id'] ?>">
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" class="btn btn-success" onclick="return confirm('Did you send funds? Approve withdrawal?');">Approve</button>
                        </form>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="id" value="<?= $wit['id'] ?>">
                            <input type="hidden" name="action" value="reject">
                            <button type="submit" class="btn btn-danger" onclick="return confirm('Reject and refund balance?');">Reject</button>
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
