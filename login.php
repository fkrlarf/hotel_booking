<?php
session_start();
include('config.php');

// Store error message
$error_message = "";

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Get the stored password from the database
    $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($id, $stored_password, $role);
    $stmt->fetch();

    // Compare the plain text password with the stored password
    if ($stored_password === $password) {
        $_SESSION['user_id'] = $id;
        $_SESSION['role'] = $role;
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Generate CSRF token

        // Redirect to the admin page if admin logs in
        if ($role == 'admin') {
            header("Location: admin_dashboard.php");
        } else {
            header("Location: book_room.php");
        }
    } else {
        $error_message = "Invalid login credentials!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Our Hotel</title>
    <link rel="stylesheet" href="logincss.css">
</head>
<body>

<div class="login-wrapper">
    <div class="login-container">
        <h2>Login</h2>

        <!-- Login Form -->
        <form method="POST">
            <label>Username</label>
            <input type="text" name="username" placeholder="Enter your username" required>

            <label>Password</label>
            <input type="password" name="password" placeholder="Enter your password" required>

            <!-- Display the error message below the password field if there is one -->
            <?php if (!empty($error_message)): ?>
                <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <button type="submit">Login</button>
        </form>

        <!-- Register Section -->
        <div class="register-link">
            <p>Don't have an account?</p>
            <a href="register.php">Register New Account</a>
        </div>
    </div>
</div>

</body>
</html>

