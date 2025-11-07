<?php
require_once '../config.php';
requireAluno();

$db = Database::getInstance()->getConnection();
$userId = getUserId();
$themeColor = getThemeColor('aluno');

$exameId = isset($_GET['id']) ? intval($_GET['id']) : null;

if (!$exameId) {
    header('Location: avaliacoes.php');
    exit();
}

// Buscar exame e verificar permissão
$stmt = $db->prepare("
    SELECT e.*, c.nome as cadeira_nome, c.id as cadeira_id
    FROM exames e
    INNER JOIN cadeiras c ON e.cadeira_id = c.id
    INNER JOIN matriculas m ON c.id = m.cadeira_id
    WHERE e.id = ? AND m.aluno_id = ?
");
$stmt->execute([$exameId, $userId]);
$exame = $stmt->fetch();

if (!$exame) {
    header('Location: avaliacoes.php');
    exit();
}

// Verificar tentativas
$stmt = $db->prepare("SELECT COUNT(*) as total FROM tentativas_exame WHERE exame_id = ? AND aluno_id = ?");
$stmt->execute([$exameId, $userId]);
$tentativasRealizadas = $stmt->fetch()['total'];

if ($tentativasRealizadas >= $exame['tentativas_permitidas']) {
    setFlashMessage('Você já esgotou todas as tentativas deste exame.', 'error');
    header('Location: avaliacoes.php?cadeira=' . $exame['cadeira_id']);
    exit();
}

// Verificar disponibilidade
$dataAtual = time();
$dataDisponivel = $exame['data_disponivel'] ? strtotime($exame['data_disponivel']) : 0;
$dataLimite = $exame['data_limite'] ? strtotime($exame['data_limite']) : PHP_INT_MAX;

if ($dataAtual < $dataDisponivel || $dataAtual > $dataLimite) {
    setFlashMessage('Este exame não está disponível no momento.', 'error');
    header('Location: avaliacoes.php?cadeira=' . $exame['cadeira_id']);
    exit();
}

// Processar submissão
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit') {
    try {
        // Criar tentativa
        $stmt = $db->prepare("
            INSERT INTO tentativas_exame (aluno_id, exame_id, tentativa_numero, data_inicio)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$userId, $exameId, $tentativasRealizadas + 1]);
        $tentativaId = $db->lastInsertId();
        
        // Buscar questões
        $stmt = $db->prepare("SELECT * FROM questoes_exame WHERE exame_id = ? ORDER BY ordem");
        $stmt->execute([$exameId]);
        $questoes = $stmt->fetchAll();
        
        $pontosTotais = 0;
        $pontosObtidos = 0;
        
        foreach ($questoes as $questao) {
            $pontosTotais += $questao['pontos'];
            $respostaId = isset($_POST['resposta_' . $questao['id']]) ? intval($_POST['resposta_' . $questao['id']]) : null;
            
            if ($respostaId) {
                // Verificar se resposta está correta
                $stmt = $db->prepare("SELECT correta FROM opcoes_exame WHERE id = ?");
                $stmt->execute([$respostaId]);
                $opcao = $stmt->fetch();
                
                $pontos = ($opcao && $opcao['correta']) ? $questao['pontos'] : 0;
                $pontosObtidos += $pontos;
            }
        }
        
        // Calcular nota final (0-20)
        $nota = $pontosTotais > 0 ? ($pontosObtidos / $pontosTotais) * 20 : 0;
        $aprovado = $nota >= $exame['nota_minima'] ? 1 : 0;
        
        // Atualizar tentativa
        $stmt = $db->prepare("
            UPDATE tentativas_exame 
            SET nota = ?, data_conclusao = NOW(), aprovado = ?
            WHERE id = ?
        ");
        $stmt->execute([$nota, $aprovado, $tentativaId]);
        
        // Se aprovado, tentar gerar certificado
        if ($aprovado) {
            require_once '../api/gerar_certificado.php';
            gerarCertificado($userId, $exame['cadeira_id']);
        }
        
        setFlashMessage('Exame concluído! Nota: ' . number_format($nota, 2), $aprovado ? 'success' : 'error');
        header('Location: avaliacoes.php?cadeira=' . $exame['cadeira_id']);
        exit();
        
    } catch (PDOException $e) {
        $error = 'Erro ao processar exame.';
    }
}

