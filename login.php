<?php
// ============================================================
//  NOKomputer Pro - Login
// ============================================================
require_once __DIR__ . '/config/functions.php';
sessionStart();

if (isLoggedIn()) {
    redirect(APP_URL . '/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(post('email'));
    $senha = post('senha');

    if ($email && $senha) {
        $db   = getDB();
        $stmt = $db->prepare('SELECT * FROM usuarios WHERE email = ? AND ativo = 1 LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($senha, $user['senha_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']       = $user['id'];
            $_SESSION['user_nome']     = $user['nome'];
            $_SESSION['user_email']    = $user['email'];
            $_SESSION['user_tipo']     = $user['tipo'];
            $_SESSION['user_setor_id'] = $user['setor_id'];
            $_SESSION['last_activity'] = time();
            redirect(APP_URL . '/index.php');
        } else {
            $error = 'E-mail ou senha inválidos.';
        }
    } else {
        $error = 'Preencha e-mail e senha.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= APP_NAME ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body class="login-body">

<div class="login-wrapper">
    <!-- Cartão de login -->
    <div class="login-form-panel">
        <div class="login-form-box">
            <div class="login-header">
                <div class="login-logo">
                    <!--<i class="fas fa-desktop"></i>-->
                    <img src="./assets/img/header-logo.png" alt="">
                </div>
                <h1><?= APP_NAME ?></h1>
            </div>

            <p class="login-subtitle">Acesso ao sistema</p>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-times-circle"></i> <?= h($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> E-mail</label>
                    <input type="email" id="email" name="email"
                           value="<?= h(post('email')) ?>"
                           placeholder="seu@email.com" required autofocus>
                </div>
                <div class="form-group">
                    <label for="senha"><i class="fas fa-lock"></i> Senha</label>
                    <div class="input-with-icon">
                        <input type="password" id="senha" name="senha"
                               placeholder="••••••••" required>
                        <button type="button" class="toggle-pass" onclick="toggleSenha()">
                            <i class="fas fa-eye" id="eye-icon"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Entrar
                </button>
            </form>

            <div class="login-demo">
                <p><strong>Acesso demo:</strong></p>
                <div class="demo-buttons">
                    <button class="demo-btn" onclick="fillLogin('admin@nokomputer.com','password')">
                        <i class="fas fa-user-shield"></i> Admin
                    </button>
                    <button class="demo-btn" onclick="fillLogin('carlos@nokomputer.com','password')">
                        <i class="fas fa-user-cog"></i> Técnico
                    </button>
                    <button class="demo-btn" onclick="fillLogin('maria@nokomputer.com','password')">
                        <i class="fas fa-user"></i> Usuário
                    </button>
                </div>
                <p class="demo-note">Senha para todos: <code>password</code></p>
            </div>
        </div>
    </div>
</div>

<script>
function fillLogin(email, senha) {
    document.getElementById('email').value = email;
    document.getElementById('senha').value = senha;
}
function toggleSenha() {
    const inp = document.getElementById('senha');
    const ico = document.getElementById('eye-icon');
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.classList.replace('fa-eye','fa-eye-slash');
    } else {
        inp.type = 'password';
        ico.classList.replace('fa-eye-slash','fa-eye');
    }
}
</script>
</body>
</html>