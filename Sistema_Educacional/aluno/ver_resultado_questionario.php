<?php
require_once '../config.php';
requireAluno();

$db = Database::getInstance()->getConnection();
$userId = getUserId();
$themeColor = getThemeColor('aluno');

$tentativaId = isset($_GET['id']) ? intval($_GET['id']) : null;

if (!$tentativaId) {
    header('Location: avaliacoes.php');
    exit();
}

// Buscar tentativa
$stmt = $db->prepare("
    SELECT tq.*, q.titulo, q.nota_minima, q.tempo_limite,
           a.titulo as aula_titulo, c.nome as cadeira_nome, c.id as cadeira_id
    FROM tentativas_questionario tq
    INNER JOIN questionarios q ON tq.questionario_id = q.id
    INNER JOIN aulas a ON q.aula_id = a.id
    INNER JOIN cadeiras c ON a.cadeira_id = c.id
    WHERE tq.id = ? AND tq.aluno_id = ?
");
$stmt->execute([$tentativaId, $userId]);
$tentativa = $stmt->fetch();

if (!$tentativa) {
    header('Location: avaliacoes.php');
    exit();
}

// Buscar questões e respostas
$stmt = $db->prepare("
    SELECT q.id, q.pergunta, q.tipo, q.pontos, q.ordem,
           MAX(ra.opcao_id) AS opcao_id,
           MAX(ra.pontos_obtidos) AS pontos_obtidos,
           (SELECT texto_opcao FROM opcoes_resposta WHERE id = MAX(ra.opcao_id)) AS resposta_aluno,
           (SELECT texto_opcao FROM opcoes_resposta WHERE questao_id = q.id AND correta = 1 LIMIT 1) AS resposta_correta
    FROM questoes q
    LEFT JOIN respostas_aluno ra 
        ON q.id = ra.questao_id AND ra.aluno_id = ?
    WHERE q.questionario_id = ?
    GROUP BY q.id, q.pergunta, q.tipo, q.pontos, q.ordem
    ORDER BY q.ordem
");

$stmt->execute([$userId, $tentativa['questionario_id']]);
$questoes = $stmt->fetchAll();

$acertos = 0;
$erros = 0;
foreach ($questoes as $questao) {
    if ($questao['pontos_obtidos'] > 0) {
        $acertos++;
    } else {
        $erros++;
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultado do Questionário - <?php echo SITE_NAME; ?></title>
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
            max-width: 1000px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .resultado-header {
            background: white;
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            text-align: center;
        }
        
        .resultado-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        
        .resultado-status {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 15px;
        }
        
        .resultado-status.aprovado {
            color: #28a745;
        }
        
        .resultado-status.reprovado {
            color: #dc3545;
        }
        
        .resultado-nota {
            font-size: 64px;
            font-weight: bold;
            color: <?php echo $themeColor; ?>;
            margin: 20px 0;
        }
        
        .resultado-meta {
            color: #7f8c8d;
            font-size: 16px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            text-align: center;
        }
        
        .stat-icon {
            font-size: 40px;
            margin-bottom: 10px;
        }
        
        .stat-value {
            font-size: 36px;
            font-weight: bold;
            color: <?php echo $themeColor; ?>;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #7f8c8d;
            font-size: 14px;
            font-weight: 600;
        }
        
        .questoes-resultado {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .questoes-resultado h2 {
            color: #2c3e50;
            margin-bottom: 25px;
            font-size: 24px;
        }
        
        .questao-resultado {
            padding: 25px;
            background: #f8f9fa;
            border-radius: 12px;
            margin-bottom: 20px;
            border-left: 5px solid #e0e0e0;
        }
        
        .questao-resultado.correta {
            background: #d4edda;
            border-left-color: #28a745;
        }
        
        .questao-resultado.incorreta {
            background: #f8d7da;
            border-left-color: #dc3545;
        }
        
        .questao-resultado-header {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .questao-numero {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
            flex-shrink: 0;
        }
        
        .questao-resultado.correta .questao-numero {
            background: #28a745;
            color: white;
        }
        
        .questao-resultado.incorreta .questao-numero {
            background: #dc3545;
            color: white;
        }
        
        .questao-info {
            flex: 1;
        }
        
        .questao-pergunta {
            font-weight: 600;
            color: #2c3e50;
            font-size: 16px;
            margin-bottom: 15px;
            line-height: 1.5;
        }
        
        .resposta-linha {
            padding: 12px;
            background: white;
            border-radius: 8px;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .resposta-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 5px;
        }
        
        .resposta-texto {
            color: #2c3e50;
        }
        
        .pontos-info {
            text-align: right;
            color: #7f8c8d;
            font-size: 13px;
            font-weight: 600;
        }
        
        .actions-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-top: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            text-align: center;
        }
        
        .btn-primary {
            background: <?php echo $themeColor; ?>;
            color: white;
            border: none;
            padding: 14px 30px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            margin: 0 10px;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(30, 144, 255, 0.3);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
            border: none;
            padding: 14px 30px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            margin: 0 10px;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand">📊 Resultado do Questionário</div>
            <a href="avaliacoes.php?cadeira=<?php echo $tentativa['cadeira_id']; ?>" class="btn-back">← Voltar</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="resultado-header">
            <div class="resultado-icon">
                <?php echo $tentativa['aprovado'] ? '🎉' : '😔'; ?>
            </div>
            <div class="resultado-status <?php echo $tentativa['aprovado'] ? 'aprovado' : 'reprovado'; ?>">
                <?php echo $tentativa['aprovado'] ? '✓ Aprovado!' : '✗ Reprovado'; ?>
            </div>
            <div class="resultado-nota"><?php echo number_format($tentativa['nota'], 2); ?></div>
            <div class="resultado-meta">
                <strong><?php echo htmlspecialchars($tentativa['titulo']); ?></strong><br>
                <?php echo htmlspecialchars($tentativa['cadeira_nome']); ?> • <?php echo htmlspecialchars($tentativa['aula_titulo']); ?><br>
                Tentativa <?php echo $tentativa['tentativa_numero']; ?> • 
                <?php echo formatDate($tentativa['data_conclusao']); ?>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">✓</div>
                <div class="stat-value"><?php echo $acertos; ?></div>
                <div class="stat-label">Acertos</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">✗</div>
                <div class="stat-value"><?php echo $erros; ?></div>
                <div class="stat-label">Erros</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-value"><?php echo round(($acertos / count($questoes)) * 100); ?>%</div>
                <div class="stat-label">Taxa de Acerto</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">🎯</div>
                <div class="stat-value"><?php echo number_format($tentativa['nota_minima'], 1); ?></div>
                <div class="stat-label">Nota Mínima</div>
            </div>
        </div>
        
        <div class="questoes-resultado">
            <h2>Revisão das Questões</h2>
            
            <?php foreach ($questoes as $index => $questao): ?>
                <div class="questao-resultado <?php echo $questao['pontos_obtidos'] > 0 ? 'correta' : 'incorreta'; ?>">
                    <div class="questao-resultado-header">
                        <div class="questao-numero">
                            <?php echo $questao['pontos_obtidos'] > 0 ? '✓' : '✗'; ?>
                        </div>
                        <div class="questao-info">
                            <div class="questao-pergunta">
                                <?php echo $index + 1; ?>. <?php echo htmlspecialchars($questao['pergunta']); ?>
                            </div>
                            
                            <?php if ($questao['resposta_aluno']): ?>
                                <div class="resposta-linha">
                                    <div class="resposta-label">Sua Resposta:</div>
                                    <div class="resposta-texto"><?php echo htmlspecialchars($questao['resposta_aluno']); ?></div>
                                </div>
                            <?php else: ?>
                                <div class="resposta-linha" style="background: #fff3cd;">
                                    <div class="resposta-label">Sua Resposta:</div>
                                    <div class="resposta-texto"><em>Não respondida</em></div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($questao['pontos_obtidos'] == 0 && $questao['resposta_correta']): ?>
                                <div class="resposta-linha" style="background: #d4edda;">
                                    <div class="resposta-label">Resposta Correta:</div>
                                    <div class="resposta-texto"><?php echo htmlspecialchars($questao['resposta_correta']); ?></div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="pontos-info">
                                Pontos obtidos: <?php echo number_format($questao['pontos_obtidos'], 2); ?> / <?php echo number_format($questao['pontos'], 2); ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="actions-section">
            <?php if (!$tentativa['aprovado']): ?>
                <p style="margin-bottom: 20px; color: #7f8c8d;">
                    Você pode tentar novamente para melhorar sua nota.
                </p>
            <?php endif; ?>
            
            <a href="avaliacoes.php?cadeira=<?php echo $tentativa['cadeira_id']; ?>" class="btn-primary">
                📝 Ver Todas as Avaliações
            </a>
            <a href="aulas.php?cadeira=<?php echo $tentativa['cadeira_id']; ?>" class="btn-secondary">
                📚 Voltar às Aulas
            </a>
        </div>
    </div>
</body>
</html>