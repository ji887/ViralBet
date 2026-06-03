<?php
require_once 'includes/header.php';

// Fetch stats
$users_count = $conn->query("SELECT COUNT(*) FROM users WHERE is_admin = 0")->fetchColumn();
$active_bets = $conn->query("SELECT COUNT(*) FROM bets WHERE status = 'pending'")->fetchColumn();
$total_deposits = $conn->query("SELECT COALESCE(SUM(amount), 0) FROM deposits WHERE status = 'approved'")->fetchColumn();
$total_withdrawals = $conn->query("SELECT COALESCE(SUM(amount), 0) FROM withdrawals WHERE status = 'approved'")->fetchColumn();
?>

<h2>Dashboard</h2>
<div class="stats-grid">
    <div class="stat-card">
        <h3>Total Users</h3>
        <div class="value"><?= $users_count ?></div>
    </div>
    <div class="stat-card">
        <h3>Active Bets</h3>
        <div class="value"><?= $active_bets ?></div>
    </div>
    <div class="stat-card">
        <h3>Total Deposits (USDT)</h3>
        <div class="value"><?= number_format($total_deposits, 2) ?></div>
    </div>
    <div class="stat-card">
        <h3>Total Withdrawals (USDT)</h3>
        <div class="value"><?= number_format($total_withdrawals, 2) ?></div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
