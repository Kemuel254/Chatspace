<?php
/*  poll_messages.php
    GET ?sender_email=…&receiver_email=…&last_id=…
    Returns messages including edited / deleted_for_everyone flags.
    Excludes any message the CURRENT viewer (sender_email param,
    i.e. "me" in this request) has chosen to hide for themselves.
*/
require 'config.php';
header('Content-Type: application/json');

$sender_email   = trim($_GET['sender_email']   ?? ''); /* this is "me" — the person polling */
$receiver_email = trim($_GET['receiver_email'] ?? '');
$last_id        = (int)($_GET['last_id']       ?? 0);

if (!$sender_email || !$receiver_email)
    die(json_encode(['success' => false, 'message' => 'Missing fields.']));

/*  Exclude messages this viewer has hidden for themselves.
    NOT EXISTS keeps the query fast and avoids duplicate rows.   */
$stmt = $pdo->prepare(
    "SELECT m.id, m.sender_email, m.receiver_email, m.message, m.type,
            m.file_path, m.file_name, m.created_at, m.edited, m.deleted_for_everyone
     FROM   messages m
     WHERE  (
              (m.sender_email = ? AND m.receiver_email = ?)
           OR (m.sender_email = ? AND m.receiver_email = ?)
            )
       AND (m.id > ? OR m.edited = 1 OR m.deleted_for_everyone = 1)
       AND NOT EXISTS (
             SELECT 1 FROM hidden_messages h
             WHERE h.message_id = m.id AND h.user_email = ?
           )
     ORDER BY m.id ASC"
);
$stmt->execute([
    $sender_email, $receiver_email,
    $receiver_email, $sender_email,
    $last_id,
    $sender_email   /* the viewer — used to filter hidden_messages */
]);

echo json_encode(['success' => true, 'messages' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
?>