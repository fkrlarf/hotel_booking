<?php
session_start();
include('config.php');

// CSRF Token to prevent CSRF attacks
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Store error messages
$username_error = "";
$email_error = "";
$password_error = "";

// Validate CSRF Token on form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF token validation failed.");
    }

    // Get form data
    $username = $_POST['username'];
    $password = $_POST['password'];
    $email = $_POST['email'];
    $role = 'user';

    // Input validation: username must be alphanumeric (whitelisting example)
    if (!preg_match('/^[a-zA-Z0-9_]{5,15}$/', $username)) {
        $username_error = "Username must be 5-15 characters long and contain only letters, numbers, and underscores.";
    }

    // Email validation (regex)
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email_error = "Invalid email format.";
    }

    // Password validation: Ensure the password is strong
    if (strlen($password) < 8 || !preg_match("/[A-Za-z]/", $password) || !preg_match("/[0-9]/", $password)) {
        $password_error = "Password must be at least 8 characters long and contain both letters and numbers.";
    }

    // Proceed with database insertion if no errors
    if (empty($username_error) && empty($email_error) && empty($password_error)) {
        // Protect against SQL injection with parameterized queries
        $stmt = $conn->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $username, $password, $email, $role);

        if ($stmt->execute()) {
            echo "Registration successful!";
        } else {
            echo "Error: " . $stmt->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Account | Our Hotel</title>
    <link rel="stylesheet" href="logincss.css">
</head>
<body>

<div class="login-container">
    <h2>Register Account</h2>

    <form method="POST">
        <!-- CSRF Token -->
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

        <!-- Username -->
        <label>Username</label>
        <input type="text" name="username" placeholder="Enter your username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
        <small class="guideline">5-15 characters, alphanumeric or underscores</small>
        <?php if (!empty($username_error)): ?>
            <div class="error"><?php echo htmlspecialchars($username_error); ?></div>
        <?php endif; ?>

        <!-- Email -->
        <label>Email</label>
        <input type="email" name="email" placeholder="Enter your email" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
        <?php if (!empty($email_error)): ?>
            <div class="error"><?php echo htmlspecialchars($email_error); ?></div>
        <?php endif; ?>

        <!-- Password -->
        <label>Password</label>
        <input type="password" name="password" placeholder="Choose a password" required>
        <small class="guideline">Minimum 8 characters, include letters & numbers</small>
        <?php if (!empty($password_error)): ?>
            <div class="error"><?php echo htmlspecialchars($password_error); ?></div>
        <?php endif; ?>

        <button type="submit">Register</button>
    </form>

    <!-- Back to Login -->
    <div class="register-link">
        <p>Already have an account?</p>
        <a href="login.php">Login</a>
    </div>
</div>

</body>
</html>
