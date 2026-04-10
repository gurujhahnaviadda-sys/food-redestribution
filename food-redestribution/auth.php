<?php
// includes/auth.php

require_once 'includes/session.php';
require_once 'csrf.php';
require_once 'functions.php';


/* ===================== LOGIN FUNCTION ===================== */
function attemptLogin($email, $password, $userType) {
    global $conn;

    // Fetch user from users table
    $sql = "SELECT * FROM users WHERE email = ? AND user_type = ?";
    $user = getRow($sql, [$email, $userType], "ss");

    // Check if user exists
    if (!$user) {
        return ['success' => false, 'message' => 'No account found with this email.'];
    }

    // Verify password (✅ correct column: password_hash)
    if (!verifyPassword($password, $user['password_hash'])) {
        return ['success' => false, 'message' => 'Invalid password.'];
    }

    // Check if account is active (✅ correct column: is_active)
    if (isset($user['is_active']) && $user['is_active'] != 1) {
        return ['success' => false, 'message' => 'Your account is not active.'];
    }

    // Set session (✅ correct column: full_name)
    setUserSession(
        $user['id'],
        $user['full_name'],
        $user['email'],
        $user['user_type']
    );

    // Optional: update last login
    if (function_exists('updateLastLogin')) {
        updateLastLogin($user['id'], $user['user_type']);
    }

    return ['success' => true, 'user_type' => $user['user_type']];
}


/* ===================== REGISTER FUNCTION ===================== */
function attemptRegister($data, $userType) {
    global $conn;

    // Check if email already exists
    $existing = getRow("SELECT id FROM users WHERE email = ?", [$data['email']], "s");
    if ($existing) {
        return ['success' => false, 'message' => 'Email already registered.'];
    }

    // Hash password
    $hashedPassword = hashPassword($data['password']);

    // Insert into users table (✅ matching your DB)
    $sql = "INSERT INTO users 
    (full_name, email, password_hash, user_type, phone, organization_name, address, city, state, zip_code) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $params = [
        $data['full_name'],
        $data['email'],
        $hashedPassword,
        $userType,
        $data['phone'] ?? null,
        $data['organization_name'] ?? null,
        $data['address'] ?? null,
        $data['city'] ?? null,
        $data['state'] ?? null,
        $data['zip'] ?? null
    ];

    $types = "ssssssssss";

    $userId = insertData($sql, $params, $types);

    if ($userId) {
        return ['success' => true, 'user_id' => $userId];
    }

    return ['success' => false, 'message' => 'Registration failed.'];
}
?>