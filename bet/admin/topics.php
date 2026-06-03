<?php
require_once 'includes/header.php';

// Handle topic creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'create') {
        $title = $_POST['title'];
        $description = $_POST['description'];
        $close_time = $_POST['close_time'];
        
        $stmt = $conn->prepare("INSERT INTO topics (title, description, close_time) VALUES (?, ?, ?)");
        $stmt->execute([$title, $description, $close_time]);
    } elseif ($_POST['action'] == 'close_betting') {
        $topic_id = $_POST['topic_id'];
        $conn->prepare("UPDATE topics SET status = 'closed' WHERE id = ?")->execute([$topic_id]);
    } elseif ($_POST['action'] == 'set_result') {
        $topic_id = $_POST['topic_id'];
        $result = $_POST['result']; // 'YES' or 'NO'
        
        // Begin transaction for settling bets
        try {
            $conn->beginTransaction();
            
            // Update topic
            $conn->prepare("UPDATE topics SET status = 'finished', result = ? WHERE id = ?")->execute([$result, $topic_id]);
            
            // Get all bets for this topic
            $bets = $conn->prepare("SELECT * FROM bets WHERE topic_id = ? AND status = 'pending'");
            $bets->execute([$topic_id]);
            
            foreach ($bets as $bet) {
                if ($bet['choice'] == $result) {
                    // Won
                    $conn->prepare("UPDATE bets SET status = 'won' WHERE id = ?")->execute([$bet['id']]);
                    // Credit user
                    $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?")->execute([$bet['potential_profit'], $bet['user_id']]);
                } else {
                    // Lost
                    $conn->prepare("UPDATE bets SET status = 'lost' WHERE id = ?")->execute([$bet['id']]);
                }
            }
            
            $conn->commit();
        } catch (Exception $e) {
            $conn->rollBack();
            $error = "Error settling bets: " . $e->getMessage();
        }
    }
    
    header("Location: topics.php");
    exit;
}

$topics = $conn->query("SELECT * FROM topics ORDER BY id DESC")->fetchAll();
?>

<h2>Topic Management</h2>

<div class="card">
    <h3>Create New Topic</h3>
    <form method="POST">
        <input type="hidden" name="action" value="create">
        <div class="form-group">
            <label>Title</label>
            <input type="text" name="title" required>
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" rows="3"></textarea>
        </div>
        <div class="form-group">
            <label>Close Time</label>
            <input type="datetime-local" name="close_time" required>
        </div>
        <button type="submit" class="btn">Create Topic</button>
    </form>
</div>

<div class="card">
    <h3>Active & Closed Topics</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Pool (YES/NO)</th>
                <th>Close Time</th>
                <th>Status</th>
                <th>Result</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($topics as $topic): ?>
            <tr>
                <td><?= $topic['id'] ?></td>
                <td><?= htmlspecialchars($topic['title']) ?></td>
                <td><?= $topic['yes_pool'] ?> / <?= $topic['no_pool'] ?></td>
                <td><?= $topic['close_time'] ?></td>
                <td><?= ucfirst($topic['status']) ?></td>
                <td><?= $topic['result'] ?? '-' ?></td>
                <td>
                    <?php if($topic['status'] == 'open'): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="topic_id" value="<?= $topic['id'] ?>">
                            <input type="hidden" name="action" value="close_betting">
                            <button type="submit" class="btn btn-danger">Close Betting</button>
                        </form>
                    <?php elseif($topic['status'] == 'closed'): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="topic_id" value="<?= $topic['id'] ?>">
                            <input type="hidden" name="action" value="set_result">
                            <select name="result" required style="width:auto; display:inline-block; padding: 8px;">
                                <option value="">Select Winner...</option>
                                <option value="YES">YES</option>
                                <option value="NO">NO</option>
                            </select>
                            <button type="submit" class="btn btn-success">Settle</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>
