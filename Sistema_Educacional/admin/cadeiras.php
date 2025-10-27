<?php
require_once '../config.php';
requireAdmin();

$db = Database::getInstance()->getConnection();
$themeColor = getThemeColor('admin');

$success = '';
$error = '';

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        
        // Criar cadeira
        if ($_POST['action'] === 'create') {
            $nome = sanitize($_POST['nome'] ?? '');
            $codigo = sanitize($_POST['codigo'] ?? '');
            $descricao = sanitize($_POST['descricao'] ?? '');
            $semestre = intval($_POST['semestre'] ?? 0);
            $cargaHoraria = intval($_POST['carga_horaria'] ?? 0);
            $modo = sanitize($_POST['modo'] ?? 'principal');
            $notaMinima = floatval($_POST['nota_minima_aprovacao'] ?? 10.00);
            
            if (empty($nome) || empty($codigo) || $semestre <= 0) {
                $error = 'Nome, código e semestre são obrigatórios.';
            } else {
                try {
                    $stmt = $db->prepare("SELECT id FROM cadeiras WHERE codigo = ?");
                    $stmt->execute([$codigo]);
                    if ($stmt->fetch()) {
                        $error = 'Este código já está em uso.';
                    } else {
                        $stmt = $db->prepare("
                            INSERT INTO cadeiras (nome, codigo, descricao, semestre, carga_horaria, modo, nota_minima_aprovacao)
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$nome, $codigo, $descricao, $semestre, $cargaHoraria, $modo, $notaMinima]);
                        $success = 'Cadeira criada com sucesso!';
                    }
                } catch (PDOException $e) {
                    $error = 'Erro ao criar cadeira.';
                }
            }
        }
        
        // Editar cadeira
        elseif ($_POST['action'] === 'edit') {
            $id = intval($_POST['id'] ?? 0);
            $nome = sanitize($_POST['nome'] ?? '');
            $descricao = sanitize($_POST['descricao'] ?? '');
            $semestre = intval($_POST['semestre'] ?? 0);
            $cargaHoraria = intval($_POST['carga_horaria'] ?? 0);
            $modo = sanitize($_POST['modo'] ?? 'principal');
            $notaMinima = floatval($_POST['nota_minima_aprovacao'] ?? 10.00);
            
            if (empty($nome) || $semestre <= 0) {
                $error = 'Nome e semestre são obrigatórios.';
            } else {
                try {
                    $stmt = $db->prepare("
                        UPDATE cadeiras 
                        SET nome = ?, descricao = ?, semestre = ?, carga_horaria = ?, modo = ?, nota_minima_aprovacao = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$nome, $descricao, $semestre, $cargaHoraria, $modo, $notaMinima, $id]);
                    $success = 'Cadeira atualizada com sucesso!';
                } catch (PDOException $e) {
                    $error = 'Erro ao atualizar cadeira.';
                }
            }
        }
        
        // Associar docente
        elseif ($_POST['action'] === 'add_docente') {
            $cadeiraId = intval($_POST['cadeira_id'] ?? 0);
            $docenteId = intval($_POST['docente_id'] ?? 0);
            
            try {
                $stmt = $db->prepare("
                    INSERT IGNORE INTO docente_cadeira (docente_id, cadeira_id)
                    VALUES (?, ?)
                ");
                $stmt->execute([$docenteId, $cadeiraId]);
                $success = 'Docente associado com sucesso!';
            } catch (PDOException $e) {
                $error = 'Erro ao associar docente.';
            }
        }
        
        // Remover docente
        elseif ($_POST['action'] === 'remove_docente') {
            $cadeiraId = intval($_POST['cadeira_id'] ?? 0);
            $docenteId = intval($_POST['docente_id'] ?? 0);
            
            try {
                $stmt = $db->prepare("DELETE FROM docente_cadeira WHERE docente_id = ? AND cadeira_id = ?");
                $stmt->execute([$docenteId, $cadeiraId]);
                $success = 'Docente removido com sucesso!';
            } catch (PDOException $e) {
                $error = 'Erro ao remover docente.';
            }
        }
        
        // Alternar status
        elseif ($_POST['action'] === 'toggle_status') {
            $id = intval($_POST['id'] ?? 0);
            try {
                $stmt = $db->prepare("UPDATE cadeiras SET ativo = NOT ativo WHERE id = ?");
                $stmt->execute([$id]);
                $success = 'Status alterado com sucesso!';
            } catch (PDOException $e) {
                $error = 'Erro ao alterar status.';
            }
        }
    }
}

