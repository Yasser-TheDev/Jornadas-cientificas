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
        
        // Criar matrícula
        if ($_POST['action'] === 'create') {
            $alunoId = intval($_POST['aluno_id'] ?? 0);
            $cadeiraId = intval($_POST['cadeira_id'] ?? 0);
            $docenteId = intval($_POST['docente_id'] ?? 0);
            
            if ($alunoId <= 0 || $cadeiraId <= 0 || $docenteId <= 0) {
                $error = 'Todos os campos são obrigatórios.';
            } else {
                try {
                    // Verificar se já existe matrícula
                    $stmt = $db->prepare("SELECT id FROM matriculas WHERE aluno_id = ? AND cadeira_id = ?");
                    $stmt->execute([$alunoId, $cadeiraId]);
                    if ($stmt->fetch()) {
                        $error = 'Este aluno já está matriculado nesta cadeira.';
                    } else {
                        // Verificar se docente está associado à cadeira
                        $stmt = $db->prepare("SELECT id FROM docente_cadeira WHERE docente_id = ? AND cadeira_id = ?");
                        $stmt->execute([$docenteId, $cadeiraId]);
                        if (!$stmt->fetch()) {
                            $error = 'Este docente não está associado a esta cadeira.';
                        } else {
                            $stmt = $db->prepare("
                                INSERT INTO matriculas (aluno_id, cadeira_id, docente_id)
                                VALUES (?, ?, ?)
                            ");
                            $stmt->execute([$alunoId, $cadeiraId, $docenteId]);
                            $success = 'Matrícula criada com sucesso!';
                        }
                    }
                } catch (PDOException $e) {
                    $error = 'Erro ao criar matrícula.';
                }
            }
        }
        
        // Cancelar matrícula
        elseif ($_POST['action'] === 'cancel') {
            $id = intval($_POST['id'] ?? 0);
            try {
                $stmt = $db->prepare("DELETE FROM matriculas WHERE id = ?");
                $stmt->execute([$id]);
                $success = 'Matrícula cancelada com sucesso!';
            } catch (PDOException $e) {
                $error = 'Erro ao cancelar matrícula.';
            }
        }
    }
}

// Buscar matrículas
$filtroAluno = $_GET['aluno'] ?? '';
$filtroCadeira = $_GET['cadeira'] ?? '';
$filtroStatus = $_GET['status'] ?? 'todos';

$query = "
    SELECT m.*,
           a.nome as aluno_nome, a.email as aluno_email,
           c.nome as cadeira_nome, c.codigo as cadeira_codigo,
           d.nome as docente_nome
    FROM matriculas m
    INNER JOIN usuarios a ON m.aluno_id = a.id
    INNER JOIN cadeiras c ON m.cadeira_id = c.id
    INNER JOIN usuarios d ON m.docente_id = d.id
    WHERE 1=1
";
$params = [];

if (!empty($filtroAluno)) {
    $query .= " AND (a.nome LIKE ? OR a.email LIKE ?)";
    $params[] = "%$filtroAluno%";
    $params[] = "%$filtroAluno%";
}

if (!empty($filtroCadeira)) {
    $query .= " AND (c.nome LIKE ? OR c.codigo LIKE ?)";
    $params[] = "%$filtroCadeira%";
    $params[] = "%$filtroCadeira%";
}

if ($filtroStatus !== 'todos') {
    $query .= " AND m.status = ?";
    $params[] = $filtroStatus;
}

$query .= " ORDER BY m.data_matricula DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$matriculas = $stmt->fetchAll();

// Buscar alunos e cadeiras para os selects
$stmt = $db->query("SELECT id, nome, email FROM usuarios WHERE tipo = 'aluno' AND ativo = 1 ORDER BY nome");
$alunos = $stmt->fetchAll();

