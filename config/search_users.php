<?php
require 'config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$email = trim($_GET['email'] ?? '');

/* Validate */
if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL))
    die(json_encode(['success' => false, 'message' => 'Enter a valid email address.']));

/* Query MySQL — never return password */
$stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user)
    die(json_encode(['success' => false, 'message' => 'No user found with that email.']));

echo json_encode(['success' => true, 'user' => $user]);
?>