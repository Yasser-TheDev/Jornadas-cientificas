<?php
require_once '../config.php';
requireDocente();

$db = Database::getInstance()->getConnection();
$userId = getUserId();
$themeColor = getThemeColor('docente');

// Buscar cadeiras do docente com estatísticas
$stmt = $db->prepare("
    SELECT c.*,
           (SELECT COUNT(*) FROM matriculas WHERE cadeira_id = c.id AND docente_id = ?) as total_alunos,
           (SELECT COUNT(*) FROM aulas WHERE cadeira_id = c.id) as total_aulas,
           (SELECT COUNT(*) FROM questionarios q INNER JOIN aulas a ON q.aula_id = a.id WHERE a.cadeira_id = c.id) as total_questionarios,
           (SELECT AVG(m.progresso) FROM matriculas m WHERE m.cadeira_id = c.id AND m.docente_id = ?) as progresso_medio
    FROM cadeiras c
    INNER JOIN docente_cadeira dc ON c.id = dc.cadeira_id
    WHERE dc.docente_id = ? AND c.ativo = 1
    ORDER BY c.semestre, c.nome
");
$stmt->execute([$userId, $userId, $userId]);
$cadeiras = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minhas Cadeiras - <?php echo SITE_NAME; ?></title>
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
        
        .cadeiras-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 25px;
        }
        
        .cadeira-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border-left: 5px solid <?php echo $themeColor; ?>;
        }
        
        .cadeira-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .cadeira-header {
            padding: 25px;
            background: linear-gradient(135deg, <?php echo $themeColor; ?>15 0%, transparent 100%);
        }
        
        .cadeira-titulo {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 10px;
        }
        
        .cadeira-titulo h3 {
            color: #2c3e50;
            font-size: 22px;
            flex: 1;
            margin-right: 15px;
        }
        
        .cadeira-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            background: <?php echo $themeColor; ?>;
            color: white;
            flex-shrink: 0;
        }
        
        .cadeira-meta {
            display: flex;
            gap: 15px;
            color: #7f8c8d;
            font-size: 13px;
            flex-wrap: wrap;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .cadeira-body {
            padding: 25px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 12px;
            text-align: center;
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: bold;
            color: <?php echo $themeColor; ?>;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 12px;
            color: #7f8c8d;
            font-weight: 600;
        }
        
        .progress-section {
            margin-bottom: 20px;
        }
        
        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 14px;
            color: #2c3e50;
            font-weight: 600;
        }
        
        .progress-bar {
            height: 12px;
            background: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, <?php echo $themeColor; ?>, <?php echo $themeColor; ?>cc);
            border-radius: 10px;
            transition: width 0.3s;
        }
        
        .cadeira-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        
        .btn-action {
            padding: 14px 20px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 14px;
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
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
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
        
        .empty-state h3 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 24px;
        }
        
        @media (max-width: 768px) {
            .cadeiras-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand">📚 Minhas Cadeiras</div>
            <a href="../dashboard.php" class="btn-back">← Dashboard</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="page-header">
            <h1>Minhas Cadeiras</h1>
            <p>Gerencie suas cadeiras, aulas e acompanhe o progresso dos alunos</p>
        </div>
        
        <?php if (count($cadeiras) > 0): ?>
            <div class="cadeiras-grid">
                <?php foreach ($cadeiras as $cad): ?>
                    <div class="cadeira-card">
                        <div class="cadeira-header">
                            <div class="cadeira-titulo">
                                <h3><?php echo htmlspecialchars($cad['nome']); ?></h3>
                                <span class="cadeira-badge"><?php echo $cad['modo'] === 'principal' ? '🎓' : '📖'; ?></span>
                            </div>
                            <div class="cadeira-meta">
                                <span class="meta-item">📋 <?php echo htmlspecialchars($cad['codigo']); ?></span>
                                <span class="meta-item">📅 <?php echo $cad['semestre']; ?>º Semestre</span>
                                <span class="meta-item">⏱️ <?php echo $cad['carga_horaria']; ?>h</span>
                            </div>
                        </div>
                        
                        <div class="cadeira-body">
                            <?php if ($cad['descricao']): ?>
                                <div style="color: #555; margin-bottom: 20px; line-height: 1.6; font-size: 14px;">
                                    <?php echo nl2br(htmlspecialchars(substr($cad['descricao'], 0, 150))); ?>
                                    <?php echo strlen($cad['descricao']) > 150 ? '...' : ''; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="stats-grid">
                                <div class="stat-box">
                                    <div class="stat-value"><?php echo $cad['total_alunos']; ?></div>
                                    <div class="stat-label">Alunos</div>
                                </div>
                                <div class="stat-box">
                                    <div class="stat-value"><?php echo $cad['total_aulas']; ?></div>
                                    <div class="stat-label">Aulas</div>
                                </div>
                                <div class="stat-box">
                                    <div class="stat-value"><?php echo $cad['total_questionarios']; ?></div>
                                    <div class="stat-label">Questionários</div>
                                </div>
                                <div class="stat-box">
                                    <div class="stat-value"><?php echo round($cad['progresso_medio'] ?? 0); ?>%</div>
                                    <div class="stat-label">Progresso Médio</div>
                                </div>
                            </div>
                            
                            <?php if ($cad['progresso_medio'] > 0): ?>
                                <div class="progress-section">
                                    <div class="progress-label">
                                        <span>Progresso Geral da Turma</span>
                                        <span><?php echo round($cad['progresso_medio']); ?>%</span>
                                    </div>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo round($cad['progresso_medio']); ?>%"></div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="cadeira-actions">
                                <a href="aulas.php?cadeira=<?php echo $cad['id']; ?>" class="btn-action btn-primary">
                                    🎥 Aulas
                                </a>
                                <a href="questionarios.php?cadeira=<?php echo $cad['id']; ?>" class="btn-action btn-secondary">
                                    ❓ Questionários
                                </a>
                                <a href="alunos.php?cadeira=<?php echo $cad['id']; ?>" class="btn-action btn-secondary">
                                    👨‍🎓 Alunos
                                </a>
                                <a href="../chat.php" class="btn-action btn-secondary">
                                    💬 Chat
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">📚</div>
                <h3>Nenhuma Cadeira Atribuída</h3>
                <p>Entre em contato com a administração para que lhe atribuam cadeiras</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>