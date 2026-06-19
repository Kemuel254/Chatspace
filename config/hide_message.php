<?php
/*  hide_message.php
    POST { ids: [1,2,3], user_email }
    Lets ANY user (sender or receiver) hide messages from their
    own view without affecting the other person's copy.
    Works for messages you sent AND messages you received.
*/
require 'config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$data       = json_decode(file_get_contents('php://input'), true);
$ids        = $data['ids']        ?? [];
$user_email = trim($data['user_email'] ?? '');

if (!$user_email || empty($ids))
    die(json_encode(['success' => false, 'message' => 'Missing fields.']));

if (!filter_var($user_email, FILTER_VALIDATE_EMAIL))
    die(json_encode(['success' => false, 'message' => 'Invalid email.']));

$ids = array_filter(array_map('intval', $ids));
if (empty($ids))
    die(json_encode(['success' => false, 'message' => 'No valid IDs.']));

$placeholders = implode(',', array_fill(0, count($ids), '?'));

/* Verify these message ids actually involve this user
   (either as sender OR receiver) before hiding them      */
$stmt = $pdo->prepare(
    "SELECT id FROM messages
     WHERE id IN ($placeholders)
       AND (sender_email = ? OR receiver_email = ?)"
);
$stmt->execute([...$ids, $user_email, $user_email]);
$validIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

if (empty($validIds))
    die(json_encode(['success' => false, 'message' => 'No matching messages found.']));

/* Insert into hidden_messages — ignore duplicates if already hidden */
$stmt = $pdo->prepare(
    "INSERT IGNORE INTO hidden_messages (message_id, user_email) VALUES (?, ?)"
);
foreach ($validIds as $id) {
    $stmt->execute([$id, $user_email]);
}

echo json_encode([
    'success' => true,
    'hidden'  => $validIds
]);
?>