$stmt = $db->query("SELECT id, nome, codigo FROM cadeiras WHERE ativo = 1 ORDER BY nome");
$cadeiras = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Matrículas - <?php echo SITE_NAME; ?></title>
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
        }
        
        .table-card {
            background: white;
            border-radius: 15px;
            padding: 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: #f8f9fa;
        }
        
        th {
            padding: 18px 20px;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        td {
            padding: 18px 20px;
            border-top: 1px solid #f0f0f0;
            color: #555;
        }
        
        tbody tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-em_andamento {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-aprovado {
            background: #d4edda;
            color: #155724;
        }
        
        .status-reprovado {
            background: #f8d7da;
            color: #721c24;
        }
        
        .progress-bar-mini {
            width: 100px;
            height: 8px;
            background: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .progress-fill-mini {
            height: 100%;
            background: <?php echo $themeColor; ?>;
            border-radius: 10px;
        }
        
        .btn-action {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-cancel {
            background: #dc3545;
            color: white;
        }
        
        .btn-cancel:hover {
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
        
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
        }
        
        .form-group select:focus {
            outline: none;
            border-color: <?php echo $themeColor; ?>;
            box-shadow: 0 0 0 3px rgba(47, 47, 47, 0.1);
        }
        
        .modal-footer {
            padding: 20px 30px;
            border-top: 1px solid #e0e0e0;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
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
        }
        
        .btn-secondary:hover {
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
            padding: 60px 20px;
            color: #7f8c8d;
        }
        
        .empty-state-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .table-card {
                overflow-x: auto;
            }
            
            table {
                min-width: 1000px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand">Gestão de Matrículas</div>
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
            <h1>Matrículas</h1>
            <button onclick="openModal('createModal')" class="btn-primary">+ Nova Matrícula</button>
        </div>
        
        <div class="filters-card">
            <form method="GET" class="filters-form">
                <div class="filter-group">
                    <label for="aluno">Aluno</label>
                    <input type="text" id="aluno" name="aluno" 
                           placeholder="Nome ou email..." 
                           value="<?php echo htmlspecialchars($filtroAluno); ?>">
                </div>
                
                <div class="filter-group">
                    <label for="cadeira">Cadeira</label>
                    <input type="text" id="cadeira" name="cadeira" 
                           placeholder="Nome ou código..." 
                           value="<?php echo htmlspecialchars($filtroCadeira); ?>">
                </div>
                
                <div class="filter-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="todos">Todos</option>
                        <option value="em_andamento" <?php echo $filtroStatus === 'em_andamento' ? 'selected' : ''; ?>>Em Andamento</option>
                        <option value="aprovado" <?php echo $filtroStatus === 'aprovado' ? 'selected' : ''; ?>>Aprovado</option>
                        <option value="reprovado" <?php echo $filtroStatus === 'reprovado' ? 'selected' : ''; ?>>Reprovado</option>
                    </select>
                </div>
                
                <button type="submit" class="btn-filter">Filtrar</button>
            </form>
        </div>
        
        <div class="table-card">
            <?php if (count($matriculas) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Aluno</th>
                            <th>Cadeira</th>
                            <th>Docente</th>
                            <th>Progresso</th>
                            <th>Nota Final</th>
                            <th>Status</th>
                            <th>Data Matrícula</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($matriculas as $mat): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($mat['aluno_nome']); ?></strong><br>
                                    <small style="color: #7f8c8d;"><?php echo htmlspecialchars($mat['aluno_email']); ?></small>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($mat['cadeira_nome']); ?></strong><br>
                                    <small style="color: #7f8c8d;">Código: <?php echo htmlspecialchars($mat['cadeira_codigo']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($mat['docente_nome']); ?></td>
                                <td>
                                    <div class="progress-bar-mini">
                                        <div class="progress-fill-mini" style="width: <?php echo $mat['progresso']; ?>%"></div>
                                    </div>
                                    <small style="color: #7f8c8d; font-size: 12px;"><?php echo $mat['progresso']; ?>%</small>
                                </td>
                                <td><?php echo $mat['nota_final'] ? number_format($mat['nota_final'], 2) : '-'; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $mat['status']; ?>">
                                        <?php 
                                        echo $mat['status'] === 'em_andamento' ? 'Em Andamento' : 
                                             ($mat['status'] === 'aprovado' ? 'Aprovado' : 'Reprovado'); 
                                        ?>
                                    </span>
                                </td>
                                <td><?php echo formatDate($mat['data_matricula']); ?></td>
                                <td>
                                    <form method="POST" style="display:inline;" 
                                          onsubmit="return confirm('Tem certeza que deseja cancelar esta matrícula?');">
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="id" value="<?php echo $mat['id']; ?>">
                                        <button type="submit" class="btn-action btn-cancel">Cancelar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📝</div>
                    <h3>Nenhuma matrícula encontrada</h3>
                    <p>Crie uma nova matrícula para começar</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modal Criar Matrícula -->
    <div id="createModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Nova Matrícula</h2>
                <button class="modal-close" onclick="closeModal('createModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="aluno_id">Aluno *</label>
                        <select id="aluno_id" name="aluno_id" required onchange="loadAlunoInfo()">
                            <option value="">Selecione um aluno...</option>
                            <?php foreach ($alunos as $aluno): ?>
                                <option value="<?php echo $aluno['id']; ?>">
                                    <?php echo htmlspecialchars($aluno['nome'] . ' (' . $aluno['email'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="cadeira_id">Cadeira *</label>
                        <select id="cadeira_id" name="cadeira_id" required onchange="loadDocentes()">
                            <option value="">Selecione uma cadeira...</option>
                            <?php foreach ($cadeiras as $cad): ?>
                                <option value="<?php echo $cad['id']; ?>">
                                    <?php echo htmlspecialchars($cad['nome'] . ' (' . $cad['codigo'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="docente_id">Docente Responsável *</label>
                        <select id="docente_id" name="docente_id" required>
                            <option value="">Selecione primeiro a cadeira...</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal('createModal')">Cancelar</button>
                    <button type="submit" class="btn-primary">Criar Matrícula</button>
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
        
        function loadDocentes() {
            const cadeiraId = document.getElementById('cadeira_id').value;
            const docenteSelect = document.getElementById('docente_id');
            
            if (!cadeiraId) {
                docenteSelect.innerHTML = '<option value="">Selecione primeiro a cadeira...</option>';
                return;
            }
            
            docenteSelect.innerHTML = '<option value="">Carregando...</option>';
            
            fetch('ajax_get_docentes.php?cadeira_id=' + cadeiraId)
                .then(response => response.json())
                .then(data => {
                    docenteSelect.innerHTML = '<option value="">Selecione um docente...</option>';
                    
                    if (data.length > 0) {
                        data.forEach(docente => {
                            const option = document.createElement('option');
                            option.value = docente.id;
                            option.textContent = docente.nome + ' (' + docente.email + ')';
                            docenteSelect.appendChild(option);
                        });
                    } else {
                        docenteSelect.innerHTML = '<option value="">Nenhum docente associado a esta cadeira</option>';
                    }
                })
                .catch(error => {
                    console.error('Erro ao carregar docentes:', error);
                    docenteSelect.innerHTML = '<option value="">Erro ao carregar docentes</option>';
                });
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