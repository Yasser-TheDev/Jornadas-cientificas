<?php
require_once '../config.php';
requireDocente();

$db = Database::getInstance()->getConnection();
$userId = getUserId();
$themeColor = getThemeColor('docente');

$questionarioId = isset($_GET['questionario']) ? intval($_GET['questionario']) : null;
$success = '';
$error = '';

if (!$questionarioId) {
    header('Location: questionarios.php');
    exit();
}

// Verificar se o questionário pertence ao docente
$stmt = $db->prepare("
    SELECT q.*, a.titulo as aula_titulo, c.nome as cadeira_nome, c.id as cadeira_id
    FROM questionarios q
    INNER JOIN aulas a ON q.aula_id = a.id
    INNER JOIN cadeiras c ON a.cadeira_id = c.id
    INNER JOIN docente_cadeira dc ON c.id = dc.cadeira_id
    WHERE q.id = ? AND dc.docente_id = ?
");
$stmt->execute([$questionarioId, $userId]);
$questionario = $stmt->fetch();

if (!$questionario) {
    header('Location: questionarios.php');
    exit();
}

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_question') {
        $pergunta = trim($_POST['pergunta'] ?? '');
        $tipo = sanitize($_POST['tipo'] ?? 'multipla_escolha');
        $pontos = floatval($_POST['pontos'] ?? 1.00);
        
        if (empty($pergunta)) {
            $error = 'A pergunta é obrigatória.';
        } else {
            try {
                // Buscar próxima ordem
                $stmt = $db->prepare("SELECT COALESCE(MAX(ordem), 0) + 1 as proxima_ordem FROM questoes WHERE questionario_id = ?");
                $stmt->execute([$questionarioId]);
                $ordem = $stmt->fetch()['proxima_ordem'];
                
                $stmt = $db->prepare("
                    INSERT INTO questoes (questionario_id, pergunta, tipo, pontos, ordem)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$questionarioId, $pergunta, $tipo, $pontos, $ordem]);
                $questaoId = $db->lastInsertId();
                
                // Adicionar opções (se for múltipla escolha ou V/F)
                if ($tipo === 'multipla_escolha') {
                    for ($i = 1; $i <= 4; $i++) {
                        $textoOpcao = trim($_POST["opcao_$i"] ?? '');
                        $correta = isset($_POST["correta_$i"]) ? 1 : 0;
                        
                        if (!empty($textoOpcao)) {
                            $stmt = $db->prepare("
                                INSERT INTO opcoes_resposta (questao_id, texto_opcao, correta, ordem)
                                VALUES (?, ?, ?, ?)
                            ");
                            $stmt->execute([$questaoId, $textoOpcao, $correta, $i]);
                        }
                    }
                } elseif ($tipo === 'verdadeiro_falso') {
                    $respostaCorreta = $_POST['resposta_vf'] ?? 'verdadeiro';
                    
                    $stmt = $db->prepare("
                        INSERT INTO opcoes_resposta (questao_id, texto_opcao, correta, ordem)
                        VALUES (?, 'Verdadeiro', ?, 1), (?, 'Falso', ?, 2)
                    ");
                    $stmt->execute([
                        $questaoId, 
                        $respostaCorreta === 'verdadeiro' ? 1 : 0,
                        $questaoId,
                        $respostaCorreta === 'falso' ? 1 : 0
                    ]);
                }
                
                $success = 'Questão adicionada com sucesso!';
            } catch (PDOException $e) {
                $error = 'Erro ao adicionar questão.';
            }
        }
    }
    
    elseif ($_POST['action'] === 'delete_question') {
        $questaoId = intval($_POST['questao_id'] ?? 0);
        try {
            $stmt = $db->prepare("DELETE FROM questoes WHERE id = ? AND questionario_id = ?");
            $stmt->execute([$questaoId, $questionarioId]);
            $success = 'Questão deletada com sucesso!';
        } catch (PDOException $e) {
            $error = 'Erro ao deletar questão.';
        }
    }
}

