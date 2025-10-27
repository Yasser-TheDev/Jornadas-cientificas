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
        
        // Criar utilizador
        if ($_POST['action'] === 'create') {
            $nome = sanitize($_POST['nome'] ?? '');
            $email = sanitize($_POST['email'] ?? '');
            $tipo = sanitize($_POST['tipo'] ?? '');
            $senha = $_POST['senha'] ?? '';
            
            if (empty($nome) || empty($email) || empty($tipo) || empty($senha)) {
                $error = 'Todos os campos são obrigatórios.';
            } elseif (!in_array($tipo, ['docente', 'aluno'])) {
                $error = 'Tipo de utilizador inválido.';
            } elseif (strlen($senha) < 6) {
                $error = 'A senha deve ter pelo menos 6 caracteres.';
            } else {
                try {
                    // Verificar se email já existe
                    $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = ?");
                    $stmt->execute([$email]);
                    if ($stmt->fetch()) {
                        $error = 'Este email já está registado.';
                    } else {
                        $hashedPassword = password_hash($senha, PASSWORD_DEFAULT);
                        $stmt = $db->prepare("INSERT INTO usuarios (nome, email, senha, tipo) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$nome, $email, $hashedPassword, $tipo]);
                        $success = 'Utilizador criado com sucesso!';
                    }
                } catch (PDOException $e) {
                    $error = 'Erro ao criar utilizador.';
                }
            }
        }
        
        // Editar utilizador
        elseif ($_POST['action'] === 'edit') {
            $id = intval($_POST['id'] ?? 0);
            $nome = sanitize($_POST['nome'] ?? '');
            
            if ($id === getUserId()) {
                $error = 'Não pode editar sua própria conta por aqui.';
            } elseif (empty($nome)) {
                $error = 'O nome é obrigatório.';
            } else {
                try {
                    $stmt = $db->prepare("UPDATE usuarios SET nome = ? WHERE id = ? AND tipo != 'admin'");
                    $stmt->execute([$nome, $id]);
                    $success = 'Utilizador atualizado com sucesso!';
                } catch (PDOException $e) {
                    $error = 'Erro ao atualizar utilizador.';
                }
            }
        }
        
        // Redefinir senha
        elseif ($_POST['action'] === 'reset_password') {
            $id = intval($_POST['id'] ?? 0);
            $novaSenha = $_POST['nova_senha'] ?? '';
            
            if ($id === getUserId()) {
                $error = 'Use a página de perfil para alterar sua senha.';
            } elseif (empty($novaSenha) || strlen($novaSenha) < 6) {
                $error = 'A senha deve ter pelo menos 6 caracteres.';
            } else {
                try {
                    $hashedPassword = password_hash($novaSenha, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("UPDATE usuarios SET senha = ? WHERE id = ? AND tipo != 'admin'");
                    $stmt->execute([$hashedPassword, $id]);
                    $success = 'Senha redefinida com sucesso!';
                } catch (PDOException $e) {
                    $error = 'Erro ao redefinir senha.';
                }
            }
        }
        
        // Desativar/Ativar utilizador
        elseif ($_POST['action'] === 'toggle_status') {
            $id = intval($_POST['id'] ?? 0);
            
            if ($id === getUserId()) {
                $error = 'Não pode desativar sua própria conta.';
            } else {
                try {
                    $stmt = $db->prepare("UPDATE usuarios SET ativo = NOT ativo WHERE id = ? AND tipo != 'admin'");
                    $stmt->execute([$id]);
                    $success = 'Status do utilizador alterado!';
                } catch (PDOException $e) {
                    $error = 'Erro ao alterar status.';
                }
            }
        }
    }
}

// Buscar utilizadores
$filtroTipo = $_GET['tipo'] ?? 'todos';
$pesquisa = sanitize($_GET['pesquisa'] ?? '');

$query = "SELECT * FROM usuarios WHERE tipo != 'admin'";
$params = [];

if ($filtroTipo !== 'todos') {
    $query .= " AND tipo = ?";
    $params[] = $filtroTipo;
}

if (!empty($pesquisa)) {
    $query .= " AND (nome LIKE ? OR email LIKE ?)";
    $params[] = "%$pesquisa%";
    $params[] = "%$pesquisa%";
}

