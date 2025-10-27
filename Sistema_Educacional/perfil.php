<?php
require_once 'config.php';
requireLogin();

$db = Database::getInstance()->getConnection();
$userId = getUserId();
$userType = getUserType();
$themeColor = getThemeColor($userType);

$success = '';
$error = '';

// Buscar dados do utilizador
$stmt = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Processar atualização de perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        
        if ($_POST['action'] === 'update_profile') {
            $bio = sanitize($_POST['bio'] ?? '');
            
            // Upload de foto de perfil
            $fotoPath = $user['foto_perfil'];
            if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                $fileType = $_FILES['foto_perfil']['type'];
                
                if (in_array($fileType, $allowedTypes)) {
                    $extension = pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION);
                    $filename = 'perfil_' . $userId . '_' . time() . '.' . $extension;
                    $uploadPath = UPLOAD_PATH . 'fotos/' . $filename;
                    
                    if (move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $uploadPath)) {
                        // Remover foto antiga se existir
                        if ($user['foto_perfil'] && file_exists(UPLOAD_PATH . 'fotos/' . $user['foto_perfil'])) {
                            unlink(UPLOAD_PATH . 'fotos/' . $user['foto_perfil']);
                        }
                        $fotoPath = $filename;
                    }
                }
            }
            
            try {
                $stmt = $db->prepare("UPDATE usuarios SET bio = ?, foto_perfil = ? WHERE id = ?");
                $stmt->execute([$bio, $fotoPath, $userId]);
                $success = 'Perfil atualizado com sucesso!';
                
                // Recarregar dados
                $stmt = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch();
            } catch (PDOException $e) {
                $error = 'Erro ao atualizar perfil.';
            }
        }
        
        elseif ($_POST['action'] === 'change_password') {
            $senhaAtual = $_POST['senha_atual'] ?? '';
            $novaSenha = $_POST['nova_senha'] ?? '';
            $confirmarSenha = $_POST['confirmar_senha'] ?? '';
            
            if (empty($senhaAtual) || empty($novaSenha) || empty($confirmarSenha)) {
                $error = 'Por favor, preencha todos os campos de senha.';
            } elseif ($novaSenha !== $confirmarSenha) {
                $error = 'A nova senha e a confirmação não coincidem.';
            } elseif (strlen($novaSenha) < 6) {
                $error = 'A nova senha deve ter pelo menos 6 caracteres.';
            } elseif (!password_verify($senhaAtual, $user['senha'])) {
                $error = 'Senha atual incorreta.';
            } else {
                try {
                    $hashedPassword = password_hash($novaSenha, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
                    $stmt->execute([$hashedPassword, $userId]);
                    $success = 'Senha alterada com sucesso!';
                } catch (PDOException $e) {
                    $error = 'Erro ao alterar senha.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - <?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f6fa;
            min-height: 100vh;
        }
        
        .navbar {
            background: <?php echo $themeColor; ?>;
            color: white;
            padding: 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .navbar-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
        }
        
        .navbar-brand {
            font-size: 20px;
            font-weight: bold;
        }
        
        .btn-back {
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .btn-back:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .profile-header {
            background: white;
            border-radius: 15px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 30px;
        }
        
        .profile-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid <?php echo $themeColor; ?>;
        }
        
        .profile-photo-placeholder {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: <?php echo $themeColor; ?>;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 60px;
            font-weight: bold;
        }
        
        .profile-info h1 {
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .profile-info .email {
            color: #7f8c8d;
            font-size: 16px;
            margin-bottom: 10px;
        }
        
        .profile-badge {
            display: inline-block;
            padding: 5px 15px;
            background: <?php echo $themeColor; ?>;
            color: white;
            border-radius: 20px;
            font-size: 12px;
            text-transform: uppercase;
            font-weight: 600;
        }
        
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .card h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 22px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            font-family: inherit;
        }
        
        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: <?php echo $themeColor; ?>;
            box-shadow: 0 0 0 3px <?php echo $themeColor; ?>20;
        }
        
        .form-group input[type="file"] {
            padding: 10px;
            border: 2px dashed #e0e0e0;
        }
        
        .form-group small {
            display: block;
            margin-top: 5px;
            color: #7f8c8d;
            font-size: 13px;
        }
        
        .btn-primary {
            background: <?php echo $themeColor; ?>;
            color: white;
            border: none;
            padding: 14px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
            width: 100%;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px <?php echo $themeColor; ?>50;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            animation: slideInDown 0.5s;
        }
        
        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        
        .alert-error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        
        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .content-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand">Meu Perfil</div>
            <a href="dashboard.php" class="btn-back">← Voltar ao Dashboard</a>
        </div>
    </nav>
    
    <div class="container">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="profile-header">
            <?php if ($user['foto_perfil'] && file_exists(UPLOAD_PATH . 'fotos/' . $user['foto_perfil'])): ?>
                <img src="uploads/fotos/<?php echo htmlspecialchars($user['foto_perfil']); ?>" 
                     alt="Foto de Perfil" class="profile-photo">
            <?php else: ?>
                <div class="profile-photo-placeholder">
                    <?php echo strtoupper(substr($user['nome'], 0, 1)); ?>
                </div>
            <?php endif; ?>
            
            <div class="profile-info">
                <h1><?php echo htmlspecialchars($user['nome']); ?></h1>
                <div class="email"><?php echo htmlspecialchars($user['email']); ?></div>
                <span class="profile-badge">
                    <?php 
                    echo $userType === 'admin' ? 'Administrador' : 
                         ($userType === 'docente' ? 'Docente' : 'Aluno'); 
                    ?>
                </span>
            </div>
        </div>
        
        <div class="content-grid">
            <div class="card">
                <h2>👤 Atualizar Perfil</h2>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="form-group">
                        <label for="foto_perfil">Foto de Perfil</label>
                        <input type="file" id="foto_perfil" name="foto_perfil" accept="image/*">
                        <small>Formatos aceites: JPG, PNG, GIF (máx. 2MB)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="bio">Biografia</label>
                        <textarea id="bio" name="bio" placeholder="Conte um pouco sobre você..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Email (Não editável)</label>
                        <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                        <small>O email é atribuído pelo administrador e não pode ser alterado.</small>
                    </div>
                    
                    <button type="submit" class="btn-primary">Atualizar Perfil</button>
                </form>
            </div>
            
            <div class="card">
                <h2>🔒 Alterar Senha</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="form-group">
                        <label for="senha_atual">Senha Atual</label>
                        <input type="password" id="senha_atual" name="senha_atual" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="nova_senha">Nova Senha</label>
                        <input type="password" id="nova_senha" name="nova_senha" required minlength="6">
                        <small>Mínimo de 6 caracteres</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirmar_senha">Confirmar Nova Senha</label>
                        <input type="password" id="confirmar_senha" name="confirmar_senha" required minlength="6">
                    </div>
                    
                    <button type="submit" class="btn-primary">Alterar Senha</button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Validação de senha em tempo real
        document.getElementById('confirmar_senha').addEventListener('input', function() {
            const novaSenha = document.getElementById('nova_senha').value;
            const confirmarSenha = this.value;
            
            if (novaSenha !== confirmarSenha && confirmarSenha.length > 0) {
                this.setCustomValidity('As senhas não coincidem');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>