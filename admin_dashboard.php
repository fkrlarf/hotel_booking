<?php
session_start();
include('config.php');

// CSRF Token to prevent CSRF attacks
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Generate a new CSRF token
}

$error_message = "";

// CSRF Token validation for POST requests
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF token validation failed.");
    }

    // Sanitize input
    $username = filter_var($_POST['username'], FILTER_SANITIZE_STRING);
    $password = $_POST['password'];
    $role = $_POST['role'];

    // Password validation
    if (strlen($password) < 8 || !preg_match("/[A-Za-z]/", $password) || !preg_match("/[0-9]/", $password)) {
        $error_message = "Password must be at least 8 characters long and contain both letters and numbers.";
    } else {
        // Only proceed if password meets criteria
        if (in_array($role, ['admin', 'user'])) {
            // Insert new user into the database
            $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $password, $role);
            if ($stmt->execute()) {
                echo "User added successfully!";
                // Log the action (for auditing purposes)
                $admin_username = isset($_SESSION['username']) ? $_SESSION['username'] : 'Unknown Admin';
                error_log("$admin_username added new user: $username with role $role.");
            } else {
                echo "Error: " . $stmt->error;
            }
        } else {
            $error_message = "Invalid role selected.";
        }
    }
}

// Fetch users and handle query errors
$users_result = $conn->query("SELECT id, username, role FROM users");

if (!$users_result) {
    die("Error fetching users: " . $conn->error);  // Add error handling if query fails
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard | Our Hotel</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>

<div class="admin-dashboard">
    <!-- Header -->
    <header>
    <h2>Admin Dashboard</h2>
    <div class="header-buttons">
        <a href="index.html" class="btn-logout">Logout</a>
    </div>
</header>


    <!-- Form Section -->
    <section class="form-section">
        <h3>Manage Users</h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <select name="role" required>
                <option value="user">User</option>
                <option value="admin">Admin</option>
            </select>

            <?php if (!empty($error_message)): ?>
                <div class="error"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <button type="submit">Add User</button>
        </form>
    </section>

    <!-- Users Table Section -->
    <section class="table-section">
        <h3>Existing Users</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users_result->num_rows > 0): ?>
                    <?php while ($user = $users_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['id']); ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['role']); ?></td>
                            <td><a href="?delete_id=<?php echo $user['id']; ?>" onclick="return confirm('Are you sure you want to delete this user?')">Delete</a></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4">No users found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</div>

</body>
</html>

