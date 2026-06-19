<?php
require 'config.php';
header('Content-Type: application/json');

$data     = json_decode(file_get_contents('php://input'), true);
$email    = trim($data['email']    ?? '');
$password =      $data['password'] ?? '';

if (!$email || !$password)
    die(json_encode(['success' => false, 'message' => 'All fields are required.']));

// Find user by email
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Verify password
if (!$user || !password_verify($password, $user['password']))
    die(json_encode(['success' => false, 'message' => 'Incorrect email or password.']));

echo json_encode([
    'success' => true,
    'user'    => [
        'id'    => $user['id'],
        'name'  => $user['name'],
        'email' => $user['email']
    ]
]);
?>