// Buscar cadeiras
$filtroSemestre = $_GET['semestre'] ?? 'todos';
$filtroModo = $_GET['modo'] ?? 'todos';
$pesquisa = sanitize($_GET['pesquisa'] ?? '');

$query = "SELECT c.*, 
          (SELECT COUNT(*) FROM docente_cadeira WHERE cadeira_id = c.id) as total_docentes,
          (SELECT COUNT(*) FROM matriculas WHERE cadeira_id = c.id) as total_alunos
          FROM cadeiras c WHERE 1=1";
$params = [];

if ($filtroSemestre !== 'todos') {
    $query .= " AND c.semestre = ?";
    $params[] = $filtroSemestre;
}

if ($filtroModo !== 'todos') {
    $query .= " AND c.modo = ?";
    $params[] = $filtroModo;
}

if (!empty($pesquisa)) {
    $query .= " AND (c.nome LIKE ? OR c.codigo LIKE ?)";
    $params[] = "%$pesquisa%";
    $params[] = "%$pesquisa%";
}

$query .= " ORDER BY c.semestre, c.nome";

$stmt = $db->prepare($query);
$stmt->execute($params);
$cadeiras = $stmt->fetchAll();

// Buscar todos os docentes para o select
$stmt = $db->query("SELECT id, nome, email FROM usuarios WHERE tipo = 'docente' AND ativo = 1 ORDER BY nome");
$docentes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Cadeiras - <?php echo SITE_NAME; ?></title>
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
            box-shadow: 0 5px 15px rgba(47, 47, 47, 0.3);
        }
        
        .filters-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .filters-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: end;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 500;
            font-size: 14px;
        }
        
        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: <?php echo $themeColor; ?>;
        }
        
        .btn-filter {
            background: <?php echo $themeColor; ?>;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .cadeiras-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        
        .cadeira-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border-left: 4px solid <?php echo $themeColor; ?>;
        }
        
        .cadeira-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .cadeira-card.inativa {
            opacity: 0.6;
            border-left-color: #95a5a6;
        }
        
        .cadeira-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }
        
        .cadeira-titulo {
            flex: 1;
        }
        
        .cadeira-titulo h3 {
            color: #2c3e50;
            margin-bottom: 5px;
            font-size: 20px;
        }
        
        .cadeira-codigo {
            color: #7f8c8d;
            font-size: 13px;
            font-weight: 600;
        }
        
        .cadeira-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .badge-principal {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .badge-auxiliar {
            background: #fff3cd;
            color: #856404;
        }
        
        .badge-ativo {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-inativo {
            background: #f8d7da;
            color: #721c24;
        }
        
        .cadeira-info {
            margin: 15px 0;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        
        .info-item {
            font-size: 13px;
            color: #555;
        }
        
        .info-item strong {
            color: #2c3e50;
            display: block;
            margin-bottom: 3px;
        }
        
        .cadeira-stats {
            display: flex;
            gap: 15px;
            margin: 15px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .stat-item {
            text-align: center;
            flex: 1;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: <?php echo $themeColor; ?>;
        }
        
        .stat-label {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 5px;
        }
        
        .cadeira-actions {
            display: flex;
            gap: 8px;
            margin-top: 15px;
        }
        
        .btn-action {
            padding: 8px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            flex: 1;
            text-align: center;
        }
        
        .btn-edit {
            background: #17a2b8;
            color: white;
        }
        
        .btn-edit:hover {
            background: #138496;
        }
        
        .btn-docentes {
            background: #28a745;
            color: white;
        }
        
        .btn-docentes:hover {
            background: #218838;
        }
        
        .btn-toggle {
            background: #6c757d;
            color: white;
        }
        
        .btn-toggle:hover {
            background: #5a6268;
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
            max-height: 90vh;
            overflow-y: auto;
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
            width: 30px;
            height: 30px;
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
        .form-group select,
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
            min-height: 100px;
            resize: vertical;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: <?php echo $themeColor; ?>;
            box-shadow: 0 0 0 3px rgba(47, 47, 47, 0.1);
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
        
        .docentes-list {
            list-style: none;
        }
        
        .docente-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 10px;
        }
        
        .docente-info {
            flex: 1;
        }
        
        .docente-nome {
            font-weight: 600;
            color: #2c3e50;
        }
        
        .docente-email {
            font-size: 13px;
            color: #7f8c8d;
        }
        
        .btn-remove {
            background: #dc3545;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .btn-remove:hover {
            background: #c82333;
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
            padding: 60px 20px;
            color: #7f8c8d;
        }
        
        .empty-state-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .cadeiras-grid {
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
            <div class="navbar-brand">Gestão de Cadeiras</div>
            <a href="../dashboard.php" class="btn-back">← Voltar ao Dashboard</a>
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
            <h1>Cadeiras</h1>
            <button onclick="openModal('createModal')" class="btn-primary">+ Criar Cadeira</button>
        </div>
        
        <div class="filters-card">
            <form method="GET" class="filters-form">
                <div class="filter-group">
                    <label for="semestre">Semestre</label>
                    <select id="semestre" name="semestre">
                        <option value="todos">Todos</option>
                        <?php for($i = 1; $i <= 10; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo $filtroSemestre == $i ? 'selected' : ''; ?>><?php echo $i; ?>º Semestre</option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="modo">Modo</label>
                    <select id="modo" name="modo">
                        <option value="todos">Todos</option>
                        <option value="principal" <?php echo $filtroModo === 'principal' ? 'selected' : ''; ?>>Principal</option>
                        <option value="auxiliar" <?php echo $filtroModo === 'auxiliar' ? 'selected' : ''; ?>>Auxiliar</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="pesquisa">Pesquisar</label>
                    <input type="text" id="pesquisa" name="pesquisa" 
                           placeholder="Nome ou código..." 
                           value="<?php echo htmlspecialchars($pesquisa); ?>">
                </div>
                
                <button type="submit" class="btn-filter">Filtrar</button>
            </form>
        </div>
        
        <?php if (count($cadeiras) > 0): ?>
            <div class="cadeiras-grid">
                <?php foreach ($cadeiras as $cadeira): ?>
                    <div class="cadeira-card <?php echo $cadeira['ativo'] ? '' : 'inativa'; ?>">
                        <div class="cadeira-header">
                            <div class="cadeira-titulo">
                                <h3><?php echo htmlspecialchars($cadeira['nome']); ?></h3>
                                <div class="cadeira-codigo">Código: <?php echo htmlspecialchars($cadeira['codigo']); ?></div>
                            </div>
                            <span class="cadeira-badge badge-<?php echo $cadeira['modo']; ?>">
                                <?php echo ucfirst($cadeira['modo']); ?>
                            </span>
                        </div>
                        
                        <div class="cadeira-info">
                            <div class="info-item">
                                <strong>Semestre</strong>
                                <?php echo $cadeira['semestre']; ?>º Semestre
                            </div>
                            <div class="info-item">
                                <strong>Carga Horária</strong>
                                <?php echo $cadeira['carga_horaria']; ?>h
                            </div>
                            <div class="info-item">
                                <strong>Nota Mínima</strong>
                                <?php echo number_format($cadeira['nota_minima_aprovacao'], 2); ?>
                            </div>
                            <div class="info-item">
                                <strong>Status</strong>
                                <span class="cadeira-badge badge-<?php echo $cadeira['ativo'] ? 'ativo' : 'inativo'; ?>">
                                    <?php echo $cadeira['ativo'] ? 'Ativa' : 'Inativa'; ?>
                                </span>
                            </div>
                        </div>
                        
                        <?php if ($cadeira['descricao']): ?>
                            <p style="color: #555; font-size: 14px; margin: 15px 0; line-height: 1.5;">
                                <?php echo htmlspecialchars(substr($cadeira['descricao'], 0, 100)); ?>
                                <?php echo strlen($cadeira['descricao']) > 100 ? '...' : ''; ?>
                            </p>
                        <?php endif; ?>
                        
                        <div class="cadeira-stats">
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $cadeira['total_docentes']; ?></div>
                                <div class="stat-label">Docentes</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $cadeira['total_alunos']; ?></div>
                                <div class="stat-label">Alunos</div>
                            </div>
                        </div>
                        
                        <div class="cadeira-actions">
                            <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($cadeira)); ?>)" 
                                    class="btn-action btn-edit">Editar</button>
                            <button onclick="openDocentesModal(<?php echo $cadeira['id']; ?>, '<?php echo htmlspecialchars($cadeira['nome']); ?>')" 
                                    class="btn-action btn-docentes">Docentes</button>
                            <form method="POST" style="display:inline; flex: 1;" 
                                  onsubmit="return confirm('Tem certeza?');">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="id" value="<?php echo $cadeira['id']; ?>">
                                <button type="submit" class="btn-action btn-toggle">
                                    <?php echo $cadeira['ativo'] ? 'Desativar' : 'Ativar'; ?>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">📚</div>
                <h3>Nenhuma cadeira encontrada</h3>
                <p>Crie uma nova cadeira para começar</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Modal Criar Cadeira -->
    <div id="createModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Criar Nova Cadeira</h2>
                <button class="modal-close" onclick="closeModal('createModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="create_nome">Nome da Cadeira *</label>
                        <input type="text" id="create_nome" name="nome" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="create_codigo">Código *</label>
                            <input type="text" id="create_codigo" name="codigo" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="create_semestre">Semestre *</label>
                            <select id="create_semestre" name="semestre" required>
                                <option value="">Selecione...</option>
                                <?php for($i = 1; $i <= 10; $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?>º Semestre</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="create_carga">Carga Horária (horas)</label>
                            <input type="number" id="create_carga" name="carga_horaria" min="0" value="60">
                        </div>
                        
                        <div class="form-group">
                            <label for="create_nota">Nota Mínima Aprovação</label>
                            <input type="number" id="create_nota" name="nota_minima_aprovacao" 
                                   step="0.01" min="0" max="20" value="10.00">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="create_modo">Modo de Utilização *</label>
                        <select id="create_modo" name="modo" required>
                            <option value="principal">Principal (sequencial com certificado)</option>
                            <option value="auxiliar">Auxiliar (livre sem certificado)</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="create_descricao">Descrição</label>
                        <textarea id="create_descricao" name="descricao"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal('createModal')">Cancelar</button>
                    <button type="submit" class="btn-primary">Criar Cadeira</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal Editar Cadeira -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Editar Cadeira</h2>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" id="edit_id" name="id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_nome">Nome da Cadeira *</label>
                        <input type="text" id="edit_nome" name="nome" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Código</label>
                        <input type="text" id="edit_codigo" disabled>
                        <small style="color: #7f8c8d; font-size: 13px;">O código não pode ser alterado</small>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_semestre">Semestre *</label>
                            <select id="edit_semestre" name="semestre" required>
                                <?php for($i = 1; $i <= 10; $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?>º Semestre</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="edit_carga">Carga Horária (horas)</label>
                            <input type="number" id="edit_carga" name="carga_horaria" min="0">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_nota">Nota Mínima Aprovação</label>
                            <input type="number" id="edit_nota" name="nota_minima_aprovacao" 
                                   step="0.01" min="0" max="20">
                        </div>
                        
                        <div class="form-group">
                            <label for="edit_modo">Modo de Utilização *</label>
                            <select id="edit_modo" name="modo" required>
                                <option value="principal">Principal</option>
                                <option value="auxiliar">Auxiliar</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_descricao">Descrição</label>
                        <textarea id="edit_descricao" name="descricao"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal('editModal')">Cancelar</button>
                    <button type="submit" class="btn-primary">Salvar Alterações</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal Gerir Docentes -->
    <div id="docentesModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Gerir Docentes - <span id="docentes_cadeira_nome"></span></h2>
                <button class="modal-close" onclick="closeModal('docentesModal')">&times;</button>
            </div>
            <div class="modal-body">
                <h3 style="margin-bottom: 15px;">Adicionar Docente</h3>
                <form method="POST" style="margin-bottom: 30px;">
                    <input type="hidden" name="action" value="add_docente">
                    <input type="hidden" id="docentes_cadeira_id" name="cadeira_id">
                    <div style="display: flex; gap: 10px;">
                        <select name="docente_id" required style="flex: 1; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px;">
                            <option value="">Selecione um docente...</option>
                            <?php foreach ($docentes as $doc): ?>
                                <option value="<?php echo $doc['id']; ?>">
                                    <?php echo htmlspecialchars($doc['nome'] . ' (' . $doc['email'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn-primary">Adicionar</button>
                    </div>
                </form>
                
                <h3 style="margin-bottom: 15px;">Docentes Associados</h3>
                <ul class="docentes-list" id="docentes_list"></ul>
            </div>
        </div>
    </div>
    
    <script>
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        function openEditModal(cadeira) {
            document.getElementById('edit_id').value = cadeira.id;
            document.getElementById('edit_nome').value = cadeira.nome;
            document.getElementById('edit_codigo').value = cadeira.codigo;
            document.getElementById('edit_semestre').value = cadeira.semestre;
            document.getElementById('edit_carga').value = cadeira.carga_horaria;
            document.getElementById('edit_nota').value = cadeira.nota_minima_aprovacao;
            document.getElementById('edit_modo').value = cadeira.modo;
            document.getElementById('edit_descricao').value = cadeira.descricao || '';
            openModal('editModal');
        }
        
        function openDocentesModal(cadeiraId, cadeiraNome) {
            document.getElementById('docentes_cadeira_id').value = cadeiraId;
            document.getElementById('docentes_cadeira_nome').textContent = cadeiraNome;
            
            // Buscar docentes via AJAX (simplificado - recarrega a página)
            fetch('ajax_get_docentes.php?cadeira_id=' + cadeiraId)
                .then(response => response.json())
                .then(data => {
                    const list = document.getElementById('docentes_list');
                    list.innerHTML = '';
                    
                    if (data.length > 0) {
                        data.forEach(docente => {
                            const li = document.createElement('li');
                            li.className = 'docente-item';
                            li.innerHTML = `
                                <div class="docente-info">
                                    <div class="docente-nome">${docente.nome}</div>
                                    <div class="docente-email">${docente.email}</div>
                                </div>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Remover este docente?');">
                                    <input type="hidden" name="action" value="remove_docente">
                                    <input type="hidden" name="cadeira_id" value="${cadeiraId}">
                                    <input type="hidden" name="docente_id" value="${docente.id}">
                                    <button type="submit" class="btn-remove">Remover</button>
                                </form>
                            `;
                            list.appendChild(li);
                        });
                    } else {
                        list.innerHTML = '<li style="text-align: center; padding: 20px; color: #95a5a6;">Nenhum docente associado ainda</li>';
                    }
                })
                .catch(error => {
                    console.error('Erro ao carregar docentes:', error);
                });
            
            openModal('docentesModal');
        }
        
        // Fechar modal ao clicar fora
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>