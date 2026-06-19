<?php
/*  send_message.php
    POST { sender_email, receiver_email, message }
    Message arrives already encrypted from the browser.
    PHP just stores it — never sees plaintext.
*/
require 'config.php';
header('Content-Type: application/json');

$data           = json_decode(file_get_contents('php://input'), true);
$sender_email   = trim($data['sender_email']   ?? '');
$receiver_email = trim($data['receiver_email'] ?? '');
$message        = trim($data['message']        ?? ''); /* encrypted ciphertext */

if (!$sender_email || !$receiver_email || !$message)
    die(json_encode(['success' => false, 'message' => 'Missing fields.']));

if (!filter_var($sender_email,   FILTER_VALIDATE_EMAIL) ||
    !filter_var($receiver_email, FILTER_VALIDATE_EMAIL))
    die(json_encode(['success' => false, 'message' => 'Invalid email.']));

if ($sender_email === $receiver_email)
    die(json_encode(['success' => false, 'message' => 'Cannot message yourself.']));

$stmt = $pdo->prepare(
    "INSERT INTO messages (sender_email, receiver_email, message)
     VALUES (?, ?, ?)"
);
$stmt->execute([$sender_email, $receiver_email, $message]);
$newId = $pdo->lastInsertId();

echo json_encode([
    'success' => true,
    'message' => [
        'id'             => (int)$newId,
        'sender_email'   => $sender_email,
        'receiver_email' => $receiver_email,
        'message'        => $message,
        'created_at'     => date('Y-m-d H:i:s')
    ]
]);
?>