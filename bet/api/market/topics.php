<?php
require_once '../../config/database.php';

header('Content-Type: application/json');

// Get all topics
$topics = $conn->query("SELECT * FROM topics ORDER BY close_time ASC")->fetchAll();

echo json_encode([
    'success' => true,
    'topics' => $topics
]);
?>
