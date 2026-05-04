<?php
session_start();
require_once 'functions.php';

$error='';
$success='';

if($_SERVER['REQUEST_METHOD']=='POST'){
  $username=filter_input(INPUT_POST,'username',FILTER_SANITIZE_SPECIAL_CHARS);
  $password=filter_input(INPUT_POST,'password',FILTER_SANITIZE_SPECIAL_CHARS);
  $role=filter_input(INPUT_POST,'role',FILTER_SANITIZE_SPECIAL_CHARS);

  $user=userLogin($username,$password);

    if($user){
    $_SESSION['username']=$user['username'];
    $_SESSION['password']=$user['password'];
    $_SESSION['role']=$user['role'];

    if($user['role'] === 'Admin') {
      header("Location: admin_home.php");
      exit();
    } elseif(trim($user['role']) === 'Returning Officer') {
      header("Location: SignUp.php");
      exit();
    } elseif($user['role'] === 'Student') {
      header("Location: student_home.php");
      exit();
    } else {
      $error = "Something went wrong.";
    }
  } 
  else{
    $error= "Password Invalid";
  }
}
 


?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin-Panel</title>
  <link rel="stylesheet" href="styles.css? v=<?php time () ?>">
</head>
<body>
  <div class="header">
    <div class="header-top">
      <img src="download (2).jpeg" alt="logo" class="logo">
  <h1>Muranga University of Technology Election Portal</h1>
  </div>
    </div>
         <?php if($error): ?>
      <div class="popup error"><?php echo $error; ?></div>
      <?php endif; ?>
      <?php if($success): ?>
      <div class="popup success"><?php echo $success; ?></div>
      <?php endif; ?>
  <form method="post">

    <label for="username">Username:</label> 
    <input type="text" id="username" name="username" required><br><br>
    <label for="password">Password:</label> 
    <input type="password" id="password" name="password" required><br><br>
    <input type="submit" value="Login">
     
  </form>
</body>
</html>