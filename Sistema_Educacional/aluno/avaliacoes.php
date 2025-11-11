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

$cadeiraId = isset($_GET['cadeira']) ? intval($_GET['cadeira']) : null;
$cadeira = null; // Inicializar variável
$questionarios = []; // Inicializar array

// Verificar matrícula
if ($cadeiraId) {
    $stmt = $db->prepare("
        SELECT c.*, m.id as matricula_id
        FROM cadeiras c
        INNER JOIN matriculas m ON c.id = m.cadeira_id
        WHERE c.id = ? AND m.aluno_id = ?
    ");
    $stmt->execute([$cadeiraId, $userId]);
    $cadeira = $stmt->fetch();
    
    if (!$cadeira) {
        header('Location: cadeiras.php');
        exit();
    }
    
    // Buscar questionários disponíveis
    $stmt = $db->prepare("
        SELECT q.*, a.titulo as aula_titulo, a.ordem as aula_ordem,
               (SELECT COUNT(*) FROM questoes WHERE questionario_id = q.id) as total_questoes,
               (SELECT COUNT(*) FROM tentativas_questionario 
                WHERE questionario_id = q.id AND aluno_id = ?) as tentativas_realizadas
        FROM questionarios q
        INNER JOIN aulas a ON q.aula_id = a.id
        WHERE a.cadeira_id = ?
        ORDER BY a.ordem, q.id
    ");
    $stmt->execute([$userId, $cadeiraId]);
    $questionarios = $stmt->fetchAll();
    
    // Buscar tentativas anteriores
    foreach ($questionarios as &$quest) {
        $stmt = $db->prepare("
            SELECT * FROM tentativas_questionario
            WHERE questionario_id = ? AND aluno_id = ?
            ORDER BY data_inicio DESC
        ");
        $stmt->execute([$quest['id'], $userId]);
        $quest['tentativas'] = $stmt->fetchAll();
        
        // Melhor nota
        $stmt = $db->prepare("
            SELECT MAX(nota) as melhor_nota
            FROM tentativas_questionario
            WHERE questionario_id = ? AND aluno_id = ?
        ");
        $stmt->execute([$quest['id'], $userId]);
        $quest['melhor_nota'] = $stmt->fetch()['melhor_nota'];
    }
    
    // Buscar exame final
    $stmt = $db->prepare("
        SELECT e.*,
               (SELECT COUNT(*) FROM questoes_exame WHERE exame_id = e.id) as total_questoes,
               (SELECT COUNT(*) FROM tentativas_exame 
                WHERE exame_id = e.id AND aluno_id = ?) as tentativas_realizadas
        FROM exames e
        WHERE e.cadeira_id = ?
    ");
    $stmt->execute([$userId, $cadeiraId]);
    $exame = $stmt->fetch();
    
    if ($exame) {
        $stmt = $db->prepare("
            SELECT * FROM tentativas_exame
            WHERE exame_id = ? AND aluno_id = ?
            ORDER BY data_inicio DESC
        ");
        $stmt->execute([$exame['id'], $userId]);
        $exame['tentativas'] = $stmt->fetchAll();
        
        $stmt = $db->prepare("
            SELECT MAX(nota) as melhor_nota
            FROM tentativas_exame
            WHERE exame_id = ? AND aluno_id = ?
        ");
        $stmt->execute([$exame['id'], $userId]);
        $exame['melhor_nota'] = $stmt->fetch()['melhor_nota'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avaliações - <?php echo SITE_NAME; ?></title>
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
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .page-header {
            margin-bottom: 40px;
        }
        
        .page-header h1 {
            color: #2c3e50;
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .page-header p {
            color: #7f8c8d;
            font-size: 16px;
        }
        
        .section-title {
            color: #2c3e50;
            font-size: 24px;
            margin: 40px 0 20px 0;
            padding-bottom: 10px;
            border-bottom: 3px solid <?php echo $themeColor; ?>;
        }
        
        .avaliacoes-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .avaliacao-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        
        .avaliacao-card:hover {
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .avaliacao-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
        }
        
        .avaliacao-info {
            flex: 1;
        }
        
        .avaliacao-titulo {
            font-size: 20px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .avaliacao-subtitulo {
            color: #7f8c8d;
            font-size: 14px;
        }
        
        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .badge-disponivel {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .badge-aprovado {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-reprovado {
            background: #f8d7da;
            color: #721c24;
        }
        
        .badge-esgotado {
            background: #e2e3e5;
            color: #383d41;
        }
        
        .avaliacao-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
        }
        
        .stat-label {
            font-size: 12px;
            color: #7f8c8d;
            margin-bottom: 5px;
        }
        
        .stat-value {
            font-size: 20px;
            font-weight: bold;
            color: <?php echo $themeColor; ?>;
        }
        
        .tentativas-historico {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e0e0e0;
        }
        
        .tentativas-titulo {
            font-size: 14px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .tentativa-item {
            display: flex;
            justify-content: space-between;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 8px;
            font-size: 13px;
        }
        
        .tentativa-data {
            color: #7f8c8d;
        }
        
        .tentativa-nota {
            font-weight: 600;
            color: #2c3e50;
        }
        
        .tentativa-nota.aprovado {
            color: #28a745;
        }
        
        .tentativa-nota.reprovado {
            color: #dc3545;
        }
        
        .avaliacao-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-action {
            flex: 1;
            padding: 14px 20px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: <?php echo $themeColor; ?>;
            color: white;
        }
        
        .btn-primary:hover {
            opacity: 0.9;
        }
        
        .btn-primary:disabled {
            background: #6c757d;
            cursor: not-allowed;
            opacity: 0.6;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .exame-destaque {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
        }
        
        .exame-destaque .avaliacao-titulo,
        .exame-destaque .avaliacao-subtitulo,
        .exame-destaque .stat-label,
        .exame-destaque .stat-value,
        .exame-destaque .tentativas-titulo,
        .exame-destaque .tentativa-data,
        .exame-destaque .tentativa-nota {
            color: white;
        }
        
        .exame-destaque .stat-item,
        .exame-destaque .tentativa-item {
            background: rgba(255,255,255,0.2);
        }
        
        .exame-destaque .tentativas-historico {
            border-top-color: rgba(255,255,255,0.3);
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }
        
        .empty-state-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .avaliacao-header {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand">📝 Avaliações</div>
            <a href="cadeiras.php" class="btn-back">← Minhas Cadeiras</a>
        </div>
    </nav>
    
    <div class="container">
        <?php if (!$cadeira): ?>
            <div style="max-width: 800px; margin: 50px auto; padding: 20px;">
                <div style="background: white; padding: 40px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <div class="empty-state-icon" style="font-size: 80px; text-align: center; margin-bottom: 20px;">📝</div>
                    <h2 style="text-align: center; color: #2c3e50; margin-bottom: 10px;">Selecione uma Cadeira</h2>
                    <p style="text-align: center; color: #7f8c8d; margin-bottom: 30px;">Escolha uma cadeira para ver as avaliações disponíveis</p>
                    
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
                                Ver Avaliações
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
            <div class="page-header">
                <h1><?php echo htmlspecialchars($cadeira['nome']); ?></h1>
                <p>Complete os questionários e o exame final para concluir a cadeira</p>
            </div>
            
            <?php if (count($questionarios) > 0): ?>
                <h2 class="section-title">📋 Questionários das Aulas</h2>
                <div class="avaliacoes-list">
                    <?php foreach ($questionarios as $quest): ?>
                        <?php
                        $podeRealizar = $quest['tentativas_realizadas'] < $quest['tentativas_permitidas'];
                        $melhorNota = $quest['melhor_nota'] ?? 0;
                        $aprovado = $melhorNota >= $quest['nota_minima'];
                        ?>
                        <div class="avaliacao-card">
                            <div class="avaliacao-header">
                                <div class="avaliacao-info">
                                    <div class="avaliacao-titulo"><?php echo htmlspecialchars($quest['titulo']); ?></div>
                                    <div class="avaliacao-subtitulo">
                                        Aula <?php echo $quest['aula_ordem']; ?>: <?php echo htmlspecialchars($quest['aula_titulo']); ?>
                                    </div>
                                </div>
                                <span class="status-badge badge-<?php echo $aprovado ? 'aprovado' : ($podeRealizar ? 'disponivel' : 'esgotado'); ?>">
                                    <?php echo $aprovado ? '✓ Aprovado' : ($podeRealizar ? 'Disponível' : 'Esgotado'); ?>
                                </span>
                            </div>
                            
                            <?php if ($quest['descricao']): ?>
                                <p style="color: #555; margin-bottom: 20px; line-height: 1.6;">
                                    <?php echo nl2br(htmlspecialchars($quest['descricao'])); ?>
                                </p>
                            <?php endif; ?>
                            
                            <div class="avaliacao-stats">
                                <div class="stat-item">
                                    <div class="stat-label">Questões</div>
                                    <div class="stat-value"><?php echo $quest['total_questoes']; ?></div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-label">Tempo Limite</div>
                                    <div class="stat-value"><?php echo $quest['tempo_limite']; ?> min</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-label">Tentativas</div>
                                    <div class="stat-value"><?php echo $quest['tentativas_realizadas']; ?>/<?php echo $quest['tentativas_permitidas']; ?></div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-label">Melhor Nota</div>
                                    <div class="stat-value"><?php echo $melhorNota ? number_format($melhorNota, 1) : '-'; ?></div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-label">Nota Mínima</div>
                                    <div class="stat-value"><?php echo number_format($quest['nota_minima'], 1); ?></div>
                                </div>
                            </div>
                            
                            <?php if (count($quest['tentativas']) > 0): ?>
                                <div class="tentativas-historico">
                                    <div class="tentativas-titulo">Histórico de Tentativas</div>
                                    <?php foreach (array_slice($quest['tentativas'], 0, 3) as $tent): ?>
                                        <div class="tentativa-item">
                                            <span class="tentativa-data">
                                                <?php echo formatDate($tent['data_inicio']); ?>
                                            </span>
                                            <span class="tentativa-nota <?php echo $tent['aprovado'] ? 'aprovado' : 'reprovado'; ?>">
                                                Nota: <?php echo number_format($tent['nota'], 1); ?>
                                                <?php echo $tent['aprovado'] ? '✓' : '✗'; ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="avaliacao-actions">
                                <a href="realizar_questionario.php?id=<?php echo $quest['id']; ?>" 
                                   class="btn-action btn-primary"
                                   <?php echo !$podeRealizar ? 'onclick="return false;" style="opacity:0.5;cursor:not-allowed;"' : ''; ?>>
                                    <?php echo $aprovado ? '🔄 Refazer' : '▶️ Iniciar'; ?> Questionário
                                </a>
                                <?php if (count($quest['tentativas']) > 0): ?>
                                    <a href="ver_resultado_questionario.php?id=<?php echo $quest['tentativas'][0]['id']; ?>" 
                                       class="btn-action btn-secondary">
                                        👁️ Ver Última Tentativa
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($exame): ?>
                <?php
                $podeRealizar = $exame['tentativas_realizadas'] < $exame['tentativas_permitidas'];
                $melhorNota = $exame['melhor_nota'] ?? 0;
                $aprovado = $melhorNota >= $exame['nota_minima'];
                $dataAtual = time();
                $dataDisponivel = $exame['data_disponivel'] ? strtotime($exame['data_disponivel']) : 0;
                $dataLimite = $exame['data_limite'] ? strtotime($exame['data_limite']) : PHP_INT_MAX;
                $exameDisponivel = $dataAtual >= $dataDisponivel && $dataAtual <= $dataLimite;
                ?>
                
                <h2 class="section-title">🎯 Exame Final</h2>
                <div class="avaliacoes-list">
                    <div class="avaliacao-card exame-destaque">
                        <div class="avaliacao-header">
                            <div class="avaliacao-info">
                                <div class="avaliacao-titulo">⭐ <?php echo htmlspecialchars($exame['titulo']); ?></div>
                                <div class="avaliacao-subtitulo">Exame Final da Cadeira</div>
                            </div>
                            <span class="status-badge badge-<?php echo $aprovado ? 'aprovado' : ($exameDisponivel && $podeRealizar ? 'disponivel' : 'esgotado'); ?>" 
                                  style="background: rgba(255,255,255,0.3); color: white;">
                                <?php 
                                if ($aprovado) {
                                    echo '✓ Aprovado';
                                } elseif (!$exameDisponivel) {
                                    echo '🔒 Indisponível';
                                } elseif (!$podeRealizar) {
                                    echo 'Esgotado';
                                } else {
                                    echo 'Disponível';
                                }
                                ?>
                            </span>
                        </div>
                        
                        <?php if ($exame['descricao']): ?>
                            <p style="margin-bottom: 20px; line-height: 1.6;">
                                <?php echo nl2br(htmlspecialchars($exame['descricao'])); ?>
                            </p>
                        <?php endif; ?>
                        
                        <div class="avaliacao-stats">
                            <div class="stat-item">
                                <div class="stat-label">Questões</div>
                                <div class="stat-value"><?php echo $exame['total_questoes']; ?></div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-label">Tempo Limite</div>
                                <div class="stat-value"><?php echo $exame['tempo_limite']; ?> min</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-label">Tentativas</div>
                                <div class="stat-value"><?php echo $exame['tentativas_realizadas']; ?>/<?php echo $exame['tentativas_permitidas']; ?></div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-label">Melhor Nota</div>
                                <div class="stat-value"><?php echo $melhorNota ? number_format($melhorNota, 1) : '-'; ?></div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-label">Nota Mínima</div>
                                <div class="stat-value"><?php echo number_format($exame['nota_minima'], 1); ?></div>
                            </div>
                        </div>
                        
                        <?php if ($exame['data_disponivel'] || $exame['data_limite']): ?>
                            <div style="background: rgba(255,255,255,0.2); padding: 15px; border-radius: 10px; margin: 20px 0;">
                                <?php if ($exame['data_disponivel']): ?>
                                    <div style="margin-bottom: 5px;">
                                        <strong>Disponível a partir de:</strong> <?php echo date('d/m/Y H:i', strtotime($exame['data_disponivel'])); ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($exame['data_limite']): ?>
                                    <div>
                                        <strong>Data limite:</strong> <?php echo date('d/m/Y H:i', strtotime($exame['data_limite'])); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (count($exame['tentativas']) > 0): ?>
                            <div class="tentativas-historico">
                                <div class="tentativas-titulo">Histórico de Tentativas</div>
                                <?php foreach (array_slice($exame['tentativas'], 0, 3) as $tent): ?>
                                    <div class="tentativa-item">
                                        <span class="tentativa-data">
                                            <?php echo formatDate($tent['data_inicio']); ?>
                                        </span>
                                        <span class="tentativa-nota <?php echo $tent['aprovado'] ? 'aprovado' : 'reprovado'; ?>">
                                            Nota: <?php echo number_format($tent['nota'], 1); ?>
                                            <?php echo $tent['aprovado'] ? '✓' : '✗'; ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="avaliacao-actions">
                            <?php if ($exameDisponivel && $podeRealizar): ?>
                                <a href="realizar_exame.php?id=<?php echo $exame['id']; ?>" 
                                   class="btn-action btn-primary"
                                   onclick="return confirm('Tem certeza que deseja iniciar o exame final? O tempo começará a contar imediatamente.');">
                                    <?php echo $aprovado ? '🔄 Refazer' : '▶️ Iniciar'; ?> Exame Final
                                </a>
                            <?php else: ?>
                                <button class="btn-action btn-primary" disabled>
                                    <?php 
                                    if (!$exameDisponivel) {
                                        echo '🔒 Exame Indisponível';
                                    } else {
                                        echo '❌ Tentativas Esgotadas';
                                    }
                                    ?>
                                </button>
                            <?php endif; ?>
                            
                            <?php if (count($exame['tentativas']) > 0): ?>
                                <a href="ver_resultado_exame.php?id=<?php echo $exame['tentativas'][0]['id']; ?>" 
                                   class="btn-action btn-secondary">
                                    👁️ Ver Última Tentativa
                                </a>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($aprovado): ?>
                            <div style="background: rgba(40, 167, 69, 0.2); padding: 20px; border-radius: 15px; margin-top: 20px; text-align: center; border: 2px solid rgba(255,255,255,0.5);">
                                <div style="font-size: 48px; margin-bottom: 10px;">🎉</div>
                                <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">Parabéns!</div>
                                <div>Você foi aprovado no exame final! Seu certificado está sendo gerado.</div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (count($questionarios) === 0 && !$exame): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📝</div>
                    <h3>Nenhuma Avaliação Disponível</h3>
                    <p>O docente ainda não criou avaliações para esta cadeira</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>