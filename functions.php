<?php
require_once 'db.php';
function getUserRole(){
  return['Admin','Returning Officer','Student'];
}

 

function createUser($username,$registration_number,$password,$email,$role,$password_set){
 global $conn;
 $hashedPassword=password_hash($password,PASSWORD_BCRYPT);
  $stmt=$conn->prepare("INSERT INTO  users (username,registration_number,password,email,role,password_set) VALUES (:username,:registration_number,:password,:email,:role,:password_set)");
  $stmt->bindValue(':username',$username);
  $stmt->bindValue(':registration_number',$registration_number);
  $stmt->bindValue(':password',$hashedPassword);
  $stmt->bindValue(':email',$email);
  $stmt->bindValue(':role',$role);
  $stmt->bindValue(':password_set', $password_set,PDO::PARAM_INT);
  $stmt->execute();
}
function userLogin($username, $password) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = :username");
    $stmt->bindValue(':username', $username);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        return $user;
    }
    return false;
}
  

function isUserCreatedbyAdmin($username) {
    global $conn;
    $stmt = $conn->prepare("SELECT password_set FROM users WHERE username = :username");
    $stmt->bindValue(':username', $username);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
     return $result && $result['password_set'] == 0;
}

function createCandidate($party,$candidate_name_president,$candidate_name_deputy,$profile_pic_president,$profile_pic_deputy){
  global $conn;
  $stmt=$conn->prepare("INSERT INTO candidates (party,candidate_name_president,candidate_name_deputy,profile_pic_president,profile_pic_deputy) VALUES (:party,:candidate_name_president,:candidate_name_deputy,:profile_pic_president,:profile_pic_deputy)");
  $stmt->bindValue(':party',$party);
  $stmt->bindValue(':candidate_name_president',$candidate_name_president);
  $stmt->bindValue(':candidate_name_deputy',$candidate_name_deputy);
  $stmt->bindValue(':profile_pic_president',$profile_pic_president);
  $stmt->bindValue(':profile_pic_deputy',$profile_pic_deputy);
  $stmt->execute();
}
function emailResultsToAllStudents($results, $totalVotes) {
    global $conn;
    $stmt = $conn->query("SELECT email FROM users WHERE role='Student'");
    $students = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $subject = "MUT Election Final Results";
    $message = "View final results at: https://yoursite.com/student_home.php";
    
    foreach ($students as $email) {
        mail($email, $subject, $message);
    }
}