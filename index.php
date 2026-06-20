<?php
session_start();
require_once 'config/database.php';
$error = '';

if ($_SERVER['REQUEST_METHOD']=='POST') {
    $u = $_POST['username'];
    $p = $_POST['password'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE username=? AND password=? AND status='Aktif'");
    $stmt->bind_param("ss", $u, $p);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows==1) {
        $user = $res->fetch_assoc();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['role']    = $user['role'];
        $_SESSION['pit']     = $user['pit'];

        $stmt2 = $conn->prepare("INSERT INTO audit_trail (timestamp_log, aktivitas, id_user, detail_aktivitas, ip_address, perangkat) VALUES (NOW(), 'Login', ?, 'Login berhasil', ?, ?)");
        $ip = $_SERVER['REMOTE_ADDR'];
        $dev = $_SERVER['HTTP_USER_AGENT'];
        $stmt2->bind_param("iss", $user['id'], $ip, $dev);
        $stmt2->execute();

        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Username atau Password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login SIM-PIT - AHASS 98 MOTOR</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: linear-gradient(135deg, #ffffff 0%, #ff7777 50%, #ff5555 100%);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    
    .login-container {
        background: white;
        border-radius: 20px;
        box-shadow: 0 20px 60px rgba(204, 0, 0, 0.3);
        overflow: hidden;
        max-width: 420px;
        width: 100%;
    }
    
    .login-header {
        background: linear-gradient(135deg, #cc0000 0%, #ff0000 100%);
        color: white;
        padding: 35px 30px;
        text-align: center;
    }
    
    .logo-container {
        margin: 0 auto 15px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .logo-container img {
        width: 150px;
        height: auto;
        max-height: 150px;
        object-fit: contain;
        filter: drop-shadow(0 4px 8px rgba(0,0,0,0.3));
    }
    
    .login-header h1 { font-size: 26px; font-weight: 700; margin-bottom: 5px; letter-spacing: 1px; }
    .login-header p { font-size: 13px; opacity: 0.95; margin-bottom: 3px; }
    .login-header .bengkel-info { font-size: 12px; opacity: 0.9; font-weight: 600; }
    
    .login-body { padding: 35px 30px; }
    
    .input-group { margin-bottom: 20px; }
    
    .input-group-text {
        background: #fff5f5; border: 2px solid #ffcccc; border-right: none;
        color: #cc0000; font-size: 16px; padding-left: 15px;
    }
    
    .form-control {
        border: 2px solid #ffcccc; border-left: none;
        padding: 12px 15px; font-size: 14px; transition: all 0.3s;
    }
    
    .form-control:focus { border-color: #cc0000; box-shadow: 0 0 0 3px rgba(204, 0, 0, 0.1); }
    .input-group:focus-within .input-group-text { border-color: #cc0000; background: #ffe6e6; }
    
    .form-check-input { width: 18px; height: 18px; cursor: pointer; accent-color: #cc0000; }
    .form-check-label { font-size: 14px; color: #666; cursor: pointer; }
    
    .btn-login {
        background: linear-gradient(135deg, #cc0000 0%, #ff0000 100%);
        border: none; color: white; padding: 14px; font-size: 16px; font-weight: 600;
        border-radius: 10px; width: 100%; margin-top: 10px; transition: all 0.3s;
        box-shadow: 0 4px 15px rgba(204, 0, 0, 0.4);
    }
    .btn-login:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(204, 0, 0, 0.5); }
    
    .alert-danger {
        border-radius: 10px; font-size: 14px; padding: 12px 15px;
        margin-bottom: 20px; border: none; background: #fee2e2; color: #cc0000; font-weight: 500;
    }
    
    .login-footer {
        text-align: center;
        padding: 15px 20px;
        background: #fafafa;
        border-top: 1px solid #ffe6e6;
        color: #888;
        font-size: 11px;
    }
    .login-footer strong { color: #cc0000; }
</style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="logo-container">
                <img src="assets/images/logo-ahass.png" alt="Logo AHASS">
            </div>
            <h1>SISTEM SIM-PIT</h1>
            <p>Sistem Informasi Monitoring Proaktif Inventaris Tools</p>
            <div class="bengkel-info">AHASS 98 MOTOR</div>
        </div>
        
        <div class="login-body">
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle me-2"></i><?= $error ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" name="username" class="form-control" placeholder="Username" required autofocus>
                </div>
                
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="Password" required>
                </div>
                
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" id="remember" name="remember">
                    <label class="form-check-label" for="remember">Ingat Saya</label>
                </div>
                
                <button type="submit" class="btn btn-login">
                    <i class="bi bi-box-arrow-in-right me-2"></i>MASUK KE SISTEM
                </button>
            </form>
        </div>
        
        <div class="login-footer">
            &copy; <?= date('Y') ?> <strong>AHASS 98 MOTOR</strong>. All Rights Reserved.
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>