<?php
//     require_once '../config/config.php';

//   class CRUDstaff extends Database{
//       public function createStaff($fullname, $username, $password, $c_password,$role){
//         if (empty($username) || empty($password) || empty($role) || empty($fullname) || empty($c_password)) {
//             $_SESSION['error'] = 'Please fill in the form';
//             header("Location: ../admin/create-staff.php");
//             return false;
//         }
//             $checkStaff = $this->conn->prepare("SELECT COUNT(*) FROM staffs WHERE username = ?");
//             $checkStaff->execute([$username]);
//                if($checkStaff->fetchColumn() > 0) {
//                $_SESSION['error'] = "This username is already taken.";
//                 header("Location: ../admin/create-staff.php");
//                 return false;
    
//                } if($password !== $c_password) {
//                 $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
//                 try {
//                     $stmt = $this->conn->prepare("INSERT INTO staffs(fullname, username, password, role) VALUES (?, ?, ?, ?)");
//                     $result = $stmt->execute([$fullname, $username, $hashedPassword, $role]);
//                         if ($result){
//                             $_SESSION['success'] = "Staff created successfully.";
//                             header("Location: ../admin/create-staff.php");
//                             return true;
//                         } else {
//                             $_SESSION['error'] = "Something went wrong, please try again.";
//                             header("Location: ../admin/create-staff.php");
//                             return false;
//                         }
//                     } catch (PDOException $e){

//                     die("Database Error: " . $e->getMessage());
//                     //  เปิดตอนใช้จริง
//                     // $_SESSION['error'] = "Something went wrong, please try again.";
//                     // header("Location: ../admin/create-room.php");
//                     // echo "Error: " . $e->getMessage();
//                         }
//             } else {
//                 $_SESSION['error'] = "Passwords do not match, please try again.";
//                 header("Location: ../admin/create-staff.php");
//                 exit();
//             } 
//       }
//   } 

?>

