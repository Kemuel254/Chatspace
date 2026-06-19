<?php
/*  send_attachment.php
    POST { sender_email, receiver_email, type, file_data (base64), file_name }
    Saves file to /uploads/, stores path in messages table
    type: image | audio | file
*/
require 'config.php';
header('Content-Type: application/json');

$data           = json_decode(file_get_contents('php://input'), true);
$sender_email   = trim($data['sender_email']   ?? '');
$receiver_email = trim($data['receiver_email'] ?? '');
$type           = trim($data['type']           ?? '');   /* image | audio | file */
$file_data      = $data['file_data']           ?? '';    /* base64 encoded */
$file_name      = trim($data['file_name']      ?? 'file');

/* ── Validate ── */
if (!$sender_email || !$receiver_email || !$type || !$file_data)
    die(json_encode(['success' => false, 'message' => 'Missing fields.']));

if (!filter_var($sender_email,   FILTER_VALIDATE_EMAIL) ||
    !filter_var($receiver_email, FILTER_VALIDATE_EMAIL))
    die(json_encode(['success' => false, 'message' => 'Invalid email.']));

/* ── Allowed types and extensions ── */
$allowed = [
    'image' => ['jpg','jpeg','png','gif','webp'],
    'audio' => ['webm','ogg','mp3','wav','m4a'],
    'file'  => ['pdf','doc','docx','xls','xlsx','txt','zip']
];
if (!isset($allowed[$type]))
    die(json_encode(['success' => false, 'message' => 'Invalid file type.']));

/* ── Get extension from file name ── */
$ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

/* Audio blobs from browser often come as webm with no extension */
if ($type === 'audio' && !$ext) $ext = 'webm';

if (!in_array($ext, $allowed[$type]))
    die(json_encode(['success' => false, 'message' => ".$ext files are not allowed for type $type."]));

/* ── Decode base64 and check size (max 10MB) ── */
$binary = base64_decode($file_data);
if (!$binary)
    die(json_encode(['success' => false, 'message' => 'Invalid file data.']));

$size_mb = strlen($binary) / 1048576;
if ($size_mb > 10)
    die(json_encode(['success' => false, 'message' => 'File exceeds 10MB limit.']));

/* ── Save to /uploads/ with a unique name ── */
$upload_dir = __DIR__ . '/../uploads/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

$unique_name = uniqid('', true) . '.' . $ext;
$save_path   = $upload_dir . $unique_name;

if (file_put_contents($save_path, $binary) === false)
    die(json_encode(['success' => false, 'message' => 'Failed to save file.']));

/* ── Relative URL the browser can load ── */
$file_url = '../uploads/' . $unique_name;

/* ── Insert into messages table ── */
$stmt = $pdo->prepare(
    "INSERT INTO messages (sender_email, receiver_email, message, type, file_path, file_name)
     VALUES (?, ?, ?, ?, ?, ?)"
);
/* message column stores the type label as a placeholder */
$stmt->execute([
    $sender_email,
    $receiver_email,
    '[' . $type . ']',  /* placeholder — UI uses file_path instead */
    $type,
    $file_url,
    $file_name
]);

echo json_encode([
    'success'  => true,
    'message'  => [
        'id'             => (int)$pdo->lastInsertId(),
        'sender_email'   => $sender_email,
        'receiver_email' => $receiver_email,
        'type'           => $type,
        'file_path'      => $file_url,
        'file_name'      => $file_name,
        'created_at'     => date('Y-m-d H:i:s')
    ]
]);
?>