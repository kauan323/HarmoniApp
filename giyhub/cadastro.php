<?php
require_once 'includes/db_connect.php';

$error_msg = '';
$success_msg = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($name) || empty($email) || empty($password)) {
        $error_msg = "Por favor, preencha todos os campos.";
    } elseif (strlen($password) < 6) {
        $error_msg = "A senha deve ter pelo menos 6 caracteres.";
    } else {
        try {
            // Verificar se o e-mail já existe
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                $error_msg = "Este e-mail já está cadastrado.";
            } else {
                // Criptografar senha
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                
                // Inserir usuário
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)");
                if ($stmt->execute([$name, $email, $password_hash])) {
                    $success_msg = "Cadastro realizado com sucesso! Redirecionando...";
                    header("refresh:2;url=login.php");
                } else {
                    $error_msg = "Erro ao cadastrar. Tente novamente.";
                }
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
    <title>Cadastro - HarmoniApp</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <div class="container">
        <div class="music-note note1">♪</div>
        <div class="music-note note2">♫</div>
        <div class="music-note note3">♬</div>
        
        <div class="header">
            <div class="logo">HarmoniApp</div>
            <div class="tagline">Sua jornada musical começa aqui</div>
        </div>
        
        <div class="form-container">
            <?php if (!empty($success_msg)): ?>
                <div class="success-message" style="display: block;"><?php echo $success_msg; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($error_msg)): ?>
                <div class="error-message" style="display: block; margin-bottom: 15px; color: #e74c3c; text-align: center;"><?php echo $error_msg; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="cadastro.php">
                <div class="form-group">
                    <label for="name">Nome Completo</label>
                    <input type="text" id="name" name="name" placeholder="Seu Nome" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" placeholder="seu@email.com" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Senha</label>
                    <input type="password" id="password" name="password" placeholder="Crie uma senha segura" required>
                    <button type="button" class="password-toggle" id="togglePassword">Mostrar</button>
                </div>
                
                <button type="submit" class="submit-btn">Criar conta</button>
            </form>
            
            <div class="login-link">
                Já tem uma conta? <a href="login.php">Faça login</a>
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