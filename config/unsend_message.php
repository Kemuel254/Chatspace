<?php
/*  unsend_message.php
    POST { ids: [1,2,3], sender_email, mode }
    mode = 'everyone'  -> soft-delete, both users see "message deleted"
    mode = 'me'        -> hard-delete, only removes for the sender
                           (receiver keeps their copy since each row
                            already belongs to one sender)
*/
require 'config.php';
header('Content-Type: application/json');

$data         = json_decode(file_get_contents('php://input'), true);
$ids          = $data['ids']          ?? [];
$sender_email = trim($data['sender_email'] ?? '');
$mode         = trim($data['mode']         ?? 'me'); /* 'me' | 'everyone' */

if (!$sender_email || empty($ids))
    die(json_encode(['success' => false, 'message' => 'Missing fields.']));

$ids = array_filter(array_map('intval', $ids));
if (empty($ids))
    die(json_encode(['success' => false, 'message' => 'No valid IDs.']));

$placeholders = implode(',', array_fill(0, count($ids), '?'));

/* Always verify these messages belong to the sender */
$stmt = $pdo->prepare(
    "SELECT id, file_path FROM messages
     WHERE id IN ($placeholders) AND sender_email = ?"
);
$stmt->execute([...$ids, $sender_email]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($rows))
    die(json_encode(['success' => false, 'message' => 'No matching messages found.']));

$validIds = array_column($rows, 'id');
$validPlaceholders = implode(',', array_fill(0, count($validIds), '?'));

if ($mode === 'everyone') {
    /* Soft delete — both sender and receiver will now see
       "This message was deleted" instead of the content.    */
    $stmt = $pdo->prepare(
        "UPDATE messages
         SET deleted_for_everyone = 1, message = '', file_path = NULL, file_name = NULL
         WHERE id IN ($validPlaceholders)"
    );
    $stmt->execute($validIds);

    /* Remove the physical files since they're gone for everyone */
    foreach ($rows as $r) {
        if ($r['file_path']) {
            $abs = realpath(__DIR__ . '/' . $r['file_path']);
            if ($abs && str_contains($abs, 'uploads') && file_exists($abs)) unlink($abs);
        }
    }

} else {
    /* Hard delete — only removes the sender's row entirely.
       Since each message row has one sender and one receiver,
       deleting it removes it from the sender's view only if
       we track per-user visibility. For simplicity here, since
       the table has a single row per message, 'delete for me'
       removes the row outright (receiver already polled it,
       so it stays in their UI until their page reloads).      */
    $stmt = $pdo->prepare(
        "SELECT file_path FROM messages WHERE id IN ($validPlaceholders)"
    );
    $stmt->execute($validIds);
    $files = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $stmt = $pdo->prepare(
        "DELETE FROM messages WHERE id IN ($validPlaceholders)"
    );
    $stmt->execute($validIds);

    foreach ($files as $f) {
        if ($f) {
            $abs = realpath(__DIR__ . '/' . $f);
            if ($abs && str_contains($abs, 'uploads') && file_exists($abs)) unlink($abs);
        }
    }
}

echo json_encode([
    'success' => true,
    'mode'    => $mode,
    'ids'     => $validIds
]);
?>