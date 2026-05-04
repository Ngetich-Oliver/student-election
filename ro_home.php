<?php
session_start();
require_once 'functions.php'
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>returning officer Home</title>
</head>
<body>
  <div class="header">
    <div class="header-top">
      <img src="download (2).jpeg" alt="logo" class="logo">
  <h1>Muranga University of Technology Election Portal</h1>
  </div>
    </div>
    <?php include 'ro_nav.html';?>
    <div class="content">
 <p>Welcome <span><?php echo htmlspecialchars($_SESSION['username']);?></span></p>
 </div>
</body>
</html>