$query .= " ORDER BY criado_em DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$usuarios = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Utilizadores - <?php echo SITE_NAME; ?></title>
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
        
        .btn-filter:hover {
            opacity: 0.9;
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
        
        .status-ativo {
            background: #d4edda;
            color: #155724;
        }
        
        .status-inativo {
            background: #f8d7da;
            color: #721c24;
        }
        
        .tipo-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .tipo-docente {
            background: #d4f4dd;
            color: #1e7e34;
        }
        
        .tipo-aluno {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .actions {
            display: flex;
            gap: 10px;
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
        }
        
        .btn-edit {
            background: #17a2b8;
            color: white;
        }
        
        .btn-edit:hover {
            background: #138496;
        }
        
        .btn-reset {
            background: #ffc107;
            color: #333;
        }
        
        .btn-reset:hover {
            background: #e0a800;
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
            animation: fadeIn 0.3s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .modal-content {
            background: white;
            max-width: 600px;
            margin: 50px auto;
            border-radius: 15px;
            padding: 0;
            animation: slideDown 0.3s;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: <?php echo $themeColor; ?>;
            box-shadow: 0 0 0 3px rgba(47, 47, 47, 0.1);
        }
        
        .form-group small {
            display: block;
            margin-top: 5px;
            color: #7f8c8d;
            font-size: 13px;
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
                min-width: 800px;
            }
            
            .header-section {
                flex-direction: column;
                align-items: stretch;
            }
            
            .btn-primary {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand">Gestão de Utilizadores</div>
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
            <h1>Utilizadores</h1>
            <button onclick="openModal('createModal')" class="btn-primary">+ Criar Utilizador</button>
        </div>
        
        <div class="filters-card">
            <form method="GET" class="filters-form">
                <div class="filter-group">
                    <label for="tipo">Tipo de Utilizador</label>
                    <select id="tipo" name="tipo">
                        <option value="todos" <?php echo $filtroTipo === 'todos' ? 'selected' : ''; ?>>Todos</option>
                        <option value="docente" <?php echo $filtroTipo === 'docente' ? 'selected' : ''; ?>>Docentes</option>
                        <option value="aluno" <?php echo $filtroTipo === 'aluno' ? 'selected' : ''; ?>>Alunos</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="pesquisa">Pesquisar</label>
                    <input type="text" id="pesquisa" name="pesquisa" 
                           placeholder="Nome ou email..." 
                           value="<?php echo htmlspecialchars($pesquisa); ?>">
                </div>
                
                <button type="submit" class="btn-filter">Filtrar</button>
            </form>
        </div>
        
        <div class="table-card">
            <?php if (count($usuarios) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Email</th>
                            <th>Tipo</th>
                            <th>Status</th>
                            <th>Criado em</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $user): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($user['nome']); ?></strong></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="tipo-badge tipo-<?php echo $user['tipo']; ?>">
                                        <?php echo $user['tipo'] === 'docente' ? 'Docente' : 'Aluno'; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $user['ativo'] ? 'ativo' : 'inativo'; ?>">
                                        <?php echo $user['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                    </span>
                                </td>
                                <td><?php echo formatDate($user['criado_em']); ?></td>
                                <td>
                                    <div class="actions">
                                        <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($user)); ?>)" 
                                                class="btn-action btn-edit">Editar</button>
                                        <button onclick="openResetModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['nome']); ?>')" 
                                                class="btn-action btn-reset">Redefinir Senha</button>
                                        <form method="POST" style="display:inline;" 
                                              onsubmit="return confirm('Tem certeza que deseja <?php echo $user['ativo'] ? 'desativar' : 'ativar'; ?> este utilizador?');">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn-action btn-toggle">
                                                <?php echo $user['ativo'] ? 'Desativar' : 'Ativar'; ?>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">👥</div>
                    <h3>Nenhum utilizador encontrado</h3>
                    <p>Crie um novo utilizador para começar</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modal Criar Utilizador -->
    <div id="createModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Criar Novo Utilizador</h2>
                <button class="modal-close" onclick="closeModal('createModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="create_nome">Nome Completo *</label>
                        <input type="text" id="create_nome" name="nome" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="create_email">Email *</label>
                        <input type="email" id="create_email" name="email" required>
                        <small>Este será o email de acesso do utilizador</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="create_tipo">Tipo de Utilizador *</label>
                        <select id="create_tipo" name="tipo" required>
                            <option value="">Selecione...</option>
                            <option value="docente">Docente</option>
                            <option value="aluno">Aluno</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="create_senha">Senha *</label>
                        <input type="password" id="create_senha" name="senha" required minlength="6">
                        <small>Mínimo de 6 caracteres</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal('createModal')">Cancelar</button>
                    <button type="submit" class="btn-primary">Criar Utilizador</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal Editar Utilizador -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Editar Utilizador</h2>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" id="edit_id" name="id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_nome">Nome Completo *</label>
                        <input type="text" id="edit_nome" name="nome" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_email">Email</label>
                        <input type="email" id="edit_email" disabled>
                        <small>O email não pode ser alterado</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_tipo">Tipo</label>
                        <input type="text" id="edit_tipo" disabled>
                        <small>O tipo de utilizador não pode ser alterado</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal('editModal')">Cancelar</button>
                    <button type="submit" class="btn-primary">Salvar Alterações</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal Redefinir Senha -->
    <div id="resetModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Redefinir Senha</h2>
                <button class="modal-close" onclick="closeModal('resetModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" id="reset_id" name="id">
                <div class="modal-body">
                    <p>Redefinindo senha para: <strong id="reset_nome"></strong></p>
                    <br>
                    <div class="form-group">
                        <label for="reset_senha">Nova Senha *</label>
                        <input type="password" id="reset_senha" name="nova_senha" required minlength="6">
                        <small>Mínimo de 6 caracteres</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal('resetModal')">Cancelar</button>
                    <button type="submit" class="btn-primary">Redefinir Senha</button>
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
        
        function openEditModal(user) {
            document.getElementById('edit_id').value = user.id;
            document.getElementById('edit_nome').value = user.nome;
            document.getElementById('edit_email').value = user.email;
            document.getElementById('edit_tipo').value = user.tipo === 'docente' ? 'Docente' : 'Aluno';
            openModal('editModal');
        }
        
        function openResetModal(id, nome) {
            document.getElementById('reset_id').value = id;
            document.getElementById('reset_nome').textContent = nome;
            document.getElementById('reset_senha').value = '';
            openModal('resetModal');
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