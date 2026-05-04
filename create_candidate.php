<?php
session_start();
require_once 'functions.php';

// Check if user is admin
if(!isset($_SESSION['username']) || $_SESSION['role'] !== 'Admin'){
  header("Location: admin_login.php");
  exit();
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST'){
  $party = filter_input(INPUT_POST, 'party', FILTER_SANITIZE_SPECIAL_CHARS);
  $candidate_name_president = filter_input(INPUT_POST, 'candidate_name_president', FILTER_SANITIZE_SPECIAL_CHARS);
  $candidate_name_deputy = filter_input(INPUT_POST, 'candidate_name_deputy', FILTER_SANITIZE_SPECIAL_CHARS);

  // Handle file uploads
  $upload_dir = 'uploads/'; // Make sure this directory exists and is writable
  
  // Create uploads directory if it doesn't exist
  if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
  }

  $profile_pic_president = '';
  $profile_pic_deputy = '';
  
  // Validate all fields
  if(!$party || !$candidate_name_president || !$candidate_name_deputy){
    $error = "Please fill all the input boxes";
  }
  // Validate president picture upload
  elseif(!isset($_FILES['profile_pic_president']) || $_FILES['profile_pic_president']['error'] !== UPLOAD_ERR_OK){
    $error = "Please upload president profile picture";
  }
  // Validate deputy picture upload
  elseif(!isset($_FILES['profile_pic_deputy']) || $_FILES['profile_pic_deputy']['error'] !== UPLOAD_ERR_OK){
    $error = "Please upload deputy profile picture";
  }
  else {
    // Get file uploads first
    $president_file = $_FILES['profile_pic_president'];
    $deputy_file = $_FILES['profile_pic_deputy'];
    
    $president_ext = strtolower(pathinfo($president_file['name'], PATHINFO_EXTENSION));
    $deputy_ext = strtolower(pathinfo($deputy_file['name'], PATHINFO_EXTENSION));
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
    
    // Validate file extensions
    if(!in_array($president_ext, $allowed_ext)){
      $error = "President picture: Only JPG, JPEG, PNG & GIF files are allowed";
    }
    elseif(!in_array($deputy_ext, $allowed_ext)){
      $error = "Deputy picture: Only JPG, JPEG, PNG & GIF files are allowed";
    }
    else {
      // Check if candidate already exists
      global $conn;
      $stmt = $conn->prepare("SELECT * FROM candidates WHERE party=:party OR candidate_name_president=:candidate_name_president OR candidate_name_deputy=:candidate_name_deputy");
      $stmt->bindValue(':party', $party);
      $stmt->bindValue(':candidate_name_president', $candidate_name_president);
      $stmt->bindValue(':candidate_name_deputy', $candidate_name_deputy);
      $stmt->execute();
      $candidateExists = $stmt->fetch(PDO::FETCH_ASSOC);

      if($candidateExists){
        $error = "Party or Candidate names already exist";
      } else {
        // Generate unique filenames
        $president_filename = uniqid('president_', true) . '.' . $president_ext;
        $deputy_filename = uniqid('deputy_', true) . '.' . $deputy_ext;
        
        $president_path = $upload_dir . $president_filename;
        $deputy_path = $upload_dir . $deputy_filename;
        
        // Move uploaded files
        if(move_uploaded_file($president_file['tmp_name'], $president_path)){
          if(move_uploaded_file($deputy_file['tmp_name'], $deputy_path)){
            // Save to database
            createCandidate($party, $candidate_name_president, $candidate_name_deputy, $president_path, $deputy_path);
            $success = "New candidate successfully created";
          } else {
            $error = "Failed to upload deputy profile picture";
            // Clean up president picture if deputy upload fails
            if(file_exists($president_path)){
              unlink($president_path);
            }
          }
        } else {
          $error = "Failed to upload president profile picture";
        }
      }
    }
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Candidate</title>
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
    <div class="popup error" >
      <?php echo $error; ?>
    </div>
  <?php endif; ?>
  
  <?php if($success): ?>
    <div class="popup success">
      <?php echo $success; ?>
    </div>
  <?php endif; ?>
  

  <form method="post" enctype="multipart/form-data">
    <label for="party">Party:</label>
    <input type="text" id="party" name="party" required><br><br>
    
    <label for="candidate_name_president">President Name:</label>
    <input type="text" id="candidate_name_president" name="candidate_name_president" required><br><br>

    <label for="candidate_name_deputy">Deputy President Name:</label>
    <input type="text" id="candidate_name_deputy" name="candidate_name_deputy" required><br><br>

    <label for="profile_pic_president">President Profile Picture:</label>
    <input type="file" id="profile_pic_president" name="profile_pic_president" accept="image/*" required><br><br>

    <label for="profile_pic_deputy">Deputy President Profile Picture:</label>
    <input type="file" id="profile_pic_deputy" name="profile_pic_deputy" accept="image/*" required><br><br>
    
    <input type="submit" value="Create Candidate">
  </form>
  </div>
</body>
</html>