<?php 
require 'db.php';
if(isset($_SESSION['uid'])) header("Location: index.php");

$email_value = '';
if(isset($_POST['login'])){
    csrf_check();
    $email = trim($_POST['email']);
    $email_value = $email;
    $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if($user && password_verify($_POST['pass'], $user['password'])){
        $_SESSION['uid'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        header("Location: index.php");
    } else {
        alert("❌ Incorrect Password! Please try again.", "error");
    }
}

if(isset($_POST['register'])){
    csrf_check();
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $pass = $_POST['pass'];
    
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        alert("❌ Invalid email format! Use: user@example.com", "error");
    }
    elseif(strlen($pass) < 4){
        alert("❌ Password must be at least 4 characters", "error");
    }
    else{
        // ONE EMAIL ONE ACCOUNT - CHECK FIRST
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();
        
        if($check->num_rows > 0){
            alert("⚠️ This email is already registered! Please sign in.", "warning");
        } else {
            $pass = password_hash($pass, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("INSERT INTO users (name,email,password) VALUES (?,?,?)");
            $stmt->bind_param("sss", $name, $email, $pass);
            if($stmt->execute()) {
                alert("✅ Account Created Successfully! Please sign in", "success");
            } else {
                alert("❌ Error: Something went wrong", "error");
            }
        }
    }
}
?>
<!doctype html>
<html data-bs-theme="<?=$_SESSION['theme'] ?? 'light'?>">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<title>Expense Management System - Login</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');
body{
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height:100vh;
    font-family: 'Inter', sans-serif;
    position: relative;
    overflow-x: hidden;
}
/* Animated floating bubbles */
body::before, body::after{
    content: '';
    position: absolute;
    width: 300px; height: 300px;
    background: rgba(255,255,255,0.1);
    border-radius: 50%;
    animation: float 6s ease-in-out infinite;
    z-index: 0;
}
body::before{ top: 10%; left: 10%; animation-delay: 0s; }
body::after{ bottom: 10%; right: 10%; animation-delay: 3s; }
@keyframes float {
    0%, 100% { transform: translateY(0px) scale(1); }
    50% { transform: translateY(-20px) scale(1.1); }
}
.glass-card{
    backdrop-filter: blur(25px); 
    background: rgba(255,255,255,0.15); 
    border: 1px solid rgba(255,255,255,0.3); 
    box-shadow: 0 25px 45px rgba(0,0,0,0.2);
    position: relative;
    z-index: 1;
}
[data-bs-theme="dark"].glass-card{background: rgba(0,0,0,0.4)}
.form-control{
    background: rgba(255,255,255,0.9); 
    border: 2px solid transparent;
    transition: all 0.3s;
}
.form-control:focus{
    background: #fff; 
    border-color: #667eea;
    box-shadow: 0 0 0 0.25rem rgba(102,126,234,.3);
    transform: translateY(-2px);
}
.btn-gradient{
    background: linear-gradient(45deg, #667eea, #764ba2); 
    border:none; 
    transition: all 0.3s;
    font-weight: 600;
}
.btn-gradient:hover{
    transform: translateY(-3px); 
    box-shadow: 0 10px 25px rgba(102,126,234,0.5);
}
.btn-success{
    background: linear-gradient(45deg, #11998e, #38ef7d);
    border: none;
    font-weight: 600;
    transition: all 0.3s;
}
.btn-success:hover{
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(56,239,125,0.4);
}
.nav-pills .nav-link{
    transition: all 0.3s;
    font-weight: 600;
}
.nav-pills .nav-link.active{
    background: rgba(255,255,255,0.3);
    backdrop-filter: blur(10px);
    transform: scale(1.05);
}
</style>
</head>
<body>
<div class="container">
<div class="row justify-content-center align-items-center" style="min-height:100vh">
<div class="col-md-7 col-lg-6">
<div class="glass-card rounded-4 shadow-lg p-4 animate__animated animate__fadeInUp">
<div class="text-center mb-4">
  <div class="mb-3"><i class="fa fa-wallet fa-4x text-white animate__animated animate__pulse animate__infinite"></i></div>
  <h3 class="fw-bold text-white text-nowrap">Expense Management System</h3>
  <p class="text-white-50 small">Smart Financial Management System</p>
</div>
<?php if(isset($_SESSION['msg'])){ echo $_SESSION['msg']; unset($_SESSION['msg']); }?>
<ul class="nav nav-pills nav-justified mb-4 bg-white bg-opacity-10 rounded-3 p-1">
  <li class="nav-item"><a class="nav-link active text-white" data-bs-toggle="pill" href="#login"><i class="fa fa-sign-in-alt"></i> Sign In</a></li>
  <li class="nav-item"><a class="nav-link text-white" data-bs-toggle="pill" href="#reg"><i class="fa fa-user-plus"></i> Sign Up</a></li>
</ul>
<div class="tab-content">
  <div class="tab-pane fade show active" id="login">
    <form method="POST">
      <input type="hidden" name="csrf" value="<?=$_SESSION['csrf'] ?? ''?>">
      <div class="form-floating mb-3">
        <input name="email" type="email" class="form-control" placeholder="Email" value="<?=htmlspecialchars($email_value)?>" required autofocus>
        <label><i class="fa fa-envelope"></i> Email Address</label>
      </div>
      <div class="form-floating mb-4">
        <input name="pass" type="password" class="form-control" placeholder="Password" required>
        <label><i class="fa fa-lock"></i> Password</label>
      </div>
      <button name="login" class="btn btn-gradient btn-lg w-100 text-white">
        Sign In <i class="fa fa-arrow-right ms-2"></i>
      </button>
    </form>
  </div>
  <div class="tab-pane fade" id="reg">
    <form method="POST">
      <input type="hidden" name="csrf" value="<?=$_SESSION['csrf'] ?? ''?>">
      <div class="form-floating mb-3">
        <input name="name" class="form-control" placeholder="Name" required>
        <label><i class="fa fa-user"></i> Full Name</label>
      </div>
      <div class="form-floating mb-3">
        <input name="email" type="email" class="form-control" placeholder="Email" required>
        <label><i class="fa fa-envelope"></i> Email Address</label>
      </div>
      <div class="form-floating mb-4">
        <input name="pass" type="password" class="form-control" placeholder="Password" required minlength="4">
        <label><i class="fa fa-lock"></i> Password (4+ characters)</label>
      </div>
      <button name="register" class="btn btn-success btn-lg w-100 text-white">
        Create Account <i class="fa fa-check ms-2"></i>
      </button>
    </form>
  </div>
</div>
</div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>