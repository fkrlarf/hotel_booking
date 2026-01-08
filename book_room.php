<?php
session_start();
include('config.php');

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Retrieve available rooms
$sql_rooms = "SELECT id, room_number FROM rooms";
$rooms_result = $conn->query($sql_rooms);

// Store error message
$error_message = "";

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF token validation failed.");
    }

    // Retrieve form data
    $room_id = $_POST['room_id'];
    $check_in_date = $_POST['check_in_date'];
    $check_out_date = $_POST['check_out_date'];
    $user_id = $_SESSION['user_id'];

    // Validate dates (server-side)
    if ($check_out_date <= $check_in_date) {
        $error_message = "Check-out date must be later than check-in date.";
    } else {
        // Prepare SQL to add booking
        $stmt = $conn->prepare("INSERT INTO bookings (user_id, room_id, check_in_date, check_out_date) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $user_id, $room_id, $check_in_date, $check_out_date);

        // Execute booking and check if successful
        if ($stmt->execute()) {
            echo "<div class='success-message'>Room booked successfully!</div>";
        } else {
            $error_message = "Error: " . $stmt->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Book a Room | Our Hotel</title>
<link rel="stylesheet" href="book.css">
</head>
<body>

<!-- Floating Profile & Logout -->
<div class="header-buttons">
    <a href="user_profile.php" class="btn-profile">Profile</a>
    <a href="index.html" class="btn-logout">Logout</a>
</div>

<div class="form-container">
    <h2>Book Your Room</h2>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

        <label for="room_id">Choose Room</label>
        <select id="room_id" name="room_id" required>
            <?php
            if ($rooms_result->num_rows > 0) {
                while ($row = $rooms_result->fetch_assoc()) {
                    echo "<option value='" . htmlspecialchars($row['id']) . "'>"
                        . htmlspecialchars($row['room_number']) . "</option>";
                }
            } else {
                echo "<option disabled selected>No rooms available</option>";
            }
            ?>
        </select>

        <label for="check_in_date">Check-in Date</label>
        <input type="date" id="check_in_date" name="check_in_date" required>

        <label for="check_out_date">Check-out Date</label>
        <input type="date" id="check_out_date" name="check_out_date" required>

        <button type="submit" class="btn-primary">Book Room</button>
    </form>
    
    <div class="room-prices">
    <h3>Room Types & Prices</h3>
    <div class="room-list">
        <div class="room-card">
            <h4>Standard</h4>
            <p>Comfortable room for 1-2 guests.</p>
            <p class="price">$120.00 / night</p>
        </div>
        <div class="room-card">
            <h4>Deluxe</h4>
            <p>Spacious room with extra amenities.</p>
            <p class="price">$180.00 / night</p>
        </div>
        <div class="room-card">
            <h4>Family</h4>
            <p>Perfect for family stays (up to 4 guests).</p>
            <p class="price">$250.00 / night</p>
        </div>
        <div class="room-card">
            <h4>Suite</h4>
            <p>Luxury suite with living area and view.</p>
            <p class="price">$350.00 / night</p>
        </div>
    </div>
</div>


    <?php if (!empty($error_message)) : ?>
        <p class="error"><?php echo htmlspecialchars($error_message); ?></p>
    <?php endif; ?>
</div>

</body>
</html>

