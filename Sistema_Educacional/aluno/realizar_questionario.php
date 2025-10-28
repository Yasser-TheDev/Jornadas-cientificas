<?php
require_once '../config.php';
requireAluno();

$db = Database::getInstance()->getConnection();
$userId = getUserId();
$themeColor = getThemeColor('aluno');

$questionarioId = isset($_GET['id']) ? intval($_GET['id']) : null;

if (!$questionarioId) {
    header('Location: avaliacoes.php');
    exit();
}

// Buscar questionário e verificar permissão
$stmt = $db->prepare("
    SELECT q.*, a.titulo as aula_titulo, c.nome as cadeira_nome, c.id as cadeira_id
    FROM questionarios q
    INNER JOIN aulas a ON q.aula_id = a.id
    INNER JOIN cadeiras c ON a.cadeira_id = c.id
    INNER JOIN matriculas m ON c.id = m.cadeira_id
    WHERE q.id = ? AND m.aluno_id = ?
");
$stmt->execute([$questionarioId, $userId]);
$questionario = $stmt->fetch();

if (!$questionario) {
    header('Location: avaliacoes.php');
    exit();
}

// Verificar tentativas
$stmt = $db->prepare("SELECT COUNT(*) as total FROM tentativas_questionario WHERE questionario_id = ? AND aluno_id = ?");
$stmt->execute([$questionarioId, $userId]);
$tentativasRealizadas = $stmt->fetch()['total'];

if ($tentativasRealizadas >= $questionario['tentativas_permitidas']) {
    setFlashMessage('Você já esgotou todas as tentativas deste questionário.', 'error');
    header('Location: avaliacoes.php?cadeira=' . $questionario['cadeira_id']);
    exit();
}

// Processar submissão
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit') {
    try {
        // Criar tentativa
        $stmt = $db->prepare("
            INSERT INTO tentativas_questionario (aluno_id, questionario_id, tentativa_numero, data_inicio)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$userId, $questionarioId, $tentativasRealizadas + 1]);
        $tentativaId = $db->lastInsertId();
        
        // Buscar questões
        $stmt = $db->prepare("SELECT * FROM questoes WHERE questionario_id = ? ORDER BY ordem");
        $stmt->execute([$questionarioId]);
        $questoes = $stmt->fetchAll();
        
        $pontosTotais = 0;
        $pontosObtidos = 0;
        
        foreach ($questoes as $questao) {
            $pontosTotais += $questao['pontos'];
            $respostaId = isset($_POST['resposta_' . $questao['id']]) ? intval($_POST['resposta_' . $questao['id']]) : null;
            
            if ($respostaId) {
                // Verificar se resposta está correta
                $stmt = $db->prepare("SELECT correta FROM opcoes_resposta WHERE id = ?");
                $stmt->execute([$respostaId]);
                $opcao = $stmt->fetch();
                
                $pontos = ($opcao && $opcao['correta']) ? $questao['pontos'] : 0;
                $pontosObtidos += $pontos;
                
                // Salvar resposta
                $stmt = $db->prepare("
                    INSERT INTO respostas_aluno (aluno_id, questao_id, opcao_id, pontos_obtidos)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$userId, $questao['id'], $respostaId, $pontos]);
            }
        }
        
        // Calcular nota final (0-20)
        $nota = $pontosTotais > 0 ? ($pontosObtidos / $pontosTotais) * 20 : 0;
        $aprovado = $nota >= $questionario['nota_minima'] ? 1 : 0;
        
        // Atualizar tentativa
        $stmt = $db->prepare("
            UPDATE tentativas_questionario 
            SET nota = ?, data_conclusao = NOW(), aprovado = ?
            WHERE id = ?
        ");
        $stmt->execute([$nota, $aprovado, $tentativaId]);
        
        setFlashMessage('Questionário concluído! Nota: ' . number_format($nota, 2), $aprovado ? 'success' : 'error');
        header('Location: ver_resultado_questionario.php?id=' . $tentativaId);
        exit();
        
    } catch (PDOException $e) {
        $error = 'Erro ao processar questionário.';
    }
}

// Buscar questões do questionário
$stmt = $db->prepare("SELECT * FROM questoes WHERE questionario_id = ? ORDER BY ordem");
$stmt->execute([$questionarioId]);
$questoes = $stmt->fetchAll();

// Buscar opções para cada questão
foreach ($questoes as $index => $questao) {
    $stmt = $db->prepare("SELECT * FROM opcoes_resposta WHERE questao_id = ? ORDER BY ordem");
    $stmt->execute([$questao['id']]);
    $opcoes = $stmt->fetchAll();
    $questoes[$index]['opcoes'] = $opcoes ?: [];
}

