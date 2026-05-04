<?php
session_start();
require_once 'functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>admin home</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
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
    <div class="welcome-banner">
 <p>Welcome <strong><?php echo htmlspecialchars($_SESSION['username']);?></p></strong>
 </div>
  </div>
</body>
</html>