// Buscar questões existentes
$stmt = $db->prepare("SELECT * FROM questoes WHERE questionario_id = ? ORDER BY ordem");
$stmt->execute([$questionarioId]);
$questoes = $stmt->fetchAll();

// Buscar opções de cada questão
foreach ($questoes as $index => $questao) {
    $stmt = $db->prepare("SELECT * FROM opcoes_resposta WHERE questao_id = ? ORDER BY ordem");
    $stmt->execute([$questao['id']]);
    $opcoes = $stmt->fetchAll();
    $questoes[$index]['opcoes'] = $opcoes ?: []; // garante que sempre exista a chave
}

?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Questões - <?php echo SITE_NAME; ?></title>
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
        
        .content-wrapper {
            display: grid;
            grid-template-columns: 1fr 500px;
            gap: 30px;
        }
        
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .page-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .page-header h1 {
            color: #2c3e50;
            margin-bottom: 5px;
            font-size: 26px;
        }
        
        .page-header p {
            color: #7f8c8d;
            font-size: 14px;
        }
        
        .questoes-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .questao-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .questao-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }
        
        .questao-numero {
            width: 35px;
            height: 35px;
            background: <?php echo $themeColor; ?>;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            flex-shrink: 0;
        }
        
        .questao-info {
            flex: 1;
            margin: 0 20px;
        }
        
        .questao-tipo {
            display: inline-block;
            padding: 4px 10px;
            background: #e9ecef;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        
        .questao-pergunta {
            color: #2c3e50;
            font-size: 16px;
            font-weight: 600;
            line-height: 1.5;
        }
        
        .questao-pontos {
            color: #7f8c8d;
            font-size: 13px;
            margin-top: 5px;
        }
        
        .btn-delete-small {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 14px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
        }
        
        .btn-delete-small:hover {
            background: #c82333;
        }
        
        .opcoes-list {
            margin-top: 15px;
            padding-left: 55px;
        }
        
        .opcao-item {
            padding: 10px 15px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .opcao-item.correta {
            background: #d4edda;
            border: 2px solid #28a745;
        }
        
        .opcao-icon {
            font-size: 16px;
        }
        
        .opcao-texto {
            flex: 1;
            color: #2c3e50;
            font-size: 14px;
        }
        
        .add-question-panel {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: sticky;
            top: 90px;
            max-height: calc(100vh - 110px);
            overflow-y: auto;
        }
        
        .add-question-panel h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 14px;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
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
            gap: 10px;
        }
        
        .opcoes-inputs {
            display: none;
        }
        
        .opcoes-inputs.active {
            display: block;
        }
        
        .opcao-input-group {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            align-items: center;
        }
        
        .opcao-input-group input[type="text"] {
            flex: 1;
        }
        
        .opcao-input-group input[type="checkbox"],
        .opcao-input-group input[type="radio"] {
            width: auto;
            cursor: pointer;
        }
        
        .btn-primary {
            background: <?php echo $themeColor; ?>;
            color: white;
            border: none;
            padding: 14px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: all 0.3s;
            width: 100%;
        }
        
        .btn-primary:hover {
            opacity: 0.9;
        }
        
        .alert {
            padding: 14px 18px;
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
            margin-bottom: 15px;
        }
        
        @media (max-width: 1024px) {
            .content-wrapper {
                grid-template-columns: 1fr;
            }
            
            .add-question-panel {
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
            <div class="navbar-brand">Criar Questões</div>
            <a href="questionarios.php?cadeira=<?php echo $questionario['cadeira_id']; ?>" class="btn-back">← Voltar</a>
        </div>
    </nav>
    
    <div class="container">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="content-wrapper">
            <!-- Lista de Questões -->
            <div class="main-content">
                <div class="page-header">
                    <h1><?php echo htmlspecialchars($questionario['titulo']); ?></h1>
                    <p>Aula: <?php echo htmlspecialchars($questionario['aula_titulo']); ?> • <?php echo count($questoes); ?> questões</p>
                </div>
                
                <?php if (count($questoes) > 0): ?>
                    <div class="questoes-list">
                        <?php foreach ($questoes as $index => $questao): ?>
                            <div class="questao-card">
                                <div class="questao-header">
                                    <div class="questao-numero"><?php echo $index + 1; ?></div>
                                    <div class="questao-info">
                                        <span class="questao-tipo">
                                            <?php 
                                            echo $questao['tipo'] === 'multipla_escolha' ? 'Múltipla Escolha' : 
                                                 ($questao['tipo'] === 'verdadeiro_falso' ? 'Verdadeiro/Falso' : 'Dissertativa'); 
                                            ?>
                                        </span>
                                        <div class="questao-pergunta"><?php echo htmlspecialchars($questao['pergunta']); ?></div>
                                        <div class="questao-pontos">Pontos: <?php echo number_format($questao['pontos'], 2); ?></div>
                                    </div>
                                    <form method="POST" style="display:inline;" 
                                          onsubmit="return confirm('Deletar esta questão?');">
                                        <input type="hidden" name="action" value="delete_question">
                                        <input type="hidden" name="questao_id" value="<?php echo $questao['id']; ?>">
                                        <button type="submit" class="btn-delete-small">🗑️</button>
                                    </form>
                                </div>
                                
                                <?php if (count($questao['opcoes']) > 0): ?>
                                    <div class="opcoes-list">
                                        <?php foreach ($questao['opcoes'] as $opcao): ?>
                                            <div class="opcao-item <?php echo $opcao['correta'] ? 'correta' : ''; ?>">
                                                <span class="opcao-icon"><?php echo $opcao['correta'] ? '✓' : '○'; ?></span>
                                                <span class="opcao-texto"><?php echo htmlspecialchars($opcao['texto_opcao']); ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="questao-card">
                        <div class="empty-state">
                            <div class="empty-state-icon">❓</div>
                            <h3>Nenhuma Questão Criada</h3>
                            <p>Use o painel ao lado para adicionar questões</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Painel Adicionar Questão -->
            <div class="add-question-panel">
                <h2>➕ Nova Questão</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="add_question">
                    
                    <div class="form-group">
                        <label for="tipo">Tipo de Questão</label>
                        <select id="tipo" name="tipo" required onchange="toggleOpcoes(this.value)">
                            <option value="multipla_escolha">Múltipla Escolha</option>
                            <option value="verdadeiro_falso">Verdadeiro/Falso</option>
                            <option value="dissertativa">Dissertativa</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="pergunta">Pergunta *</label>
                        <textarea id="pergunta" name="pergunta" required placeholder="Digite a pergunta..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="pontos">Pontos</label>
                        <input type="number" id="pontos" name="pontos" step="0.5" min="0" value="1.00">
                    </div>
                    
                    <!-- Opções Múltipla Escolha -->
                    <div id="opcoes_multipla" class="opcoes-inputs active">
                        <label>Opções (marque a correta)</label>
                        <?php for($i = 1; $i <= 4; $i++): ?>
                            <div class="opcao-input-group">
                                <input type="text" name="opcao_<?php echo $i; ?>" placeholder="Opção <?php echo $i; ?>">
                                <input type="checkbox" name="correta_<?php echo $i; ?>" title="Resposta correta">
                            </div>
                        <?php endfor; ?>
                    </div>
                    
                    <!-- Opções Verdadeiro/Falso -->
                    <div id="opcoes_vf" class="opcoes-inputs">
                        <label>Resposta Correta</label>
                        <div style="display: flex; gap: 20px; margin-top: 10px;">
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                <input type="radio" name="resposta_vf" value="verdadeiro" checked>
                                <span>Verdadeiro</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                <input type="radio" name="resposta_vf" value="falso">
                                <span>Falso</span>
                            </label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-primary">Adicionar Questão</button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function toggleOpcoes(tipo) {
            document.getElementById('opcoes_multipla').classList.remove('active');
            document.getElementById('opcoes_vf').classList.remove('active');
            
            if (tipo === 'multipla_escolha') {
                document.getElementById('opcoes_multipla').classList.add('active');
            } else if (tipo === 'verdadeiro_falso') {
                document.getElementById('opcoes_vf').classList.add('active');
            }
        }
    </script>
</body>
</html>