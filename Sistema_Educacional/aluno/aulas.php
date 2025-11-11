<?php
require_once '../config.php';
requireAluno();

$db = Database::getInstance()->getConnection();
$userId = getUserId();
$themeColor = getThemeColor('aluno');

// Buscar todas as cadeiras do aluno
$stmt = $db->prepare("
    SELECT DISTINCT c.id, c.nome, c.codigo
    FROM cadeiras c
    INNER JOIN matriculas m ON c.id = m.cadeira_id
    WHERE m.aluno_id = ?
    ORDER BY c.nome
");
$stmt->execute([$userId]);
$todasCadeiras = $stmt->fetchAll();

// Buscar cadeira selecionada
$cadeiraId = isset($_GET['cadeira']) ? intval($_GET['cadeira']) : null;
$aulaId = isset($_GET['aula']) ? intval($_GET['aula']) : null;
$cadeira = null; // Inicializar variável
$aulas = []; // Inicializar array de aulas

// Verificar se aluno está matriculado
if ($cadeiraId) {
    $stmt = $db->prepare("
        SELECT c.*, m.progresso, m.docente_id,
           u.nome as docente_nome
    FROM cadeiras c
    INNER JOIN matriculas m ON c.id = m.cadeira_id
    INNER JOIN usuarios u ON m.docente_id = u.id
    WHERE c.id = ? AND m.aluno_id = ?
    ");
    $stmt->execute([$cadeiraId, $userId]);
    $cadeira = $stmt->fetch();
    
    if (!$cadeira) {
        header('Location: cadeiras.php');
        exit();
    }
    
    // Buscar todas as aulas da cadeira
    $stmt = $db->prepare("
        SELECT a.*,
               COALESCE(pa.concluido, 0) as concluido,
               pa.tempo_assistido
        FROM aulas a
        LEFT JOIN progresso_aluno pa ON a.id = pa.aula_id AND pa.aluno_id = ?
        WHERE a.cadeira_id = ?
        ORDER BY a.ordem ASC
    ");
    $stmt->execute([$userId, $cadeiraId]);
    $aulas = $stmt->fetchAll();
    
    // Determinar qual aula pode assistir (modo principal)
    $proximaAulaDisponivel = null;
    if ($cadeira['modo'] === 'principal') {
        foreach ($aulas as $aula) {
            if (!$aula['concluido']) {
                $proximaAulaDisponivel = $aula['id'];
                break;
            }
        }
    }
    
    // Se uma aula específica foi selecionada
    $aulaAtual = null;
    if ($aulaId) {
        foreach ($aulas as $aula) {
            if ($aula['id'] == $aulaId) {
                $aulaAtual = $aula;
                break;
            }
        }
        
        // Verificar se pode acessar esta aula (modo principal)
        if ($cadeira['modo'] === 'principal' && $aulaAtual) {
            $podeAcessar = false;
            
            // Pode acessar se já concluiu
            if ($aulaAtual['concluido']) {
                $podeAcessar = true;
            }
            // Ou se é a próxima aula disponível
            elseif ($proximaAulaDisponivel == $aulaId) {
                $podeAcessar = true;
            }
            
            if (!$podeAcessar) {
                setFlashMessage('Você precisa concluir as aulas anteriores primeiro.', 'error');
                header('Location: aulas.php?cadeira=' . $cadeiraId);
                exit();
            }
        }
        
        if ($aulaAtual) {
            // Buscar anexos
            $stmt = $db->prepare("SELECT * FROM anexos WHERE aula_id = ? ORDER BY nome_arquivo");
            $stmt->execute([$aulaId]);
            $anexos = $stmt->fetchAll();
            
            // Buscar comentários
            $stmt = $db->prepare("
                SELECT c.*, u.nome as autor_nome, u.tipo as autor_tipo, u.foto_perfil
                FROM comentarios c
                INNER JOIN usuarios u ON c.usuario_id = u.id
                WHERE c.aula_id = ? AND c.comentario_pai_id IS NULL
                ORDER BY c.criado_em DESC
            ");
            $stmt->execute([$aulaId]);
            $comentarios = $stmt->fetchAll();
            
            // Buscar respostas para cada comentário
            foreach ($comentarios as &$comentario) {
                $stmt = $db->prepare("
                    SELECT c.*, u.nome as autor_nome, u.tipo as autor_tipo, u.foto_perfil
                    FROM comentarios c
                    INNER JOIN usuarios u ON c.usuario_id = u.id
                    WHERE c.comentario_pai_id = ?
                    ORDER BY c.criado_em ASC
                ");
                $stmt->execute([$comentario['id']]);
                $comentario['respostas'] = $stmt->fetchAll();
            }
        }
    }
}

// Processar comentário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_comment') {
        $comentario = trim($_POST['comentario'] ?? '');
        $aulaIdPost = intval($_POST['aula_id'] ?? 0);
        $comentarioPaiId = !empty($_POST['comentario_pai_id']) ? intval($_POST['comentario_pai_id']) : null;
        
        if (!empty($comentario) && $aulaIdPost > 0) {
            try {
                $stmt = $db->prepare("
                    INSERT INTO comentarios (aula_id, usuario_id, comentario, comentario_pai_id)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$aulaIdPost, $userId, $comentario, $comentarioPaiId]);
                
                setFlashMessage('Comentário adicionado com sucesso!', 'success');
                header('Location: aulas.php?cadeira=' . $cadeiraId . '&aula=' . $aulaIdPost);
                exit();
            } catch (PDOException $e) {
                setFlashMessage('Erro ao adicionar comentário.', 'error');
            }
        }
    }
    
    elseif ($_POST['action'] === 'mark_complete') {
        $aulaIdPost = intval($_POST['aula_id'] ?? 0);
        
        if ($aulaIdPost > 0) {
            try {
                // Verificar se já existe registro
                $stmt = $db->prepare("
                    SELECT id FROM progresso_aluno 
                    WHERE aluno_id = ? AND aula_id = ?
                ");
                $stmt->execute([$userId, $aulaIdPost]);
                $existe = $stmt->fetch();
                
                if ($existe) {
                    $stmt = $db->prepare("
                        UPDATE progresso_aluno 
                        SET concluido = 1, data_conclusao = NOW()
                        WHERE aluno_id = ? AND aula_id = ?
                    ");
                    $stmt->execute([$userId, $aulaIdPost]);
                } else {
                    $stmt = $db->prepare("
                        INSERT INTO progresso_aluno (aluno_id, aula_id, concluido, data_conclusao)
                        VALUES (?, ?, 1, NOW())
                    ");
                    $stmt->execute([$userId, $aulaIdPost]);
                }
                
                // Atualizar progresso da matrícula
                $stmt = $db->prepare("
                    SELECT COUNT(*) as total FROM aulas WHERE cadeira_id = ?
                ");
                $stmt->execute([$cadeiraId]);
                $totalAulas = $stmt->fetch()['total'];
                
                $stmt = $db->prepare("
                    SELECT COUNT(*) as concluidas 
                    FROM progresso_aluno pa
                    INNER JOIN aulas a ON pa.aula_id = a.id
                    WHERE pa.aluno_id = ? AND a.cadeira_id = ? AND pa.concluido = 1
                ");
                $stmt->execute([$userId, $cadeiraId]);
                $aulasConcluidas = $stmt->fetch()['concluidas'];
                
                $progresso = $totalAulas > 0 ? round(($aulasConcluidas / $totalAulas) * 100) : 0;
                
                $stmt = $db->prepare("
                    UPDATE matriculas SET progresso = ? 
                    WHERE aluno_id = ? AND cadeira_id = ?
                ");
                $stmt->execute([$progresso, $userId, $cadeiraId]);
                
                setFlashMessage('Aula marcada como concluída!', 'success');
                header('Location: aulas.php?cadeira=' . $cadeiraId . '&aula=' . $aulaIdPost);
                exit();
            } catch (PDOException $e) {
                setFlashMessage('Erro ao marcar aula como concluída.', 'error');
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
    <title>Aulas - <?php echo SITE_NAME; ?></title>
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
            max-width: 1600px;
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
        
        .content-wrapper {
            max-width: 1600px;
            margin: 0 auto;
            padding: 20px;
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 20px;
        }
        
        .sidebar {
            background: white;
            border-radius: 15px;
            padding: 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            height: fit-content;
            position: sticky;
            top: 90px;
            max-height: calc(100vh - 110px);
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .sidebar-header h3 {
            color: #2c3e50;
            margin-bottom: 5px;
            font-size: 18px;
        }
        
        .sidebar-header p {
            color: #7f8c8d;
            font-size: 13px;
        }
        
        .progress-bar-container {
            background: #e0e0e0;
            height: 8px;
            border-radius: 10px;
            margin-top: 15px;
            overflow: hidden;
        }
        
        .progress-bar-fill {
            background: <?php echo $themeColor; ?>;
            height: 100%;
            border-radius: 10px;
            transition: width 0.3s;
        }
        
        .progress-text {
            text-align: center;
            margin-top: 8px;
            font-size: 13px;
            color: #7f8c8d;
            font-weight: 600;
        }
        
        .aulas-list {
            list-style: none;
        }
        
        .aula-item {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            color: inherit;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .aula-item:hover {
            background: #f8f9fa;
        }
        
        .aula-item.active {
            background: <?php echo $themeColor; ?>15;
            border-left: 4px solid <?php echo $themeColor; ?>;
        }
        
        .aula-item.locked {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .aula-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }
        
        .aula-icon.completed {
            background: #d4edda;
            color: #155724;
        }
        
        .aula-icon.current {
            background: <?php echo $themeColor; ?>20;
            color: <?php echo $themeColor; ?>;
        }
        
        .aula-icon.locked {
            background: #e0e0e0;
            color: #95a5a6;
        }
        
        .aula-info {
            flex: 1;
        }
        
        .aula-ordem {
            font-size: 12px;
            color: #95a5a6;
            margin-bottom: 3px;
        }
        
        .aula-titulo {
            font-weight: 600;
            color: #2c3e50;
            font-size: 14px;
        }
        
        .main-content {
            background: white;
            border-radius: 15px;
            padding: 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .video-container {
            position: relative;
            padding-top: 56.25%; /* 16:9 Aspect Ratio */
            background: #000;
            border-radius: 15px 15px 0 0;
            overflow: hidden;
        }
        
        .video-container video {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }
        
        .aula-header {
            padding: 30px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .aula-header h1 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .aula-meta {
            display: flex;
            gap: 20px;
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 15px;
        }
        
        .aula-descricao {
            color: #555;
            line-height: 1.6;
            margin-top: 15px;
        }
        
        .aula-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn-primary {
            background: <?php echo $themeColor; ?>;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary:hover {
            opacity: 0.9;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .tabs {
            display: flex;
            border-bottom: 2px solid #e0e0e0;
        }
        
        .tab {
            padding: 15px 30px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
            font-weight: 600;
            color: #7f8c8d;
        }
        
        .tab.active {
            color: <?php echo $themeColor; ?>;
            border-bottom-color: <?php echo $themeColor; ?>;
        }
        
        .tab-content {
            display: none;
            padding: 30px;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .anexos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .anexo-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .anexo-card:hover {
            background: #e9ecef;
        }
        
        .anexo-icon {
            font-size: 30px;
        }
        
        .anexo-info {
            flex: 1;
        }
        
        .anexo-nome {
            font-weight: 600;
            color: #2c3e50;
            font-size: 14px;
            margin-bottom: 3px;
        }
        
        .anexo-tamanho {
            font-size: 12px;
            color: #7f8c8d;
        }
        
        .comentarios-section {
            max-width: 800px;
        }
        
        .comment-form textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            resize: vertical;
            min-height: 100px;
            font-family: inherit;
            margin-bottom: 10px;
        }
        
        .comment-form textarea:focus {
            outline: none;
            border-color: <?php echo $themeColor; ?>;
        }
        
        .comentario {
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .comentario-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }
        
        .comentario-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #bdc3c7;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 16px;
        }
        
        .comentario-meta {
            flex: 1;
        }
        
        .comentario-autor {
            font-weight: 600;
            color: #2c3e50;
        }
        
        .comentario-tipo {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 11px;
            margin-left: 8px;
            text-transform: uppercase;
            font-weight: 600;
        }
        
        .tipo-docente {
            background: #d4f4dd;
            color: #1e7e34;
        }
        
        .tipo-aluno {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .comentario-data {
            font-size: 12px;
            color: #95a5a6;
        }
        
        .comentario-texto {
            color: #555;
            line-height: 1.6;
            margin-bottom: 10px;
        }
        
        .btn-responder {
            background: none;
            border: none;
            color: <?php echo $themeColor; ?>;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
        }
        
        .btn-responder:hover {
            text-decoration: underline;
        }
        
        .respostas {
            margin-left: 50px;
            margin-top: 15px;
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
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }
        
        .empty-state-icon {
            font-size: 60px;
            margin-bottom: 15px;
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
        
        @media (max-width: 1024px) {
            .content-wrapper {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                position: relative;
                top: 0;
                max-height: none;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand">
                🎥 <?php echo $cadeira ? htmlspecialchars($cadeira['nome']) : 'Aulas'; ?>
            </div>
            <a href="cadeiras.php" class="btn-back">← Minhas Cadeiras</a>
        </div>
    </nav>
    
    <?php if (!$cadeira): ?>
        <div class="container" style="max-width: 800px; margin: 50px auto; padding: 20px;">
            <div style="background: white; padding: 40px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                <div class="empty-state-icon" style="font-size: 80px; text-align: center; margin-bottom: 20px;">📚</div>
                <h2 style="text-align: center; color: #2c3e50; margin-bottom: 10px;">Selecione uma Cadeira</h2>
                <p style="text-align: center; color: #7f8c8d; margin-bottom: 30px;">Escolha uma cadeira para acessar as aulas</p>
                
                <?php if (count($todasCadeiras) > 0): ?>
                    <form method="GET" style="max-width: 500px; margin: 0 auto;">
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #2c3e50;">
                                Cadeira:
                            </label>
                            <select name="cadeira" required 
                                    style="width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 15px; background: white;">
                                <option value="">-- Selecione uma cadeira --</option>
                                <?php foreach ($todasCadeiras as $cad): ?>
                                    <option value="<?php echo $cad['id']; ?>">
                                        <?php echo htmlspecialchars($cad['nome']); ?> (<?php echo htmlspecialchars($cad['codigo']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" 
                                style="width: 100%; padding: 14px; background: <?php echo $themeColor; ?>; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s;">
                            Acessar Aulas
                        </button>
                    </form>
                <?php else: ?>
                    <p style="text-align: center; color: #e74c3c; margin-top: 20px;">
                        Você não está matriculado em nenhuma cadeira.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="content-wrapper">
            <!-- Sidebar com lista de aulas -->
            <div class="sidebar">
                <div class="sidebar-header">
                    <h3><?php echo htmlspecialchars($cadeira['nome']); ?></h3>
                    <p>Docente: <?php echo htmlspecialchars($cadeira['docente_nome']); ?></p>
                    
                    <div class="progress-bar-container">
                        <div class="progress-bar-fill" style="width: <?php echo $cadeira['progresso']; ?>%"></div>
                    </div>
                    <div class="progress-text"><?php echo $cadeira['progresso']; ?>% Concluído</div>
                </div>
                
                <ul class="aulas-list">
                    <?php if (count($aulas) > 0): ?>
                        <?php foreach ($aulas as $index => $aula): ?>
                            <?php
                            $isLocked = false;
                            $iconClass = 'current';
                            $icon = '▶️';
                            
                            if ($aula['concluido']) {
                                $iconClass = 'completed';
                                $icon = '✓';
                            } elseif ($cadeira['modo'] === 'principal' && $proximaAulaDisponivel != $aula['id']) {
                                $isLocked = true;
                                $iconClass = 'locked';
                                $icon = '🔒';
                            }
                            ?>
                            <a href="<?php echo $isLocked ? 'javascript:void(0)' : 'aulas.php?cadeira=' . $cadeiraId . '&aula=' . $aula['id']; ?>" 
                               class="aula-item <?php echo $aulaId == $aula['id'] ? 'active' : ''; ?> <?php echo $isLocked ? 'locked' : ''; ?>">
                                <div class="aula-icon <?php echo $iconClass; ?>">
                                    <?php echo $icon; ?>
                                </div>
                                <div class="aula-info">
                                    <div class="aula-ordem">Aula <?php echo $aula['ordem']; ?></div>
                                    <div class="aula-titulo"><?php echo htmlspecialchars($aula['titulo']); ?></div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="padding: 40px 20px; text-align: center; color: #95a5a6;">
                            <p>Nenhuma aula disponível ainda</p>
                        </div>
                    <?php endif; ?>
                </ul>
            </div>
            
            <!-- Conteúdo principal -->
            <div class="main-content">
                <?php if ($aulaAtual): ?>
                    <!-- Player de Vídeo -->
                    <div class="video-container">
                        <video controls controlsList="nodownload">
                            <source src="../<?php echo htmlspecialchars($aulaAtual['video_url']); ?>" type="video/mp4">
                            Seu navegador não suporta vídeo HTML5.
                        </video>
                    </div>
                    
                    <!-- Informações da Aula -->
                    <div class="aula-header">
                        <?php
                        $flash = getFlashMessage();
                        if ($flash):
                        ?>
                            <div class="alert alert-<?php echo $flash['type']; ?>">
                                <?php echo htmlspecialchars($flash['message']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <h1><?php echo htmlspecialchars($aulaAtual['titulo']); ?></h1>
                        
                        <div class="aula-meta">
                            <span>📅 Aula <?php echo $aulaAtual['ordem']; ?></span>
                            <?php if ($aulaAtual['duracao']): ?>
                                <span>⏱️ <?php echo $aulaAtual['duracao']; ?> min</span>
                            <?php endif; ?>
                            <?php if ($aulaAtual['concluido']): ?>
                                <span style="color: #28a745;">✓ Concluída</span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($aulaAtual['descricao']): ?>
                            <div class="aula-descricao">
                                <?php echo nl2br(htmlspecialchars($aulaAtual['descricao'])); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="aula-actions">
                            <?php if (!$aulaAtual['concluido']): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="mark_complete">
                                    <input type="hidden" name="aula_id" value="<?php echo $aulaAtual['id']; ?>">
                                    <button type="submit" class="btn-primary">✓ Marcar como Concluída</button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if ($aulaAtual['permite_download']): ?>
                                <a href="../<?php echo htmlspecialchars($aulaAtual['video_url']); ?>" 
                                   download class="btn-secondary">⬇️ Baixar Vídeo</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Tabs -->
                    <div class="tabs">
                        <div class="tab active" onclick="switchTab(0)">📎 Anexos (<?php echo count($anexos); ?>)</div>
                        <div class="tab" onclick="switchTab(1)">💬 Comentários (<?php echo count($comentarios); ?>)</div>
                    </div>
                    
                    <!-- Tab Anexos -->
                    <div class="tab-content active">
                        <?php if (count($anexos) > 0): ?>
                            <div class="anexos-grid">
                                <?php foreach ($anexos as $anexo): ?>
                                    <a href="../<?php echo htmlspecialchars($anexo['caminho_arquivo']); ?>" 
                                       download class="anexo-card">
                                        <div class="anexo-icon">📄</div>
                                        <div class="anexo-info">
                                            <div class="anexo-nome"><?php echo htmlspecialchars($anexo['nome_arquivo']); ?></div>
                                            <div class="anexo-tamanho"><?php echo formatBytes($anexo['tamanho_kb'] * 1024); ?></div>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <div class="empty-state-icon">📎</div>
                                <p>Nenhum anexo disponível para esta aula</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Tab Comentários -->
                    <div class="tab-content">
                        <div class="comentarios-section">
                            <h3 style="margin-bottom: 20px;">Adicionar Comentário</h3>
                            <form method="POST" class="comment-form">
                                <input type="hidden" name="action" value="add_comment">
                                <input type="hidden" name="aula_id" value="<?php echo $aulaAtual['id']; ?>">
                                <textarea name="comentario" required placeholder="Escreva seu comentário ou dúvida..."></textarea>
                                <button type="submit" class="btn-primary">Enviar Comentário</button>
                            </form>
                            
                            <hr style="margin: 30px 0; border: none; border-top: 1px solid #e0e0e0;">
                            
                            <h3 style="margin-bottom: 20px;">Comentários (<?php echo count($comentarios); ?>)</h3>
                            
                            <?php if (count($comentarios) > 0): ?>
                                <?php foreach ($comentarios as $comentario): ?>
                                    <div class="comentario">
                                        <div class="comentario-header">
                                            <div class="comentario-avatar">
                                                <?php echo strtoupper(substr($comentario['autor_nome'], 0, 1)); ?>
                                            </div>
                                            <div class="comentario-meta">
                                                <span class="comentario-autor"><?php echo htmlspecialchars($comentario['autor_nome']); ?></span>
                                                <span class="comentario-tipo tipo-<?php echo $comentario['autor_tipo']; ?>">
                                                    <?php echo $comentario['autor_tipo'] === 'docente' ? 'Docente' : 'Aluno'; ?>
                                                </span>
                                                <div class="comentario-data"><?php echo formatDate($comentario['criado_em']); ?></div>
                                            </div>
                                        </div>
                                        <div class="comentario-texto">
                                            <?php echo nl2br(htmlspecialchars($comentario['comentario'])); ?>
                                        </div>
                                        <button class="btn-responder" onclick="toggleResposta(<?php echo $comentario['id']; ?>)">
                                            Responder
                                        </button>
                                        
                                        <!-- Respostas -->
                                        <?php if (count($comentario['respostas']) > 0): ?>
                                            <div class="respostas">
                                                <?php foreach ($comentario['respostas'] as $resposta): ?>
                                                    <div class="comentario" style="border: none; padding-bottom: 10px;">
                                                        <div class="comentario-header">
                                                            <div class="comentario-avatar" style="width: 30px; height: 30px; font-size: 14px;">
                                                                <?php echo strtoupper(substr($resposta['autor_nome'], 0, 1)); ?>
                                                            </div>
                                                            <div class="comentario-meta">
                                                                <span class="comentario-autor"><?php echo htmlspecialchars($resposta['autor_nome']); ?></span>
                                                                <span class="comentario-tipo tipo-<?php echo $resposta['autor_tipo']; ?>">
                                                                    <?php echo $resposta['autor_tipo'] === 'docente' ? 'Docente' : 'Aluno'; ?>
                                                                </span>
                                                                <div class="comentario-data"><?php echo formatDate($resposta['criado_em']); ?></div>
                                                            </div>
                                                        </div>
                                                        <div class="comentario-texto">
                                                            <?php echo nl2br(htmlspecialchars($resposta['comentario'])); ?>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Formulário de Resposta -->
                                        <div id="resposta-form-<?php echo $comentario['id']; ?>" style="display: none; margin-top: 15px; margin-left: 50px;">
                                            <form method="POST">
                                                <input type="hidden" name="action" value="add_comment">
                                                <input type="hidden" name="aula_id" value="<?php echo $aulaAtual['id']; ?>">
                                                <input type="hidden" name="comentario_pai_id" value="<?php echo $comentario['id']; ?>">
                                                <textarea name="comentario" required placeholder="Escreva sua resposta..." 
                                                          style="min-height: 80px;"></textarea>
                                                <button type="submit" class="btn-primary" style="padding: 10px 20px; font-size: 14px;">
                                                    Enviar Resposta
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="empty-state">
                                    <div class="empty-state-icon">💬</div>
                                    <p>Nenhum comentário ainda. Seja o primeiro a comentar!</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                <?php else: ?>
                    <div class="empty-state" style="padding: 100px 20px;">
                        <div class="empty-state-icon">🎥</div>
                        <h3>Selecione uma Aula</h3>
                        <p>Escolha uma aula na lista ao lado para começar</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
    
    <script>
        // Alternar entre tabs
        function switchTab(index) {
            const tabs = document.querySelectorAll('.tab');
            const contents = document.querySelectorAll('.tab-content');
            
            tabs.forEach((tab, i) => {
                tab.classList.toggle('active', i === index);
            });
            
            contents.forEach((content, i) => {
                content.classList.toggle('active', i === index);
            });
        }
        
        // Toggle formulário de resposta
        function toggleResposta(comentarioId) {
            const form = document.getElementById('resposta-form-' + comentarioId);
            if (form) {
                form.style.display = form.style.display === 'none' ? 'block' : 'none';
            }
        }
        
        // Salvar progresso do vídeo
        const video = document.querySelector('video');
        if (video) {
            video.addEventListener('timeupdate', function() {
                const percentual = (video.currentTime / video.duration) * 100;
                
                // Marcar como assistido se chegou a 90%
                if (percentual >= 90 && !video.dataset.marked) {
                    video.dataset.marked = 'true';
                    // Poderia fazer AJAX aqui para marcar automaticamente
                }
            });
        }
    </script>
</body>
</html>