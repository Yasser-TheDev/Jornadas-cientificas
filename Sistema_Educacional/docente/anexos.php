<?php
require_once '../config.php';
requireDocente();

$db = Database::getInstance()->getConnection();
$userId = getUserId();
$themeColor = getThemeColor('docente');

$aulaId = isset($_GET['aula']) ? intval($_GET['aula']) : null;
$success = '';
$error = '';

if (!$aulaId) {
    header('Location: aulas.php');
    exit();
}

// Verificar se a aula pertence ao docente
$stmt = $db->prepare("
    SELECT a.*, c.nome as cadeira_nome, c.id as cadeira_id
    FROM aulas a
    INNER JOIN cadeiras c ON a.cadeira_id = c.id
    INNER JOIN docente_cadeira dc ON c.id = dc.cadeira_id
    WHERE a.id = ? AND dc.docente_id = ?
");
$stmt->execute([$aulaId, $userId]);
$aula = $stmt->fetch();

if (!$aula) {
    header('Location: aulas.php');
    exit();
}

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'upload') {
        $descricao = sanitize($_POST['descricao'] ?? '');
        
        if (!isset($_FILES['anexo']) || $_FILES['anexo']['error'] !== UPLOAD_ERR_OK) {
            $error = 'É necessário selecionar um arquivo.';
        } elseif ($_FILES['anexo']['size'] > MAX_UPLOAD_SIZE) {
            $error = 'O arquivo excede o tamanho máximo permitido.';
        } else {
            $filename = $_FILES['anexo']['name'];
            $extension = pathinfo($filename, PATHINFO_EXTENSION);
            $newFilename = 'anexo_' . time() . '_' . uniqid() . '.' . $extension;
            $uploadPath = UPLOAD_PATH . 'anexos/' . $newFilename;
            
            if (move_uploaded_file($_FILES['anexo']['tmp_name'], $uploadPath)) {
                try {
                    $tamanhoKb = round($_FILES['anexo']['size'] / 1024);
                    $stmt = $db->prepare("
                        INSERT INTO anexos (aula_id, nome_arquivo, caminho_arquivo, tipo_arquivo, tamanho_kb, descricao)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $aulaId,
                        $filename,
                        'uploads/anexos/' . $newFilename,
                        $_FILES['anexo']['type'],
                        $tamanhoKb,
                        $descricao
                    ]);
                    $success = 'Anexo adicionado com sucesso!';
                } catch (PDOException $e) {
                    $error = 'Erro ao salvar anexo no banco de dados.';
                    unlink($uploadPath);
                }
            } else {
                $error = 'Erro ao fazer upload do arquivo.';
            }
        }
    }
    
    elseif ($_POST['action'] === 'delete') {
        $anexoId = intval($_POST['anexo_id'] ?? 0);
        
        try {
            $stmt = $db->prepare("SELECT caminho_arquivo FROM anexos WHERE id = ? AND aula_id = ?");
            $stmt->execute([$anexoId, $aulaId]);
            $anexo = $stmt->fetch();
            
            if ($anexo) {
                $stmt = $db->prepare("DELETE FROM anexos WHERE id = ?");
                $stmt->execute([$anexoId]);
                
                if (file_exists('../' . $anexo['caminho_arquivo'])) {
                    unlink('../' . $anexo['caminho_arquivo']);
                }
                
                $success = 'Anexo deletado com sucesso!';
            }
        } catch (PDOException $e) {
            $error = 'Erro ao deletar anexo.';
        }
    }
}

