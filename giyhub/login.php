<?php
session_start();
require_once 'includes/db_connect.php';

$error_msg = '';
$success_msg = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error_msg = "Por favor, preencha todos os campos.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, name, password_hash, level, avatar_url FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                // Login realizado com sucesso
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_level'] = $user['level'];
                $_SESSION['user_avatar'] = $user['avatar_url'];
                
                $success_msg = "Login realizado com sucesso! Redirecionando...";
                header("refresh:1;url=dashboard.php");
            } else {
                $error_msg = "E-mail ou senha incorretos.";
            }
        } catch (PDOException $e) {
            $error_msg = "Erro no sistema: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - HarmoniApp</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <div class="container">
        <div class="music-note note1">♪</div>
        <div class="music-note note2">♫</div>
        <div class="music-note note3">♬</div>
        
        <div class="header">
            <div class="logo">HarmoniApp</div>
            <div class="tagline">Sua jornada musical continua aqui</div>
        </div>
        
        <div class="form-container">
            <div class="welcome-text">
                <h2>Bem-vindo de volta!</h2>
                <p>Entre na sua conta para continuar ouvindo</p>
            </div>
            
            <?php if (!empty($success_msg)): ?>
                <div class="success-message" style="display: block;"><?php echo $success_msg; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($error_msg)): ?>
                <div class="error-message" style="display: block; margin-bottom: 15px; color: #e74c3c; text-align: center;"><?php echo $error_msg; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="login.php">
                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" placeholder="seu@email.com" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Senha</label>
                    <input type="password" id="password" name="password" placeholder="Digite sua senha" required>
                    <button type="button" class="password-toggle" id="togglePassword">Mostrar</button>
                </div>
                
                <div class="remember-forgot">
                    <label class="remember-me">
                        <input type="checkbox" id="rememberMe" name="remember">
                        Lembrar de mim
                    </label>
                    <a href="#" class="forgot-password">Esqueceu a senha?</a>
                </div>
                
                <button type="submit" class="submit-btn">Entrar</button>
            </form>
            
            <div class="signup-link">
                Não tem uma conta? <a href="cadastro.php">Cadastre-se</a>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            
            togglePassword.addEventListener('click', function() {
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    togglePassword.textContent = 'Ocultar';
                } else {
                    passwordInput.type = 'password';
                    togglePassword.textContent = 'Mostrar';
                }
            });
        });
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</body>
</html>