<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit;
}

require_once __DIR__ . '/../config/db.php';

$data = json_decode(file_get_contents('php://input'), true);
$senderId = $data['sender_id'] ?? null;
$userId = $_SESSION['user_id'];

if (!$senderId) {
    http_response_code(400);
    echo json_encode(['error' => 'sender_id required']);
    exit;
}

$stmt = $pdo->prepare("
    UPDATE messages SET is_read = 1
    WHERE receiver_id = :uid AND sender_id = :sid AND is_read = 0
");
$stmt->execute(['uid' => $userId, 'sid' => $senderId]);

echo json_encode(['success' => true]);