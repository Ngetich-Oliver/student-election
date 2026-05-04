<?php
session_start();


 if($_SERVER['REQUEST_METHOD']=='POST'){
  require 'functions.php';
  $username=filter_input(INPUT_POST,'username',FILTER_SANITIZE_SPECIAL_CHARS);
  $password=filter_input(INPUT_POST,'password',FILTER_SANITIZE_SPECIAL_CHARS);

  $user=userLogin($username,$password);
    if($user){
    $_SESSION['username']=$user['username'];
    $_SESSION['password']=$user['password'];
    $_SESSION['role']=$user['role'];
    $_SESSION['user_id']=$user['id'];

    if($user['role']==='Admin'){
      header("Location:admin_home.php");
      exit();
    }elseif($user['role']==='Returning Officer'){
      header("Location:ro_home.php");
      exit();
    }elseif($user['role']=='Student'){
      header("Location:student_home.php");
      exit();
    }else{
      echo "Something went wrong.Please contact admin";
    }
  } 
  else{
    echo "Invalid username or password. Please try again.";
  }
}
 
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>login page</title>
  <link rel="stylesheet" href="styles.css?v=<?php echo time();?>">
</head>
<body>
  <div class="header">
    <div class="header-top">
      <img src="download (2).jpeg" alt="logo" class="logo">
  <h1>Muranga University of Technology Election Portal</h1>
  </div>

</div>
  <form method="post">
    <label for="username"> Full Name:</label>
    <input type="text" id="username" name="username" autocomplete="given-name"><br><br>
    <label for="password">Password:</label>
    <input type="password" id="password" name="password" required><br><br>
    <input type="submit" value="Login">
   
    <p>Dont have an account yet ? Please <a href="signUp.php">sign up</a> here.</p>

  </form>
</body>
</html>