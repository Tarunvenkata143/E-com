<?php
session_start();
include("includes/header.php");
?>

<h2 class="page-title">My Profile</h2>

<div class="profile-container">
<?php
// Check if user is logged in
if (!isset($_SESSION['user'])) {
    echo "<p class='error-msg'>✖ Please login to view your profile.</p>";
} else {
    $user = $_SESSION['user']; // Assign session data to $user

    echo "<div class='profile-card'>";
    echo "<h3>Welcome, " . htmlspecialchars($user['name']) . "</h3>";
    echo "<p><strong>Email:</strong> " . htmlspecialchars($user['email']) . "</p>";
    echo "<p><strong>Joined:</strong> " . htmlspecialchars($user['joined_date']) . "</p>";
    echo "</div>";
}
?>
</div>

<?php include("includes/footer.php"); ?>