?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Realizar Questionário - <?php echo SITE_NAME; ?></title>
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
            font-size: 18px;
            font-weight: bold;
        }
        
        .timer {
            background: rgba(255,255,255,0.2);
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 20px;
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
        
        .quiz-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .quiz-header h1 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .quiz-meta {
            color: #7f8c8d;
            font-size: 14px;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .quiz-progress {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .progress-bar {
            height: 8px;
            background: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 10px;
        }
        
        .progress-fill {
            height: 100%;
            background: <?php echo $themeColor; ?>;
            border-radius: 10px;
            transition: width 0.3s;
        }
        
        .progress-text {
            text-align: center;
            color: #7f8c8d;
            font-size: 14px;
            font-weight: 600;
        }
        
        .questao-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .questao-header {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .questao-numero {
            width: 45px;
            height: 45px;
            background: <?php echo $themeColor; ?>;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 20px;
            flex-shrink: 0;
        }
        
        .questao-content {
            flex: 1;
        }
        
        .questao-tipo {
            display: inline-block;
            padding: 4px 12px;
            background: #e9ecef;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 12px;
        }
        
        .questao-pergunta {
            color: #2c3e50;
            font-size: 18px;
            font-weight: 600;
            line-height: 1.6;
            margin-bottom: 8px;
        }
        
        .questao-pontos {
            color: #7f8c8d;
            font-size: 13px;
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
            padding: 16px 20px;
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 15px;
            color: #2c3e50;
        }
        
        .opcao-item input[type="radio"]:checked + .opcao-label {
            background: <?php echo $themeColor; ?>15;
            border-color: <?php echo $themeColor; ?>;
            font-weight: 600;
        }
        
        .opcao-label:hover {
            background: #e9ecef;
            border-color: #ced4da;
        }
        
        .submit-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            text-align: center;
        }
        
        .submit-warning {
            background: #fff3cd;
            border: 2px solid #ffc107;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        
        .submit-warning h3 {
            color: #856404;
            margin-bottom: 10px;
        }
        
        .submit-warning p {
            color: #856404;
            font-size: 14px;
        }
        
        .btn-submit {
            background: <?php echo $themeColor; ?>;
            color: white;
            border: none;
            padding: 18px 50px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 18px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(30, 144, 255, 0.3);
        }
        
        .btn-cancel {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin-left: 15px;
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
            <div class="navbar-brand">📝 Questionário em Andamento</div>
            <div class="timer" id="timer"><?php echo $questionario['tempo_limite']; ?>:00</div>
        </div>
    </nav>
    
    <div class="container">
        <div class="quiz-header">
            <h1><?php echo htmlspecialchars($questionario['titulo']); ?></h1>
            <div class="quiz-meta">
                <span>📚 <?php echo htmlspecialchars($questionario['cadeira_nome']); ?></span>
                <span>📖 <?php echo htmlspecialchars($questionario['aula_titulo']); ?></span>
                <span>❓ <?php echo count($questoes); ?> questões</span>
                <span>🎯 Nota mínima: <?php echo number_format($questionario['nota_minima'], 1); ?></span>
                <span>🔄 Tentativa <?php echo $tentativasRealizadas + 1; ?>/<?php echo $questionario['tentativas_permitidas']; ?></span>
            </div>
        </div>
        
        <div class="quiz-progress">
            <div class="progress-bar">
                <div class="progress-fill" id="progressBar" style="width: 0%"></div>
            </div>
            <div class="progress-text">
                <span id="progressText">0 de <?php echo count($questoes); ?> questões respondidas</span>
            </div>
        </div>
        
        <form method="POST" id="quizForm">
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
                            <div class="questao-pontos">Vale <?php echo number_format($questao['pontos'], 2); ?> pontos</div>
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
                                           onchange="updateProgress()">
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
                <div class="submit-warning">
                    <h3>⚠️ Atenção!</h3>
                    <p>Ao submeter, suas respostas serão enviadas e não poderão ser alteradas.</p>
                    <p>Verifique todas as respostas antes de continuar.</p>
                </div>
                
                <button type="submit" class="btn-submit" onclick="return confirm('Tem certeza que deseja submeter o questionário? Esta ação não pode ser desfeita.');">
                    ✓ Submeter Questionário
                </button>
                <a href="avaliacoes.php?cadeira=<?php echo $questionario['cadeira_id']; ?>" 
                   class="btn-cancel"
                   onclick="return confirm('Tem certeza que deseja sair? Seu progresso será perdido.');">
                    Cancelar
                </a>
            </div>
        </form>
    </div>
    
    <script>
        // Timer
        let tempoRestante = <?php echo $questionario['tempo_limite'] * 60; ?>; // em segundos
        const timerElement = document.getElementById('timer');
        
        function updateTimer() {
            const minutos = Math.floor(tempoRestante / 60);
            const segundos = tempoRestante % 60;
            timerElement.textContent = minutos + ':' + (segundos < 10 ? '0' : '') + segundos;
            
            // Alerta quando restar pouco tempo
            if (tempoRestante <= 300) { // 5 minutos
                timerElement.classList.add('warning');
            }
            
            if (tempoRestante <= 0) {
                alert('Tempo esgotado! O questionário será submetido automaticamente.');
                document.getElementById('quizForm').submit();
                return;
            }
            
            tempoRestante--;
        }
        
        // Atualizar timer a cada segundo
        setInterval(updateTimer, 1000);
        
        // Progresso
        const totalQuestoes = <?php echo count($questoes); ?>;
        
        function updateProgress() {
            const form = document.getElementById('quizForm');
            const radios = form.querySelectorAll('input[type="radio"]:checked');
            const respondidas = new Set();
            
            radios.forEach(radio => {
                const name = radio.getAttribute('name');
                respondidas.add(name);
            });
            
            const numRespondidas = respondidas.size;
            const percentual = (numRespondidas / totalQuestoes) * 100;
            
            document.getElementById('progressBar').style.width = percentual + '%';
            document.getElementById('progressText').textContent = 
                numRespondidas + ' de ' + totalQuestoes + ' questões respondidas';
        }
        
        // Prevenir sair da página acidentalmente
        window.addEventListener('beforeunload', function (e) {
            e.preventDefault();
            e.returnValue = '';
        });
    </script>
</body>
</html>