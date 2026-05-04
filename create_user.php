<?php
session_start();
require_once 'functions.php';

if(!isset($_SESSION['username']) || $_SESSION['role']!=='Admin'){
  header("Location: admin_login.php");  
  exit();
}
$error='';
$success='';

if($_SERVER['REQUEST_METHOD']=='POST'){
  $username=filter_input(INPUT_POST,'username',FILTER_SANITIZE_SPECIAL_CHARS);
  $registration_number=filter_input(INPUT_POST,'registration_number',FILTER_SANITIZE_SPECIAL_CHARS);
  $password=filter_input(INPUT_POST,'password',FILTER_SANITIZE_SPECIAL_CHARS);
  $email=filter_input(INPUT_POST,'email',FILTER_SANITIZE_EMAIL);
  $role=filter_input(INPUT_POST,'role',FILTER_SANITIZE_FULL_SPECIAL_CHARS);

  if(!$username || !$registration_number || !$password || !$email || !$role){
    echo "Please fill all the input boxes";
  }
  else{
    global $conn;
    $stmt=$conn->prepare("SELECT * FROM users WHERE username=:username OR registration_number=:registration_number");
    $stmt->bindValue(':username',$username);
    $stmt->bindValue(':registration_number',$registration_number);
    $stmt->execute();
    $userexists=$stmt->fetch(PDO::FETCH_ASSOC);

    if($userexists){
      $error="Username or Registration number already exists";
    }else{
      createUser($username,$registration_number,$password,$email,$role,0);
      $success="New user successfully created";
    }
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Creation</title>
  <link rel="stylesheet" href="styles.css?=v=<?php echo time(); ?>">
</head>
<body>

  <div class="header">
    <div class="header-top">
      <img src="download (2).jpeg" alt="logo" class="logo">
  <h1>Muranga University of Technology Election Portal</h1>
  
  </div>
    </div>
    <?php include 'admin_nav.php';?>
     
    <div class="content">
      <?php if($error): ?>
      <div class="popup error"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if($success): ?>
      <div class="popup success"><?php echo $success; ?></div>
    <?php endif; ?>
  <p style="text-align: center;">Please enter details of the new user to the following form</p>
   
  <form method="post">
    <label for="username">Username</label>
    <input type="text" name="username" id="username" required>
    <label for="registration_number">Registration Number</label>
    <input type="text" name="registration_number" id="registration_number" required>
    <label for="password">Temporary Password</label>
    <input type="password" name="password" id="password" required>
    <label for="email">Email</label>
    <input type="email" name="email" id="email" required>
    <label for="role">Role</label>
     <select name="role" id="role" required>
      <option value="Student">Student</option>
      <option value="Admin">Admin</option>
      <option value="Returning officer">Returning Officer</option>
    </select><br><br>
    <input type="submit" value="Create User">
  </form>
  </div>
</body>
</html>