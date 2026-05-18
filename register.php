<?php
include("includes/db.php");
include("includes/header.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $conn->prepare("INSERT INTO users(name,email,password,phone,address,height,weight) VALUES(?,?,?,?,?,?,?)");
    $stmt->execute([
        $_POST['name'], $_POST['email'], $_POST['password'],
        $_POST['phone'], $_POST['address'], $_POST['height'], $_POST['weight']
    ]);
    echo "<p class='success-msg'>✅ Registration successful! <a href='login.php'>Login here</a></p>";
}
?>

<h2>📝 Register</h2>
<form method="post">
  <label>Name:</label><input type="text" name="name" required><br>
  <label>Email:</label><input type="email" name="email" required><br>
  <label>Password:</label><input type="password" name="password" required><br>
  <label>Phone:</label><input type="text" name="phone"><br>
  <label>Address:</label><input type="text" name="address"><br>
  <label>Height:</label><input type="number" step="0.1" name="height"><br>
  <label>Weight:</label><input type="number" step="0.1" name="weight"><br>
  <button type="submit">Register</button>
</form>

<?php include("includes/footer.php"); ?>
