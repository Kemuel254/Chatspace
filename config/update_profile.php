<?php
/*  update_profile.php
    POST { email, name, new_password (optional), avatar_color (optional) }
    Updates the user's profile in MySQL
*/
require 'config.php';
header('Content-Type: application/json');

$data         = json_decode(file_get_contents('php://input'), true);
$email        = trim($data['email']        ?? '');
$name         = trim($data['name']         ?? '');
$new_password = trim($data['new_password'] ?? '');
$old_password = trim($data['old_password'] ?? '');

/* Validate */
if (!$email || !$name)
    die(json_encode(['success' => false, 'message' => 'Name and email are required.']));

if (!filter_var($email, FILTER_VALIDATE_EMAIL))
    die(json_encode(['success' => false, 'message' => 'Invalid email.']));

/* Fetch current user */
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user)
    die(json_encode(['success' => false, 'message' => 'User not found.']));

/* If changing password, verify old password first */
if ($new_password) {
    if (!$old_password)
        die(json_encode(['success' => false, 'message' => 'Enter your current password to set a new one.']));

    if (!password_verify($old_password, $user['password']))
        die(json_encode(['success' => false, 'message' => 'Current password is incorrect.']));

    if (strlen($new_password) < 6)
        die(json_encode(['success' => false, 'message' => 'New password must be at least 6 characters.']));

    $hash = password_hash($new_password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("UPDATE users SET name = ?, password = ? WHERE email = ?");
    $stmt->execute([$name, $hash, $email]);
} else {
    /* Just update name */
    $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE email = ?");
    $stmt->execute([$name, $email]);
}

echo json_encode([
    'success' => true,
    'message' => 'Profile updated successfully.',
    'user'    => ['name' => $name, 'email' => $email]
]);
?>