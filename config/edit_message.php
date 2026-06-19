<?php
/*  edit_message.php
    POST { id, sender_email, new_message }
    Only the original sender can edit, and only text messages.
    new_message is already encrypted ciphertext from the browser.
*/
require 'config.php';
header('Content-Type: application/json');

$data         = json_decode(file_get_contents('php://input'), true);
$id           = (int)($data['id'] ?? 0);
$sender_email = trim($data['sender_email'] ?? '');
$new_message  = trim($data['new_message']  ?? '');

if (!$id || !$sender_email || !$new_message)
    die(json_encode(['success' => false, 'message' => 'Missing fields.']));

/* Verify ownership and that it's a text message */
$stmt = $pdo->prepare("SELECT * FROM messages WHERE id = ?");
$stmt->execute([$id]);
$msg = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$msg)
    die(json_encode(['success' => false, 'message' => 'Message not found.']));

if ($msg['sender_email'] !== $sender_email)
    die(json_encode(['success' => false, 'message' => 'You can only edit your own messages.']));

if ($msg['type'] !== 'text')
    die(json_encode(['success' => false, 'message' => 'Only text messages can be edited.']));

if ($msg['deleted_for_everyone'])
    die(json_encode(['success' => false, 'message' => 'Cannot edit a deleted message.']));

/* Update message + mark as edited */
$stmt = $pdo->prepare(
    "UPDATE messages SET message = ?, edited = 1 WHERE id = ?"
);
$stmt->execute([$new_message, $id]);

echo json_encode([
    'success' => true,
    'message' => 'Message updated.',
    'id'       => $id
]);
?>