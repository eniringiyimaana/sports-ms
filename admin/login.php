<?php
session_start();
if($_SERVER['REQUEST_METHOD']==='POST'){
  require '../includes/db.php';
  $stmt=$pdo->prepare("SELECT * FROM admins WHERE username=?");
  $stmt->execute([$_POST['user']]);
  $u=$stmt->fetch();
  if($u && password_verify($_POST['pwd'],$u['pwd_hash'])){
    $_SESSION['admin']=true;
    header('Location: dashboard.php');exit;
  }else $error="Invalid login credentials";
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Sports MS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="login-body">
<div class="login-container">
    <div class="login-card">
        <div class="login-header">
            <h1>Sports Management System</h1>
            <p>Administrator Login</p>
        </div>
        
        <form method="post" class="login-form">
            <?php if(isset($error)): ?>
                <div class="alert alert-error">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="user" placeholder="Enter your username" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="pwd" placeholder="Enter your password" required>
            </div>
            
            <button type="submit" class="btn btn-login">Sign In</button>
        </form>
        
        <div class="login-footer">
            <p>&copy; <?=date('Y')?> Sports Management System</p>
        </div>
    </div>
</div>
</body>
</html>