<?php
require_once '../config.php';
requireDocente();

$db = Database::getInstance()->getConnection();
$userId = getUserId();
$themeColor = getThemeColor('docente');

$questionarioId = isset($_GET['id']) ? intval($_GET['id']) : null;

if (!$questionarioId) {
    header('Location: questionarios.php');
    exit();
}

// Buscar questionário e verificar permissão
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

// Buscar estatísticas gerais
$stmt = $db->prepare("
    SELECT 
        COUNT(DISTINCT aluno_id) as total_alunos,
        AVG(nota) as nota_media,
        MAX(nota) as nota_maxima,
        MIN(nota) as nota_minima,
        SUM(CASE WHEN aprovado = 1 THEN 1 ELSE 0 END) as total_aprovados
    FROM tentativas_questionario
    WHERE questionario_id = ?
");
$stmt->execute([$questionarioId]);
$stats = $stmt->fetch();

// Buscar tentativas dos alunos
$stmt = $db->prepare("
    SELECT tq.*, u.nome as aluno_nome, u.email as aluno_email
    FROM tentativas_questionario tq
    INNER JOIN usuarios u ON tq.aluno_id = u.id
    WHERE tq.questionario_id = ?
    ORDER BY tq.data_conclusao DESC
");
$stmt->execute([$questionarioId]);
$tentativas = $stmt->fetchAll();

// Agrupar por aluno (mostrar melhor tentativa)
$alunosResultados = [];
foreach ($tentativas as $tent) {
    if (!isset($alunosResultados[$tent['aluno_id']]) || 
        $tent['nota'] > $alunosResultados[$tent['aluno_id']]['nota']) {
        $alunosResultados[$tent['aluno_id']] = $tent;
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultados do Questionário - <?php echo SITE_NAME; ?></title>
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
        
        .page-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .page-header h1 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .page-header p {
            color: #7f8c8d;
            font-size: 15px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            text-align: center;
            border-left: 4px solid <?php echo $themeColor; ?>;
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
        
        .results-card {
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
        
        .badge-aprovado {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-reprovado {
            background: #f8d7da;
            color: #721c24;
        }
        
        .nota-display {
            font-size: 20px;
            font-weight: bold;
            color: <?php echo $themeColor; ?>;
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
        
        @media (max-width: 768px) {
            .results-card {
                overflow-x: auto;
            }
            
            table {
                min-width: 800px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand">Resultados do Questionário</div>
            <a href="questionarios.php?cadeira=<?php echo $questionario['cadeira_id']; ?>" class="btn-back">← Voltar</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="page-header">
            <h1><?php echo htmlspecialchars($questionario['titulo']); ?></h1>
            <p>Aula: <?php echo htmlspecialchars($questionario['aula_titulo']); ?> • <?php echo htmlspecialchars($questionario['cadeira_nome']); ?></p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-value"><?php echo $stats['total_alunos']; ?></div>
                <div class="stat-label">Alunos Participantes</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-value"><?php echo number_format($stats['nota_media'] ?? 0, 1); ?></div>
                <div class="stat-label">Nota Média</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">⭐</div>
                <div class="stat-value"><?php echo number_format($stats['nota_maxima'] ?? 0, 1); ?></div>
                <div class="stat-label">Nota Máxima</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">✓</div>
                <div class="stat-value"><?php echo $stats['total_aprovados']; ?></div>
                <div class="stat-label">Aprovados</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📈</div>
                <div class="stat-value">
                    <?php 
                    $taxaAprovacao = $stats['total_alunos'] > 0 ? 
                        round(($stats['total_aprovados'] / $stats['total_alunos']) * 100) : 0;
                    echo $taxaAprovacao; 
                    ?>%
                </div>
                <div class="stat-label">Taxa de Aprovação</div>
            </div>
        </div>
        
        <div class="results-card">
            <?php if (count($alunosResultados) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Aluno</th>
                            <th>Email</th>
                            <th>Melhor Nota</th>
                            <th>Status</th>
                            <th>Tentativas</th>
                            <th>Última Tentativa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($alunosResultados as $resultado): ?>
                            <?php
                            // Contar tentativas do aluno
                            $stmtTent = $db->prepare("SELECT COUNT(*) as total FROM tentativas_questionario WHERE questionario_id = ? AND aluno_id = ?");
                            $stmtTent->execute([$questionarioId, $resultado['aluno_id']]);
                            $numTentativas = $stmtTent->fetch()['total'];
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($resultado['aluno_nome']); ?></strong></td>
                                <td><?php echo htmlspecialchars($resultado['aluno_email']); ?></td>
                                <td>
                                    <span class="nota-display"><?php echo number_format($resultado['nota'], 2); ?></span>
                                </td>
                                <td>
                                    <span class="status-badge badge-<?php echo $resultado['aprovado'] ? 'aprovado' : 'reprovado'; ?>">
                                        <?php echo $resultado['aprovado'] ? '✓ Aprovado' : '✗ Reprovado'; ?>
                                    </span>
                                </td>
                                <td><?php echo $numTentativas; ?>x</td>
                                <td><?php echo formatDate($resultado['data_conclusao']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📊</div>
                    <h3>Nenhum Resultado Ainda</h3>
                    <p>Os alunos ainda não realizaram este questionário</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>