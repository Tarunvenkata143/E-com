<?php
session_start();
include("includes/db.php");
include("includes/header.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? AND password=?");
    $stmt->execute([$email, $password]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user'] = $user;
        header("Location: index.php");
        exit;
    } else {
        echo "<p class='error-msg'>❌ Invalid login credentials</p>";
    }
}
?>

<h2>🔑 Login</h2>
<form method="post">
  <label>Email:</label><input type="email" name="email" required><br>
  <label>Password:</label><input type="password" name="password" required><br>
  <button type="submit">Login</button>
</form>

<?php include("includes/footer.php"); ?>
