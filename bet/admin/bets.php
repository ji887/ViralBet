<?php
require_once 'includes/header.php';

$bets = $conn->query("
    SELECT b.*, u.username, t.title 
    FROM bets b 
    JOIN users u ON b.user_id = u.id 
    JOIN topics t ON b.topic_id = t.id
    ORDER BY b.created_at DESC
    LIMIT 100
")->fetchAll();
?>

<h2>Bet History</h2>
<div class="card">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>User</th>
                <th>Topic</th>
                <th>Choice</th>
                <th>Amount (USDT)</th>
                <th>Potential Profit</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($bets as $bet): ?>
            <tr>
                <td><?= $bet['id'] ?></td>
                <td><?= htmlspecialchars($bet['username']) ?></td>
                <td><?= htmlspecialchars($bet['title']) ?></td>
                <td style="color: <?= $bet['choice'] == 'YES' ? 'var(--success)' : 'var(--danger)' ?>; font-weight:bold;">
                    <?= $bet['choice'] ?>
                </td>
                <td><?= $bet['amount'] ?></td>
                <td><?= $bet['potential_profit'] ?></td>
                <td>
                    <?php
                        $color = '#94a3b8';
                        if($bet['status'] == 'won') $color = 'var(--success)';
                        elseif($bet['status'] == 'lost') $color = 'var(--danger)';
                    ?>
                    <span style="color: <?= $color ?>;"><?= ucfirst($bet['status']) ?></span>
                </td>
                <td><?= $bet['created_at'] ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>
