<?php
require_once 'config/db.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];
            header('Location: index.php');
            exit;
        } else {
            $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
        }
    } else {
        $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>เข้าสู่ระบบ | GOLD SHOP MANAGEMENT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height:100vh;padding:1rem;">

<div class="kpi-card p-4 p-md-5 text-center fade-in" style="max-width: 460px; width: 100%; border-width: 2px;">
    <div class="mb-5">
        <div class="d-inline-flex p-3 rounded-4 mb-3" style="background:var(--gold-light); border: 1px solid var(--border-gold-glow);">
            <i class="fas fa-gem text-gold fs-1 shadow-gold"></i>
        </div>
        <h2 class="fw-bold text-white mb-1 tracking-tight">GOLD SHOP <span class="text-gold">SYSTEM</span></h2>
        <p class="text-muted small">ระบบบริหารจัดการร้านทองและงานจำนำครบวงจร</p>
    </div>

    <?php if($error): ?>
        <div class="alert alert-danger bg-danger bg-opacity-10 border-0 text-danger small py-3 rounded-3 mb-4">
            <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="text-start">
        <div class="mb-4">
            <label class="form-label text-white small fw-bold opacity-75">ชื่อผู้ใช้งาน</label>
            <div class="input-group">
                <span class="input-group-text border-0 text-gold" style="background: rgba(0,0,0,0.3);"><i class="fas fa-user-circle fs-5"></i></span>
                <input type="text" class="form-control form-control-lg border-0" name="username" placeholder="ระบุชื่อผู้ใช้..." required autofocus style="background: rgba(0,0,0,0.3) !important;">
            </div>
        </div>
        <div class="mb-5">
            <label class="form-label text-white small fw-bold opacity-75">รหัสผ่าน</label>
            <div class="input-group">
                <span class="input-group-text border-0 text-gold" style="background: rgba(0,0,0,0.3);"><i class="fas fa-lock fs-5"></i></span>
                <input type="password" class="form-control form-control-lg border-0" name="password" placeholder="ระบุรหัสผ่าน..." required style="background: rgba(0,0,0,0.3) !important;">
            </div>
        </div>
        
        <button type="submit" class="btn btn-gold w-100 py-3 rounded-3 fw-bold shadow-lg fs-5">
            เข้าสู่ระบบทันที <i class="fas fa-sign-in-alt ms-2"></i>
        </button>
        
        <div class="mt-4 pt-3 border-top border-secondary border-opacity-25">
            <p class="text-muted mb-3 small fw-bold text-uppercase tracking-wider opacity-75 text-center">ทดสอบระบบด่วน (Demo)</p>
            <div class="d-flex gap-2 justify-content-center">
                <button type="button" class="btn btn-outline-light btn-sm rounded-pill px-3 py-1 border-opacity-50" onclick="document.querySelector('input[name=username]').value='admin'; document.querySelector('input[name=password]').value='123456';">
                    <i class="fas fa-user-shield me-1 text-gold"></i> ผู้ดูเเลระบบ
                </button>
                <button type="button" class="btn btn-outline-light btn-sm rounded-pill px-3 py-1 border-opacity-50" onclick="document.querySelector('input[name=username]').value='staff'; document.querySelector('input[name=password]').value='123456';">
                    <i class="fas fa-user me-1 text-info"></i> พนักงาน
                </button>
            </div>
        </div>
    </form>
</div>

<style>
    .shadow-gold { filter: drop-shadow(0 0 12px rgba(226, 192, 99, 0.6)); }
    .input-group-text { border-right: none !important; border-top-left-radius: var(--radius-sm) !important; border-bottom-left-radius: var(--radius-sm) !important; }
    .form-control { border-top-right-radius: var(--radius-sm) !important; border-bottom-right-radius: var(--radius-sm) !important; }
</style>

</body>
</html>
