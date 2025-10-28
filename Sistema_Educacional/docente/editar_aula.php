<?php
require_once '../config.php';
requireDocente();

$db = Database::getInstance()->getConnection();
$userId = getUserId();
$themeColor = getThemeColor('docente');

$aulaId = isset($_GET['id']) ? intval($_GET['id']) : null;
$success = '';
$error = '';

if (!$aulaId) {
    header('Location: aulas.php');
    exit();
}

// Buscar aula e verificar se pertence ao docente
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

// Processar edição
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update') {
        $titulo = sanitize($_POST['titulo'] ?? '');
        $descricao = sanitize($_POST['descricao'] ?? '');
        $ordem = intval($_POST['ordem'] ?? 1);
        $duracao = intval($_POST['duracao'] ?? 0);
        $permiteDownload = isset($_POST['permite_download']) ? 1 : 0;
        
        if (empty($titulo)) {
            $error = 'O título é obrigatório.';
        } else {
            try {
                // Se houver novo vídeo
                $videoUrl = $aula['video_url'];
                if (isset($_FILES['video']) && $_FILES['video']['error'] === UPLOAD_ERR_OK) {
                    $allowedTypes = ['video/mp4', 'video/avi', 'video/mkv', 'video/webm'];
                    $fileType = $_FILES['video']['type'];
                    
                    if (in_array($fileType, $allowedTypes) && $_FILES['video']['size'] <= MAX_UPLOAD_SIZE) {
                        $extension = pathinfo($_FILES['video']['name'], PATHINFO_EXTENSION);
                        $filename = 'video_' . time() . '_' . uniqid() . '.' . $extension;
                        $uploadPath = UPLOAD_PATH . 'videos/' . $filename;
                        
                        if (move_uploaded_file($_FILES['video']['tmp_name'], $uploadPath)) {
                            // Deletar vídeo antigo
                            if (file_exists('../' . $aula['video_url'])) {
                                unlink('../' . $aula['video_url']);
                            }
                            $videoUrl = 'uploads/videos/' . $filename;
                        }
                    }
                }
                
                $stmt = $db->prepare("
                    UPDATE aulas 
                    SET titulo = ?, descricao = ?, video_url = ?, duracao = ?, ordem = ?, permite_download = ?
                    WHERE id = ?
                ");
                $stmt->execute([$titulo, $descricao, $videoUrl, $duracao, $ordem, $permiteDownload, $aulaId]);
                
                $success = 'Aula atualizada com sucesso!';
                
                // Recarregar dados
                $stmt = $db->prepare("SELECT * FROM aulas WHERE id = ?");
                $stmt->execute([$aulaId]);
                $aula = $stmt->fetch();
            } catch (PDOException $e) {
                $error = 'Erro ao atualizar aula.';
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
    <title>Editar Aula - <?php echo SITE_NAME; ?></title>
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
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .page-header p {
            color: #7f8c8d;
            font-size: 15px;
        }
        
        .form-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .form-group {
            margin-bottom: 25px;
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
        
        .form-group small {
            display: block;
            margin-top: 6px;
            color: #7f8c8d;
            font-size: 13px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
            cursor: pointer;
        }
        
        .checkbox-group label {
            margin: 0 !important;
            cursor: pointer;
            font-weight: 500 !important;
        }
        
        .video-preview {
            margin-bottom: 25px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .video-preview h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 16px;
        }
        
        .video-preview video {
            width: 100%;
            max-width: 600px;
            border-radius: 10px;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 25px;
            border-top: 2px solid #e0e0e0;
        }
        
        .btn-primary {
            background: <?php echo $themeColor; ?>;
            color: white;
            border: none;
            padding: 16px 35px;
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
        
        .btn-secondary {
            background: #6c757d;
            color: white;
            border: none;
            padding: 16px 35px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .alert {
            padding: 16px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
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
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand">Editar Aula</div>
            <a href="aulas.php?cadeira=<?php echo $aula['cadeira_id']; ?>" class="btn-back">← Voltar às Aulas</a>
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
        
        <div class="form-card">
            <div class="video-preview">
                <h3>Vídeo Atual</h3>
                <video controls>
                    <source src="../<?php echo htmlspecialchars($aula['video_url']); ?>" type="video/mp4">
                    Seu navegador não suporta vídeo HTML5.
                </video>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update">
                
                <div class="form-group">
                    <label for="titulo">Título da Aula *</label>
                    <input type="text" id="titulo" name="titulo" required 
                           value="<?php echo htmlspecialchars($aula['titulo']); ?>">
                </div>
                
                <div class="form-group">
                    <label for="descricao">Descrição</label>
                    <textarea id="descricao" name="descricao"><?php echo htmlspecialchars($aula['descricao'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="ordem">Ordem da Aula *</label>
                        <input type="number" id="ordem" name="ordem" min="1" required 
                               value="<?php echo $aula['ordem']; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="duracao">Duração (minutos)</label>
                        <input type="number" id="duracao" name="duracao" min="0" 
                               value="<?php echo $aula['duracao']; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="video">Substituir Vídeo (deixe em branco para manter o atual)</label>
                    <input type="file" id="video" name="video" accept="video/*">
                    <small>Formatos aceites: MP4, AVI, MKV, WEBM | Tamanho máximo: <?php echo formatBytes(MAX_UPLOAD_SIZE); ?></small>
                </div>
                
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="permite_download" name="permite_download" 
                               <?php echo $aula['permite_download'] ? 'checked' : ''; ?>>
                        <label for="permite_download">Permitir download do vídeo aos alunos</label>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-primary">💾 Salvar Alterações</button>
                    <a href="aulas.php?cadeira=<?php echo $aula['cadeira_id']; ?>" class="btn-secondary">Cancelar</a>
                    <a href="anexos.php?aula=<?php echo $aulaId; ?>" class="btn-secondary">📎 Gerenciar Anexos</a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Validar tamanho do arquivo
        document.getElementById('video')?.addEventListener('change', function() {
            const maxSize = <?php echo MAX_UPLOAD_SIZE; ?>;
            if (this.files[0] && this.files[0].size > maxSize) {
                alert('O arquivo é muito grande! Tamanho máximo: <?php echo formatBytes(MAX_UPLOAD_SIZE); ?>');
                this.value = '';
            }
        });
    </script>
</body>
</html>