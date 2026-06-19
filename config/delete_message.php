<?php
/*  delete_message.php
    POST { ids: [1,2,3], sender_email }
    Used by the SELECT-TO-DELETE checkbox feature (bulk delete).
    Only deletes messages where sender_email matches.
    Also removes the physical file for attachments.
*/
require 'config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$data         = json_decode(file_get_contents('php://input'), true);
$ids          = $data['ids']          ?? [];
$sender_email = trim($data['sender_email'] ?? '');

if (!$sender_email || empty($ids))
    die(json_encode(['success' => false, 'message' => 'Missing fields.']));

/* Sanitize ids to integers */
$ids = array_filter(array_map('intval', $ids));
if (empty($ids))
    die(json_encode(['success' => false, 'message' => 'No valid IDs.']));

/* Build placeholders: ?,?,? */
$placeholders = implode(',', array_fill(0, count($ids), '?'));

/* Fetch file paths before deleting (for attachments) */
$stmt = $pdo->prepare(
    "SELECT file_path FROM messages
     WHERE id IN ($placeholders)
       AND sender_email = ?
       AND file_path IS NOT NULL"
);
$stmt->execute([...$ids, $sender_email]);
$files = $stmt->fetchAll(PDO::FETCH_COLUMN);

/* Delete only messages owned by this sender */
$stmt = $pdo->prepare(
    "DELETE FROM messages
     WHERE id IN ($placeholders)
       AND sender_email = ?"
);
$stmt->execute([...$ids, $sender_email]);
$deleted = $stmt->rowCount();

/* Remove physical files from /uploads/ */
foreach ($files as $filePath) {
    $absolute = realpath(__DIR__ . '/' . $filePath);
    if ($absolute && str_contains($absolute, 'uploads') && file_exists($absolute)) {
        unlink($absolute);
    }
}

echo json_encode([
    'success' => true,
    'deleted' => $deleted
]);
?>