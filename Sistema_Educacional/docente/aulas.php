<?php
require_once '../config.php';
requireDocente();

$db = Database::getInstance()->getConnection();
$userId = getUserId();
$themeColor = getThemeColor('docente');

$success = '';
$error = '';

// Buscar cadeiras do docente
$stmt = $db->prepare("
    SELECT c.id, c.nome, c.codigo
    FROM cadeiras c
    INNER JOIN docente_cadeira dc ON c.id = dc.cadeira_id
    WHERE dc.docente_id = ? AND c.ativo = 1
    ORDER BY c.nome
");
$stmt->execute([$userId]);
$cadeiras = $stmt->fetchAll();

$cadeiraId = isset($_GET['cadeira']) ? intval($_GET['cadeira']) : null;
$cadeiraSelecionada = null;

if ($cadeiraId) {
    foreach ($cadeiras as $c) {
        if ($c['id'] == $cadeiraId) {
            $cadeiraSelecionada = $c;
            break;
        }
    }
    
    if ($cadeiraSelecionada) {
        // Buscar aulas da cadeira
        $stmt = $db->prepare("
            SELECT a.*,
                   (SELECT COUNT(*) FROM anexos WHERE aula_id = a.id) as total_anexos,
                   (SELECT COUNT(*) FROM comentarios WHERE aula_id = a.id) as total_comentarios
            FROM aulas a
            WHERE a.cadeira_id = ?
            ORDER BY a.ordem
        ");
        $stmt->execute([$cadeiraId]);
        $aulas = $stmt->fetchAll();
    }
}

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] === 'create') {
        $titulo = sanitize($_POST['titulo'] ?? '');
        $descricao = sanitize($_POST['descricao'] ?? '');
        $ordem = intval($_POST['ordem'] ?? 1);
        $duracao = intval($_POST['duracao'] ?? 0);
        $permiteDownload = isset($_POST['permite_download']) ? 1 : 0;
        $cadeiraIdPost = intval($_POST['cadeira_id'] ?? 0);
        
        if (empty($titulo) || $cadeiraIdPost <= 0) {
            $error = 'Título e cadeira são obrigatórios.';
        } elseif (!isset($_FILES['video']) || $_FILES['video']['error'] !== UPLOAD_ERR_OK) {
            $error = 'É necessário fazer upload de um vídeo.';
        } else {
            // Validar vídeo
            $allowedTypes = ['video/mp4', 'video/avi', 'video/mkv', 'video/webm'];
            $fileType = $_FILES['video']['type'];
            
            if (!in_array($fileType, $allowedTypes)) {
                $error = 'Formato de vídeo não suportado. Use MP4, AVI, MKV ou WEBM.';
            } elseif ($_FILES['video']['size'] > MAX_UPLOAD_SIZE) {
                $error = 'O vídeo excede o tamanho máximo permitido.';
            } else {
                $extension = pathinfo($_FILES['video']['name'], PATHINFO_EXTENSION);
                $filename = 'video_' . time() . '_' . uniqid() . '.' . $extension;
                $uploadPath = UPLOAD_PATH . 'videos/' . $filename;
                
                if (move_uploaded_file($_FILES['video']['tmp_name'], $uploadPath)) {
                    try {
                        $stmt = $db->prepare("
                            INSERT INTO aulas (cadeira_id, titulo, descricao, video_url, duracao, ordem, permite_download)
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$cadeiraIdPost, $titulo, $descricao, 'uploads/videos/' . $filename, $duracao, $ordem, $permiteDownload]);
                        $success = 'Aula criada com sucesso!';
                        
                        // Recarregar aulas
                        $stmt = $db->prepare("SELECT a.*, (SELECT COUNT(*) FROM anexos WHERE aula_id = a.id) as total_anexos FROM aulas a WHERE a.cadeira_id = ? ORDER BY a.ordem");
                        $stmt->execute([$cadeiraIdPost]);
                        $aulas = $stmt->fetchAll();
                    } catch (PDOException $e) {
                        $error = 'Erro ao criar aula.';
                        unlink($uploadPath);
                    }
                } else {
                    $error = 'Erro ao fazer upload do vídeo.';
                }
            }
        }
    }
    
    elseif ($_POST['action'] === 'delete') {
        $aulaId = intval($_POST['aula_id'] ?? 0);
        
        try {
            // Buscar vídeo para deletar
            $stmt = $db->prepare("SELECT video_url FROM aulas WHERE id = ?");
            $stmt->execute([$aulaId]);
            $aula = $stmt->fetch();
            
            if ($aula) {
                // Deletar do banco
                $stmt = $db->prepare("DELETE FROM aulas WHERE id = ?");
                $stmt->execute([$aulaId]);
                
                // Deletar arquivo
                if (file_exists('../' . $aula['video_url'])) {
                    unlink('../' . $aula['video_url']);
                }
                
                $success = 'Aula deletada com sucesso!';
            }
        } catch (PDOException $e) {
            $error = 'Erro ao deletar aula.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Aulas - <?php echo SITE_NAME; ?></title>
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
            max-width: 1400px;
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
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .header-section h1 {
            color: #2c3e50;
            font-size: 32px;
        }
        
        .btn-primary {
            background: <?php echo $themeColor; ?>;
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 139, 87, 0.3);
        }
        
        .cadeira-selector {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .cadeira-selector label {
            display: block;
            margin-bottom: 10px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 16px;
        }
        
        .cadeira-selector select {
            width: 100%;
            padding: 14px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            background: white;
            cursor: pointer;
        }
        
        .aulas-grid {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .aula-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            gap: 20px;
            align-items: center;
            transition: all 0.3s;
        }
        
        .aula-card:hover {
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .aula-ordem {
            width: 60px;
            height: 60px;
            background: <?php echo $themeColor; ?>;
            color: white;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: bold;
            flex-shrink: 0;
        }
        
        .aula-info {
            flex: 1;
        }
        
        .aula-titulo {
            font-size: 20px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
        }
        
        .aula-meta {
            display: flex;
            gap: 20px;
            color: #7f8c8d;
            font-size: 14px;
            flex-wrap: wrap;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .aula-actions {
            display: flex;
            gap: 10px;
            flex-shrink: 0;
        }
        
        .btn-action {
            padding: 10px 18px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-edit {
            background: #17a2b8;
            color: white;
        }
        
        .btn-edit:hover {
            background: #138496;
        }
        
        .btn-anexos {
            background: #ffc107;
            color: #333;
        }
        
        .btn-anexos:hover {
            background: #e0a800;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        
        .btn-delete:hover {
            background: #c82333;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            z-index: 9999;
            overflow-y: auto;
        }
        
        .modal-content {
            background: white;
            max-width: 700px;
            margin: 50px auto;
            border-radius: 15px;
            padding: 0;
        }
        
        .modal-header {
            padding: 25px 30px;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h2 {
            color: #2c3e50;
            font-size: 24px;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 30px;
            cursor: pointer;
            color: #999;
            line-height: 1;
            padding: 0;
        }
        
        .modal-close:hover {
            color: #333;
        }
        
        .modal-body {
            padding: 30px;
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
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            font-family: inherit;
        }
        
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: <?php echo $themeColor; ?>;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
            cursor: pointer;
        }
        
        .modal-footer {
            padding: 20px 30px;
            border-top: 1px solid #e0e0e0;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        .btn-cancel {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
        }
        
        .btn-cancel:hover {
            background: #5a6268;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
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
            padding: 80px 20px;
            color: #7f8c8d;
        }
        
        .empty-state-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .aula-card {
                flex-direction: column;
                text-align: center;
            }
            
            .aula-actions {
                width: 100%;
                flex-direction: column;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand">Gestão de Aulas</div>
            <a href="../dashboard.php" class="btn-back">← Dashboard</a>
        </div>
    </nav>
    
    <div class="container">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="header-section">
            <h1>Vídeo-Aulas</h1>
            <?php if ($cadeiraSelecionada): ?>
                <button onclick="openModal('createModal')" class="btn-primary">+ Nova Aula</button>
            <?php endif; ?>
        </div>
        
        <div class="cadeira-selector">
            <label for="cadeira_select">Selecione a Cadeira:</label>
            <select id="cadeira_select" onchange="if(this.value) window.location.href='aulas.php?cadeira='+this.value">
                <option value="">Escolha uma cadeira...</option>
                <?php foreach ($cadeiras as $cad): ?>
                    <option value="<?php echo $cad['id']; ?>" <?php echo $cadeiraId == $cad['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cad['nome'] . ' (' . $cad['codigo'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <?php if ($cadeiraSelecionada): ?>
            <?php if (isset($aulas) && count($aulas) > 0): ?>
                <div class="aulas-grid">
                    <?php foreach ($aulas as $aula): ?>
                        <div class="aula-card">
                            <div class="aula-ordem"><?php echo $aula['ordem']; ?></div>
                            <div class="aula-info">
                                <div class="aula-titulo"><?php echo htmlspecialchars($aula['titulo']); ?></div>
                                <div class="aula-meta">
                                    <?php if ($aula['duracao']): ?>
                                        <span class="meta-item">⏱️ <?php echo $aula['duracao']; ?> min</span>
                                    <?php endif; ?>
                                    <span class="meta-item">📎 <?php echo $aula['total_anexos']; ?> anexos</span>
                                    <span class="meta-item">💬 <?php echo $aula['total_comentarios']; ?> comentários</span>
                                    <span class="meta-item">
                                        <?php echo $aula['permite_download'] ? '⬇️ Download permitido' : '🔒 Download bloqueado'; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="aula-actions">
                                <a href="editar_aula.php?id=<?php echo $aula['id']; ?>" class="btn-action btn-edit">✏️ Editar</a>
                                <a href="anexos.php?aula=<?php echo $aula['id']; ?>" class="btn-action btn-anexos">📎 Anexos</a>
                                <form method="POST" style="display:inline;" 
                                      onsubmit="return confirm('Tem certeza que deseja deletar esta aula? Esta ação não pode ser desfeita.');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="aula_id" value="<?php echo $aula['id']; ?>">
                                    <button type="submit" class="btn-action btn-delete">🗑️ Deletar</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">🎥</div>
                    <h3>Nenhuma Aula Criada</h3>
                    <p>Crie sua primeira aula para esta cadeira</p>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">📚</div>
                <h3>Selecione uma Cadeira</h3>
                <p>Escolha uma cadeira acima para gerenciar suas aulas</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Modal Criar Aula -->
    <div id="createModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Nova Aula</h2>
                <button class="modal-close" onclick="closeModal('createModal')">&times;</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="cadeira_id" value="<?php echo $cadeiraId; ?>">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="titulo">Título da Aula *</label>
                        <input type="text" id="titulo" name="titulo" required placeholder="Ex: Introdução ao tema">
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição</label>
                        <textarea id="descricao" name="descricao" placeholder="Descreva o conteúdo da aula..."></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="ordem">Ordem da Aula *</label>
                            <input type="number" id="ordem" name="ordem" min="1" value="<?php echo isset($aulas) ? count($aulas) + 1 : 1; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="duracao">Duração (minutos)</label>
                            <input type="number" id="duracao" name="duracao" min="0" placeholder="Ex: 45">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="video">Vídeo da Aula * (MP4, AVI, MKV, WEBM)</label>
                        <input type="file" id="video" name="video" accept="video/*" required>
                        <small style="color: #7f8c8d; font-size: 13px; display: block; margin-top: 5px;">
                            Tamanho máximo: <?php echo formatBytes(MAX_UPLOAD_SIZE); ?>
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" id="permite_download" name="permite_download" checked>
                            <label for="permite_download" style="margin: 0;">Permitir download do vídeo aos alunos</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal('createModal')">Cancelar</button>
                    <button type="submit" class="btn-primary">Criar Aula</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Fechar modal ao clicar fora
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
        
        // Validar tamanho do arquivo antes do upload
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