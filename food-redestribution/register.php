<?php
require_once 'config/database.php';
session_start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $firstName = trim($_POST['firstName']);
    $lastName = trim($_POST['lastName']);
    $email = trim($_POST['email']);
    $accountType = $_POST['accountType'];
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];

    if (empty($firstName) || empty($lastName) || empty($email) || empty($accountType) || empty($password)) {
        $error = "Please fill all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match.";
    } else {

        $fullName = $firstName . " " . $lastName;
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // ✅ Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = "Email already registered.";
        } else {

            // ✅ Insert into YOUR table columns
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, password_hash, user_type) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $fullName, $email, $hashedPassword, $accountType);

            if ($stmt->execute()) {
                header("Location: login.php");
                exit();
            } else {
                $error = "Signup failed. Try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Register</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
body {
    font-family: Arial;
    background: #f4f7f2;
}
.container {
    width: 400px;
    margin: 60px auto;
}
.form-box {
    background: white;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}
h2 {
    text-align: center;
}
input, select {
    width: 100%;
    padding: 10px;
    margin-top: 10px;
    margin-bottom: 15px;
    border-radius: 5px;
    border: 1px solid #ccc;
}
button {
    width: 100%;
    padding: 10px;
    background: orange;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}
.error {
    background: #f8d7da;
    padding: 10px;
    margin-bottom: 10px;
    color: red;
}
</style>

</head>
<body>

<div class="container">
    <div class="form-box">

        <h2>Create Account</h2>

        <?php if($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">

            <input type="text" name="firstName" placeholder="First Name" required>

            <input type="text" name="lastName" placeholder="Last Name" required>

            <input type="email" name="email" placeholder="Email" required>

            <select name="accountType" required>
                <option value="">Select Account Type</option>
                <option value="donor">Donor</option>
                <option value="recipient">Recipient</option>
                <option value="partner">Partner</option>
            </select>

            <input type="password" name="password" placeholder="Password" required>

            <input type="password" name="confirmPassword" placeholder="Confirm Password" required>

            <button type="submit">Register</button>

        </form>

        <p style="text-align:center; margin-top:10px;">
            Already have an account? <a href="login.php">Login</a>
        </p>

    </div>
</div>

</body>
</html>