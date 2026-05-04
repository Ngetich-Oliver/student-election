<?php
require 'functions.php';
session_start();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $valid_roles = getUserRole();
  $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_SPECIAL_CHARS);
  $password = filter_input(INPUT_POST, 'password', FILTER_SANITIZE_SPECIAL_CHARS);
  $confirm_password = filter_input(INPUT_POST, 'confirm_password', FILTER_SANITIZE_SPECIAL_CHARS);
  

  if (!$username || !$password || !$confirm_password) {
    $error = "Please fill all fields with valid data.";
  } elseif ($password !== $confirm_password) {
    $error = "Passwords do not match";

  } elseif (!isUserCreatedbyAdmin($username)) {
    $error = "You cannot sign up. Please contact admin for registration";
  } else {
    global $conn;
    try {
      $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
      $stmt = $conn->prepare("UPDATE users SET password=:password, password_set=1 WHERE username=:username");
      $stmt->bindValue(':password', $hashedPassword);
      $stmt->bindValue(':username', $username);

      if ($stmt->execute() && $stmt->rowCount() > 0) {
        $success = "Password set successfully. You can now login";
        header("Location:login.php");
        exit();
      } else {
        $error = "Account not found or Already signed up. Please contact admin";
      }
    } catch (PDOException $e) {
      $error = "Database error or error updating password: " . $e->getMessage();
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>user sign up</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <div class="header">
    <div class="header-top">
      <img src="download (2).jpeg" alt="logo" class="logo">
  <h1>Muranga University of Technology Election Portal</h1>
  </div>

    </div>
        <h3>Enter your details to set your password</h3>
    <?php if ($error): ?>
        <div class="popup error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="popup success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form action="" method="post">
        <label for="username">Username:</label>
        <input type="text" id="username" name="username" required><br><br>

        <label for="password">Password:</label>
        <input type="password" id="password" name="password" required><br><br>

        <label for="confirm_password">Confirm Password:</label>
        <input type="password" id="confirm_password" name="confirm_password" required><br><br>

        <p>Already signed up? <a href="login.php">Click here</a href> to log in.</p>
        <input type="submit" value="Sign Up">
    </form>
</body>
</html>
