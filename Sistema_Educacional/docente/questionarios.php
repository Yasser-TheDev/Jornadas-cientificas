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

if ($cadeiraId) {
    // Buscar aulas da cadeira
    $stmt = $db->prepare("SELECT id, titulo, ordem FROM aulas WHERE cadeira_id = ? ORDER BY ordem");
    $stmt->execute([$cadeiraId]);
    $aulas = $stmt->fetchAll();
    
    // Buscar questionários
    $stmt = $db->prepare("
        SELECT q.*, a.titulo as aula_titulo, a.ordem as aula_ordem,
               (SELECT COUNT(*) FROM questoes WHERE questionario_id = q.id) as total_questoes,
               (SELECT COUNT(*) FROM tentativas_questionario WHERE questionario_id = q.id) as total_tentativas
        FROM questionarios q
        INNER JOIN aulas a ON q.aula_id = a.id
        WHERE a.cadeira_id = ?
        ORDER BY a.ordem, q.id
    ");
    $stmt->execute([$cadeiraId]);
    $questionarios = $stmt->fetchAll();
}

// Processar criação de questionário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create') {
        $aulaId = intval($_POST['aula_id'] ?? 0);
        $titulo = sanitize($_POST['titulo'] ?? '');
        $descricao = sanitize($_POST['descricao'] ?? '');
        $tempoLimite = intval($_POST['tempo_limite'] ?? 30);
        $notaMinima = floatval($_POST['nota_minima'] ?? 5.00);
        $tentativasPermitidas = intval($_POST['tentativas_permitidas'] ?? 3);
        
        if ($aulaId <= 0 || empty($titulo)) {
            $error = 'Aula e título são obrigatórios.';
        } else {
            try {
                $stmt = $db->prepare("
                    INSERT INTO questionarios (aula_id, titulo, descricao, tempo_limite, nota_minima, tentativas_permitidas)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$aulaId, $titulo, $descricao, $tempoLimite, $notaMinima, $tentativasPermitidas]);
                $questionarioId = $db->lastInsertId();
                
                $success = 'Questionário criado! Agora adicione questões.';
                header("Location: criar_questoes.php?questionario=$questionarioId");
                exit();
            } catch (PDOException $e) {
                $error = 'Erro ao criar questionário.';
            }
        }
    }
    
    elseif ($_POST['action'] === 'delete') {
        $questionarioId = intval($_POST['questionario_id'] ?? 0);
        try {
            $stmt = $db->prepare("DELETE FROM questionarios WHERE id = ?");
            $stmt->execute([$questionarioId]);
            $success = 'Questionário deletado com sucesso!';
        } catch (PDOException $e) {
            $error = 'Erro ao deletar questionário.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Questionários - <?php echo SITE_NAME; ?></title>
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
        
        .questionarios-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 25px;
        }
        
        .questionario-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border-left: 4px solid <?php echo $themeColor; ?>;
        }
        
        .questionario-card:hover {
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transform: translateY(-3px);
        }
        
        .questionario-header {
            margin-bottom: 15px;
        }
        
        .questionario-titulo {
            font-size: 20px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .questionario-subtitulo {
            color: #7f8c8d;
            font-size: 14px;
        }
        
        .questionario-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin: 20px 0;
        }
        
        .stat-box {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 10px;
            text-align: center;
        }
        
        .stat-label {
            font-size: 11px;
            color: #7f8c8d;
            text-transform: uppercase;
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .stat-value {
            font-size: 20px;
            font-weight: bold;
            color: <?php echo $themeColor; ?>;
        }
        
        .questionario-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .btn-action {
            flex: 1;
            padding: 10px 15px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-edit {
            background: #17a2b8;
            color: white;
        }
        
        .btn-edit:hover {
            background: #138496;
        }
        
        .btn-results {
            background: #6c757d;
            color: white;
        }
        
        .btn-results:hover {
            background: #5a6268;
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
        }
        
        .modal-content {
            background: white;
            max-width: 600px;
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
            min-height: 80px;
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
            .questionarios-grid {
                grid-template-columns: 1fr;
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
            <div class="navbar-brand">Gestão de Questionários</div>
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
            <h1>Questionários e Avaliações</h1>
            <?php if ($cadeiraId && isset($aulas) && count($aulas) > 0): ?>
                <button onclick="openModal('createModal')" class="btn-primary">+ Novo Questionário</button>
            <?php endif; ?>
        </div>
        
        <div class="cadeira-selector">
            <label for="cadeira_select">Selecione a Cadeira:</label>
            <select id="cadeira_select" onchange="if(this.value) window.location.href='questionarios.php?cadeira='+this.value">
                <option value="">Escolha uma cadeira...</option>
                <?php foreach ($cadeiras as $cad): ?>
                    <option value="<?php echo $cad['id']; ?>" <?php echo $cadeiraId == $cad['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cad['nome'] . ' (' . $cad['codigo'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <?php if ($cadeiraId): ?>
            <?php if (isset($questionarios) && count($questionarios) > 0): ?>
                <div class="questionarios-grid">
                    <?php foreach ($questionarios as $quest): ?>
                        <div class="questionario-card">
                            <div class="questionario-header">
                                <div class="questionario-titulo"><?php echo htmlspecialchars($quest['titulo']); ?></div>
                                <div class="questionario-subtitulo">
                                    Aula <?php echo $quest['aula_ordem']; ?>: <?php echo htmlspecialchars($quest['aula_titulo']); ?>
                                </div>
                            </div>
                            
                            <?php if ($quest['descricao']): ?>
                                <p style="color: #555; font-size: 14px; margin-bottom: 15px; line-height: 1.5;">
                                    <?php echo htmlspecialchars(substr($quest['descricao'], 0, 100)); ?>
                                    <?php echo strlen($quest['descricao']) > 100 ? '...' : ''; ?>
                                </p>
                            <?php endif; ?>
                            
                            <div class="questionario-stats">
                                <div class="stat-box">
                                    <div class="stat-label">Questões</div>
                                    <div class="stat-value"><?php echo $quest['total_questoes']; ?></div>
                                </div>
                                <div class="stat-box">
                                    <div class="stat-label">Tempo</div>
                                    <div class="stat-value"><?php echo $quest['tempo_limite']; ?> min</div>
                                </div>
                                <div class="stat-box">
                                    <div class="stat-label">Tentativas</div>
                                    <div class="stat-value"><?php echo $quest['tentativas_permitidas']; ?>x</div>
                                </div>
                                <div class="stat-box">
                                    <div class="stat-label">Realizações</div>
                                    <div class="stat-value"><?php echo $quest['total_tentativas']; ?></div>
                                </div>
                            </div>
                            
                            <div class="questionario-actions">
                                <a href="criar_questoes.php?questionario=<?php echo $quest['id']; ?>" 
                                   class="btn-action btn-edit">✏️ Editar</a>
                                <a href="resultados_questionario.php?id=<?php echo $quest['id']; ?>" 
                                   class="btn-action btn-results">📊 Resultados</a>
                                <form method="POST" style="display:inline; flex: 1;" 
                                      onsubmit="return confirm('Deletar questionário?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="questionario_id" value="<?php echo $quest['id']; ?>">
                                    <button type="submit" class="btn-action btn-delete">🗑️</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">❓</div>
                    <h3>Nenhum Questionário Criado</h3>
                    <p>Crie questionários para avaliar seus alunos</p>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">📚</div>
                <h3>Selecione uma Cadeira</h3>
                <p>Escolha uma cadeira acima para gerenciar questionários</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Modal Criar Questionário -->
    <div id="createModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Novo Questionário</h2>
                <button class="modal-close" onclick="closeModal('createModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="aula_id">Aula *</label>
                        <select id="aula_id" name="aula_id" required>
                            <option value="">Selecione uma aula...</option>
                            <?php if (isset($aulas)): ?>
                                <?php foreach ($aulas as $aula): ?>
                                    <option value="<?php echo $aula['id']; ?>">
                                        Aula <?php echo $aula['ordem']; ?>: <?php echo htmlspecialchars($aula['titulo']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="titulo">Título do Questionário *</label>
                        <input type="text" id="titulo" name="titulo" required placeholder="Ex: Avaliação Aula 1">
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição</label>
                        <textarea id="descricao" name="descricao" placeholder="Instruções para o aluno..."></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="tempo_limite">Tempo Limite (min)</label>
                            <input type="number" id="tempo_limite" name="tempo_limite" min="1" value="30">
                        </div>
                        
                        <div class="form-group">
                            <label for="tentativas_permitidas">Tentativas Permitidas</label>
                            <input type="number" id="tentativas_permitidas" name="tentativas_permitidas" min="1" value="3">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="nota_minima">Nota Mínima para Aprovação</label>
                        <input type="number" id="nota_minima" name="nota_minima" step="0.01" min="0" max="20" value="10.00">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal('createModal')">Cancelar</button>
                    <button type="submit" class="btn-primary">Criar e Adicionar Questões</button>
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
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>