
<?php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if (!empty($_SESSION['admin_id'])) {
    redirect(BASE_URL . '/admin/dashboard.php');
}

$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (empty($email) || empty($pass)) {
        $erreurs[] = "Veuillez remplir tous les champs.";
    } else {
        if (admin_login($email, $pass)) {
            
            redirect(BASE_URL . '/admin/dashboard.php');
        } else {
            $erreurs[] = "Identifiants incorrects.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="<?= BASE_URL ?>/assets/img/logo-monkapi.jpeg">
  <title>Connexion Back-Office — MonKapi Communauté</title>
  <link rel="stylesheet" href="https:">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
  <style>
   
    .admin-login-body {
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      background: linear-gradient(135deg, #001041 0%, #0A1F6B 50%, #16337A 100%);
      font-family: var(--font-body);
      padding: 20px;
      position: relative;
      overflow: hidden;
    }
    
    .admin-login-card {
      background: #ffffff;
      border: 1.5px solid var(--color-border);
      border-radius: var(--radius-xl);
      padding: 44px 40px;
      width: 100%;
      max-width: 420px;
      box-shadow: 0 32px 80px rgba(0,0,0,.3);
      position: relative;
      z-index: 10;
    }
    
    .admin-login-card__logo {
      text-align: center;
      margin-bottom: 32px;
    }
    .admin-login-card__logo img {
      height: 50px;
      border-radius: 8px;
      margin-bottom: 12px;
    }
    .admin-login-card__logo h1 {
      font-size: 20px;
      color: #001041;
      font-weight: 800;
      margin: 0;
    }
    .admin-login-card__logo small {
      display: block;
      font-size: 13px;
      color: var(--color-muted);
      font-weight: 500;
      margin-top: 4px;
    }
    .btn--full {
      width: 100%;
      display: block;
      text-align: center;
    }

   
    .bg-bubbles {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      z-index: 1;
      margin: 0;
      padding: 0;
      list-style: none;
      pointer-events: none;
    }
    
    .bg-bubbles li {
      position: absolute;
      bottom: -150px;
      width: 50px;
      height: 50px;
      background-color: rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.18);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      animation: floatUp 25s infinite linear;
    }

   
    .bg-bubbles li::after {
      content: '';
      position: absolute;
      width: 55%;
      height: 55%;
      background-image: url('<?= BASE_URL ?>/assets/img/logo-monkapi.jpeg');
      background-size: contain;
      background-position: center;
      background-repeat: no-repeat;
      opacity: 0.25;
    }

   
    .bg-bubbles li:nth-child(1) { left: 8%; width: 50px; height: 50px; animation-delay: 0s; animation-duration: 22s; }
    .bg-bubbles li:nth-child(2) { left: 22%; width: 75px; height: 75px; animation-delay: 2s; animation-duration: 26s; }
    .bg-bubbles li:nth-child(3) { left: 35%; width: 45px; height: 45px; animation-delay: 4s; animation-duration: 20s; }
    .bg-bubbles li:nth-child(4) { left: 50%; width: 65px; height: 65px; animation-delay: 0s; animation-duration: 24s; }
    .bg-bubbles li:nth-child(5) { left: 68%; width: 55px; height: 55px; animation-delay: 1s; animation-duration: 28s; }
    .bg-bubbles li:nth-child(6) { left: 82%; width: 90px; height: 90px; animation-delay: 5s; animation-duration: 32s; }
    .bg-bubbles li:nth-child(7) { left: 92%; width: 40px; height: 40px; animation-delay: 3s; animation-duration: 18s; }
    .bg-bubbles li:nth-child(8) { left: 15%; width: 60px; height: 60px; animation-delay: 7s; animation-duration: 25s; }

    @keyframes floatUp {
      0% {
        transform: translateY(0) rotate(0deg);
        opacity: 0;
      }
      10% {
        opacity: 1;
      }
      90% {
        opacity: 1;
      }
      100% {
        transform: translateY(-125vh) rotate(360deg);
        opacity: 0;
      }
    }
  </style>
</head>
<body class="admin-login-body">

  <ul class="bg-bubbles">
    <li></li>
    <li></li>
    <li></li>
    <li></li>
    <li></li>
    <li></li>
    <li></li>
    <li></li>
  </ul>
  
  <div class="admin-login-card">
    <div class="admin-login-card__logo">
    <img src="<?= BASE_URL ?>/assets/img/logo-monkapi.jpeg">
      <h1>MonKapi Communauté</h1>
      <small>Espace d'administration</small>
    </div>

    <?php if (!empty($erreurs)): ?>
      <div class="alert alert--error" style="margin-bottom: 20px;">
        <ul style="margin:0; padding-left:16px; font-size:14px;">
          <?php foreach($erreurs as $e): ?>
            <li><?= h($e) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" class="form">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      
      <div class="form__group" style="margin-bottom: 20px;">
        <label for="email" style="display:block; margin-bottom:6px; font-size:13px; font-weight:600; color:#0A1F6B;">Adresse Email</label>
        <input type="email" id="email" name="email" required autofocus style="width:100%; box-sizing:border-box;">
      </div>

      <div class="form__group" style="margin-bottom: 24px;">
        <label for="password" style="display:block; margin-bottom:6px; font-size:13px; font-weight:600; color:#0A1F6B;">Mot de passe</label>
        <input type="password" id="password" name="password" required style="width:100%; box-sizing:border-box;">
      </div>

      <button type="submit" class="btn btn--primary btn--full">
        <i class="fa-solid fa-right-to-bracket" style="margin-right: 8px;"></i> Se connecter
      </button>
    
        
        <i  style="margin-right: 8px;"></i><a href="<?= BASE_URL ?>"> Retour</a>
      
    </form>
  </div>

</body>
</html>

