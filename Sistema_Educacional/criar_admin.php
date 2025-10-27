<?php
// criar_admin.php - Execute este arquivo UMA VEZ para criar/resetar o admin
// Depois DELETE este arquivo por segurança!

// Configuração da base de dados
$host = 'localhost';
$dbname = 'sistema_educacional';
$username = 'root';
$password = '';

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Dados do administrador
    $nome = 'Administrador';
    $email = 'admin@sistema.edu';
    $senha = 'admin123'; // ALTERE ESTA SENHA!
    
    // Gerar hash da senha
    $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
    
    // Verificar se admin já existe
    $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    $adminExiste = $stmt->fetch();
    
    if ($adminExiste) {
        // Atualizar senha do admin existente
        $stmt = $db->prepare("UPDATE usuarios SET senha = ?, nome = ? WHERE email = ?");
        $stmt->execute([$senhaHash, $nome, $email]);
        echo "<h2 style='color: green;'>✓ Senha do administrador ATUALIZADA com sucesso!</h2>";
    } else {
        // Criar novo admin
        $stmt = $db->prepare("
            INSERT INTO usuarios (nome, email, senha, tipo, ativo) 
            VALUES (?, ?, ?, 'admin', 1)
        ");
        $stmt->execute([$nome, $email, $senhaHash]);
        echo "<h2 style='color: green;'>✓ Administrador CRIADO com sucesso!</h2>";
    }
    
    echo "<div style='font-family: Arial; padding: 20px; max-width: 600px; margin: 50px auto; background: #f0f0f0; border-radius: 10px;'>";
    echo "<h3>Credenciais de Acesso:</h3>";
    echo "<p><strong>Email:</strong> $email</p>";
    echo "<p><strong>Senha:</strong> $senha</p>";
    echo "<hr>";
    echo "<p style='color: red;'><strong>IMPORTANTE:</strong></p>";
    echo "<ol>";
    echo "<li>Faça login no sistema agora</li>";
    echo "<li>Altere a senha imediatamente no seu perfil</li>";
    echo "<li><strong>DELETE este arquivo (criar_admin.php) do servidor!</strong></li>";
    echo "</ol>";
    echo "<p><a href='login.php' style='display: inline-block; background: #1E90FF; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-top: 20px;'>Ir para Login</a></p>";
    echo "</div>";
    
} catch(PDOException $e) {
    echo "<div style='font-family: Arial; padding: 20px; max-width: 600px; margin: 50px auto; background: #fee; border: 2px solid #fcc; border-radius: 10px;'>";
    echo "<h2 style='color: #c33;'>✗ Erro na Conexão</h2>";
    echo "<p><strong>Mensagem:</strong> " . $e->getMessage() . "</p>";
    echo "<hr>";
    echo "<h3>Verifique:</h3>";
    echo "<ol>";
    echo "<li>O MySQL está ativo no XAMPP?</li>";
    echo "<li>A base de dados 'sistema_educacional' foi criada?</li>";
    echo "<li>As credenciais de conexão estão corretas?</li>";
    echo "</ol>";
    echo "</div>";
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar/Resetar Administrador</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
    </style>
</head>
<body>
</body>
</html>