// Buscar anexos
$stmt = $db->prepare("SELECT * FROM anexos WHERE aula_id = ? ORDER BY criado_em DESC");
$stmt->execute([$aulaId]);
$anexos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Anexos - <?php echo SITE_NAME; ?></title>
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
        
        .page-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .page-header h1 {
            color: #2c3e50;
            margin-bottom: 5px;
            font-size: 28px;
        }
        
        .page-header p {
            color: #7f8c8d;
            font-size: 15px;
        }
        
        .upload-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .upload-card h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 22px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 15px;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            font-family: inherit;
        }
        
        .form-group input[type="file"] {
            padding: 12px;
            border-style: dashed;
        }
        
        .form-group textarea {
            min-height: 80px;
            resize: vertical;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: <?php echo $themeColor; ?>;
        }
        
        .form-group small {
            display: block;
            margin-top: 6px;
            color: #7f8c8d;
            font-size: 13px;
        }
        
        .btn-primary {
            background: <?php echo $themeColor; ?>;
            color: white;
            border: none;
            padding: 14px 30px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 139, 87, 0.3);
        }
        
        .anexos-list {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .anexos-list h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 22px;
        }
        
        .anexos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .anexo-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            display: flex;
            align-items: start;
            gap: 15px;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        
        .anexo-card:hover {
            background: white;
            border-color: <?php echo $themeColor; ?>30;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .anexo-icon {
            width: 50px;
            height: 50px;
            background: <?php echo $themeColor; ?>;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
        }
        
        .anexo-info {
            flex: 1;
            min-width: 0;
        }
        
        .anexo-nome {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
            word-break: break-word;
        }
        
        .anexo-meta {
            font-size: 13px;
            color: #7f8c8d;
            margin-bottom: 8px;
        }
        
        .anexo-descricao {
            font-size: 13px;
            color: #555;
            line-height: 1.4;
        }
        
        .anexo-actions {
            display: flex;
            gap: 8px;
            margin-top: 12px;
        }
        
        .btn-action {
            padding: 6px 14px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-download {
            background: #17a2b8;
            color: white;
        }
        
        .btn-download:hover {
            background: #138496;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        
        .btn-delete:hover {
            background: #c82333;
        }
        
        .alert {
            padding: 16px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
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
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }
        
        .empty-state-icon {
            font-size: 60px;
            margin-bottom: 15px;
        }
        
        @media (max-width: 768px) {
            .anexos-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand">Gerenciar Anexos</div>
            <a href="editar_aula.php?id=<?php echo $aulaId; ?>" class="btn-back">← Voltar à Aula</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="page-header">
            <h1><?php echo htmlspecialchars($aula['titulo']); ?></h1>
            <p>Cadeira: <?php echo htmlspecialchars($aula['cadeira_nome']); ?></p>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="upload-card">
            <h2>📎 Adicionar Novo Anexo</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload">
                
                <div class="form-group">
                    <label for="anexo">Arquivo *</label>
                    <input type="file" id="anexo" name="anexo" required>
                    <small>Todos os formatos são aceites (PDF, DOC, ZIP, EXE, BAT, etc.) | Tamanho máximo: <?php echo formatBytes(MAX_UPLOAD_SIZE); ?></small>
                </div>
                
                <div class="form-group">
                    <label for="descricao">Descrição do Anexo</label>
                    <textarea id="descricao" name="descricao" placeholder="Descreva o conteúdo deste anexo..."></textarea>
                </div>
                
                <button type="submit" class="btn-primary">⬆️ Fazer Upload</button>
            </form>
        </div>
        
        <div class="anexos-list">
            <h2>📁 Anexos da Aula (<?php echo count($anexos); ?>)</h2>
            
            <?php if (count($anexos) > 0): ?>
                <div class="anexos-grid">
                    <?php foreach ($anexos as $anexo): ?>
                        <div class="anexo-card">
                            <div class="anexo-icon">📄</div>
                            <div class="anexo-info">
                                <div class="anexo-nome"><?php echo htmlspecialchars($anexo['nome_arquivo']); ?></div>
                                <div class="anexo-meta">
                                    <?php echo formatBytes($anexo['tamanho_kb'] * 1024); ?> • 
                                    <?php echo date('d/m/Y', strtotime($anexo['criado_em'])); ?>
                                </div>
                                <?php if ($anexo['descricao']): ?>
                                    <div class="anexo-descricao">
                                        <?php echo htmlspecialchars($anexo['descricao']); ?>
                                    </div>
                                <?php endif; ?>
                                <div class="anexo-actions">
                                    <a href="../<?php echo htmlspecialchars($anexo['caminho_arquivo']); ?>" 
                                       download class="btn-action btn-download">⬇️ Baixar</a>
                                    <form method="POST" style="display:inline;" 
                                          onsubmit="return confirm('Tem certeza que deseja deletar este anexo?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="anexo_id" value="<?php echo $anexo['id']; ?>">
                                        <button type="submit" class="btn-action btn-delete">🗑️ Deletar</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📎</div>
                    <h3>Nenhum Anexo Adicionado</h3>
                    <p>Adicione materiais de apoio para seus alunos</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Validar tamanho do arquivo
        document.getElementById('anexo')?.addEventListener('change', function() {
            const maxSize = <?php echo MAX_UPLOAD_SIZE; ?>;
            if (this.files[0] && this.files[0].size > maxSize) {
                alert('O arquivo é muito grande! Tamanho máximo: <?php echo formatBytes(MAX_UPLOAD_SIZE); ?>');
                this.value = '';
            }
        });
    </script>
</body>
</html>