// Buscar questões do exame
$stmt = $db->prepare("SELECT * FROM questoes_exame WHERE exame_id = ? ORDER BY ordem");
$stmt->execute([$exameId]);
$questoes = $stmt->fetchAll();

// Buscar opções para cada questão
foreach ($questoes as &$questao) {
    $stmt = $db->prepare("SELECT * FROM opcoes_exame WHERE questao_exame_id = ? ORDER BY ordem");
    $stmt->execute([$questao['id']]);
    $questao['opcoes'] = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exame Final - <?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .navbar {
            background: rgba(0,0,0,0.3);
            backdrop-filter: blur(10px);
            color: white;
            padding: 0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .navbar-content {
            max-width: 1000px;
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
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .exam-badge {
            background: #ffc107;
            color: #333;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .timer {
            background: rgba(255,255,255,0.2);
            padding: 12px 25px;
            border-radius: 10px;
            font-size: 24px;
            font-weight: bold;
        }
        
        .timer.warning {
            background: #ffc107;
            color: #333;
            animation: pulse 1s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .exam-header {
            background: white;
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            text-align: center;
        }
        
        .exam-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        
        .exam-header h1 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 32px;
        }
        
        .exam-meta {
            color: #7f8c8d;
            font-size: 15px;
            display: flex;
            justify-content: center;
            gap: 25px;
            flex-wrap: wrap;
        }
        
        .exam-warning {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
            color: #333;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(255,193,7,0.3);
        }
        
        .exam-warning h3 {
            margin-bottom: 10px;
            font-size: 20px;
        }
        
        .exam-warning ul {
            margin-left: 20px;
        }
        
        .exam-warning li {
            margin-bottom: 8px;
        }
        
        .questao-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            border: 3px solid transparent;
            transition: all 0.3s;
        }
        
        .questao-card:hover {
            border-color: #667eea;
        }
        
        .questao-header {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .questao-numero {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 22px;
            flex-shrink: 0;
            box-shadow: 0 4px 15px rgba(102,126,234,0.4);
        }
        
        .questao-content {
            flex: 1;
        }
        
        .questao-tipo {
            display: inline-block;
            padding: 5px 14px;
            background: #e9ecef;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 12px;
        }
        
        .questao-pergunta {
            color: #2c3e50;
            font-size: 19px;
            font-weight: 600;
            line-height: 1.6;
            margin-bottom: 8px;
        }
        
        .questao-pontos {
            color: #7f8c8d;
            font-size: 14px;
            font-weight: 600;
        }
        
        .opcoes-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: 20px;
        }
        
        .opcao-item {
            position: relative;
        }
        
        .opcao-item input[type="radio"] {
            position: absolute;
            opacity: 0;
            cursor: pointer;
        }
        
        .opcao-label {
            display: block;
            padding: 18px 22px;
            background: #f8f9fa;
            border: 3px solid #e0e0e0;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 16px;
            color: #2c3e50;
        }
        
        .opcao-item input[type="radio"]:checked + .opcao-label {
            background: linear-gradient(135deg, #667eea15 0%, #764ba215 100%);
            border-color: #667eea;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(102,126,234,0.2);
        }
        
        .opcao-label:hover {
            background: #e9ecef;
            border-color: #ced4da;
            transform: translateX(5px);
        }
        
        .submit-section {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            text-align: center;
        }
        
        .final-warning {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
        }
        
        .final-warning h3 {
            margin-bottom: 10px;
            font-size: 22px;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            padding: 20px 60px;
            border-radius: 15px;
            cursor: pointer;
            font-size: 20px;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 8px 25px rgba(40,167,69,0.4);
        }
        
        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(40,167,69,0.5);
        }
        
        @media (max-width: 768px) {
            .questao-header {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand">
                ⭐ EXAME FINAL
                <span class="exam-badge">Em Andamento</span>
            </div>
            <div class="timer" id="timer"><?php echo $exame['tempo_limite']; ?>:00</div>
        </div>
    </nav>
    
    <div class="container">
        <div class="exam-header">
            <div class="exam-icon">🎯</div>
            <h1><?php echo htmlspecialchars($exame['titulo']); ?></h1>
            <div class="exam-meta">
                <span>📚 <?php echo htmlspecialchars($exame['cadeira_nome']); ?></span>
                <span>❓ <?php echo count($questoes); ?> questões</span>
                <span>🎯 Nota mínima: <?php echo number_format($exame['nota_minima'], 1); ?></span>
                <span>🔄 Tentativa <?php echo $tentativasRealizadas + 1; ?>/<?php echo $exame['tentativas_permitidas']; ?></span>
            </div>
        </div>
        
        <div class="exam-warning">
            <h3>⚠️ ATENÇÃO - Este é o Exame Final!</h3>
            <ul>
                <li>Este exame vale para sua nota final da cadeira</li>
                <li>Você tem <?php echo $exame['tempo_limite']; ?> minutos para completar</li>
                <li>Não é possível pausar ou voltar depois de iniciar</li>
                <li>Certifique-se de ter uma conexão estável</li>
                <li>Leia todas as questões com atenção</li>
            </ul>
        </div>
        
        <form method="POST" id="examForm">
            <input type="hidden" name="action" value="submit">
            
            <?php foreach ($questoes as $index => $questao): ?>
                <div class="questao-card">
                    <div class="questao-header">
                        <div class="questao-numero"><?php echo $index + 1; ?></div>
                        <div class="questao-content">
                            <span class="questao-tipo">
                                <?php 
                                echo $questao['tipo'] === 'multipla_escolha' ? 'Múltipla Escolha' : 
                                     ($questao['tipo'] === 'verdadeiro_falso' ? 'Verdadeiro/Falso' : 'Dissertativa'); 
                                ?>
                            </span>
                            <div class="questao-pergunta"><?php echo htmlspecialchars($questao['pergunta']); ?></div>
                            <div class="questao-pontos">⭐ Vale <?php echo number_format($questao['pontos'], 2); ?> pontos</div>
                        </div>
                    </div>
                    
                    <?php if (count($questao['opcoes']) > 0): ?>
                        <div class="opcoes-list">
                            <?php foreach ($questao['opcoes'] as $opcao): ?>
                                <div class="opcao-item">
                                    <input type="radio" 
                                           id="opcao_<?php echo $opcao['id']; ?>" 
                                           name="resposta_<?php echo $questao['id']; ?>" 
                                           value="<?php echo $opcao['id']; ?>"
                                           required>
                                    <label for="opcao_<?php echo $opcao['id']; ?>" class="opcao-label">
                                        <?php echo htmlspecialchars($opcao['texto_opcao']); ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            
            <div class="submit-section">
                <div class="final-warning">
                    <h3>🚨 ÚLTIMA VERIFICAÇÃO</h3>
                    <p>Ao submeter, suas respostas serão enviadas e não poderão ser alteradas.</p>
                    <p><strong>Revise todas as questões antes de finalizar!</strong></p>
                </div>
                
                <button type="submit" class="btn-submit" onclick="return confirm('🎯 TEM CERTEZA QUE DESEJA FINALIZAR O EXAME?\n\nEsta ação não pode ser desfeita!\n\nClique em OK para submeter ou CANCELAR para revisar.');">
                    ✓ FINALIZAR EXAME FINAL
                </button>
            </div>
        </form>
    </div>
    
    <script>
        // Timer
        let tempoRestante = <?php echo $exame['tempo_limite'] * 60; ?>;
        const timerElement = document.getElementById('timer');
        
        function updateTimer() {
            const minutos = Math.floor(tempoRestante / 60);
            const segundos = tempoRestante % 60;
            timerElement.textContent = minutos + ':' + (segundos < 10 ? '0' : '') + segundos;
            
            if (tempoRestante <= 300) {
                timerElement.classList.add('warning');
            }
            
            if (tempoRestante <= 0) {
                alert('⏰ TEMPO ESGOTADO!\n\nO exame será submetido automaticamente.');
                document.getElementById('examForm').submit();
                return;
            }
            
            tempoRestante--;
        }
        
        setInterval(updateTimer, 1000);
        
        // Prevenir sair da página
        window.addEventListener('beforeunload', function (e) {
            e.preventDefault();
            e.returnValue = 'Você perderá todo o progresso do exame!';
        });
        
        // Alertas periódicos
        setTimeout(() => {
            if (tempoRestante > 0) {
                alert('⏰ Atenção: Metade do tempo já passou!');
            }
        }, (<?php echo $exame['tempo_limite']; ?> * 60 * 1000) / 2);
    </script>
</body>
</html>