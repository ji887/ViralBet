<?php
require_once '../config/database.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['is_admin'] != 1) {
    header("Location: login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - ViralBet</title>
    <style>
        body { font-family: 'Inter', sans-serif; background: #0f172a; color: #fff; margin: 0; display: flex; }
        .sidebar { width: 250px; background: #1e293b; height: 100vh; padding: 20px; box-sizing: border-box; }
        .sidebar h2 { color: #6366f1; text-align: center; margin-top: 0; }
        .sidebar a { display: block; padding: 10px; color: #cbd5e1; text-decoration: none; margin-bottom: 5px; border-radius: 5px; }
        .sidebar a:hover, .sidebar a.active { background: #6366f1; color: #fff; }
        .main-content { flex: 1; padding: 30px; overflow-y: auto; height: 100vh; box-sizing: border-box; }
        .card { background: rgba(30, 41, 59, 0.7); padding: 20px; border-radius: 10px; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1); margin-bottom: 20px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .stat-card { background: #1e293b; padding: 20px; border-radius: 10px; text-align: center; border-left: 4px solid #6366f1; }
        .stat-card h3 { margin: 0 0 10px; font-size: 14px; color: #94a3b8; }
        .stat-card .value { font-size: 24px; font-weight: bold; color: #fff; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #334155; }
        th { color: #94a3b8; }
        .btn { padding: 8px 16px; border: none; border-radius: 5px; cursor: pointer; color: #fff; background: #6366f1; text-decoration: none; display: inline-block; }
        .btn-success { background: #22c55e; }
        .btn-danger { background: #ef4444; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; color: #cbd5e1; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border-radius: 5px; border: 1px solid #334155; background: #0f172a; color: #fff; box-sizing: border-box; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>ViralBet Admin</h2>
        <a href="index.php" class="<?= $current_page == 'index.php' ? 'active' : '' ?>">Dashboard</a>
        <a href="users.php" class="<?= $current_page == 'users.php' ? 'active' : '' ?>">Users</a>
        <a href="topics.php" class="<?= $current_page == 'topics.php' ? 'active' : '' ?>">Topics</a>
        <a href="bets.php" class="<?= $current_page == 'bets.php' ? 'active' : '' ?>">Bets</a>
        <a href="deposits.php" class="<?= $current_page == 'deposits.php' ? 'active' : '' ?>">Deposits</a>
        <a href="withdrawals.php" class="<?= $current_page == 'withdrawals.php' ? 'active' : '' ?>">Withdrawals</a>
        <a href="logout.php">Logout</a>
    </div>
    <div class="main-content">
