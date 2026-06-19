<?php
require 'config.php';
header('Content-Type: application/json');

$data     = json_decode(file_get_contents('php://input'), true);
$name     = trim($data['name']     ?? '');
$email    = trim($data['email']    ?? '');
$password =      $data['password'] ?? '';

if (!$name || !$email || !$password)
    die(json_encode(['success' => false, 'message' => 'All fields are required.']));

if (!filter_var($email, FILTER_VALIDATE_EMAIL))
    die(json_encode(['success' => false, 'message' => 'Invalid email address.']));

if (strlen($password) < 6)
    die(json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']));

$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch())
    die(json_encode(['success' => false, 'message' => 'Email already registered.']));

$hash = password_hash($password, PASSWORD_BCRYPT);
$stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
$stmt->execute([$name, $email, $hash]);


echo json_encode(['success' => true, 'message' => 'Account created successfully.']);