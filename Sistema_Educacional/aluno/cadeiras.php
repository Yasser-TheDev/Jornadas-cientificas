<?php
require_once '../config.php';
requireAluno();

$db = Database::getInstance()->getConnection();
$userId = getUserId();
$themeColor = getThemeColor('aluno');

// Buscar cadeiras matriculadas
$stmt = $db->prepare("
    SELECT m.*, c.nome as cadeira_nome, c.codigo, c.semestre, c.carga_horaria, c.modo,
           c.descricao, u.nome as docente_nome,
           (SELECT COUNT(*) FROM aulas WHERE cadeira_id = c.id) as total_aulas,
           (SELECT COUNT(*) FROM progresso_aluno pa 
            INNER JOIN aulas a ON pa.aula_id = a.id 
            WHERE pa.aluno_id = m.aluno_id AND a.cadeira_id = c.id AND pa.concluido = 1) as aulas_concluidas
    FROM matriculas m
    INNER JOIN cadeiras c ON m.cadeira_id = c.id
    INNER JOIN usuarios u ON m.docente_id = u.id
    WHERE m.aluno_id = ?
    ORDER BY m.status ASC, c.semestre, c.nome
");
$stmt->execute([$userId]);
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
        
        .cadeira-card.aprovado {
            border-left-color: #28a745;
        }
        
        .cadeira-card.reprovado {
            border-left-color: #dc3545;
        }
        
        .cadeira-header {
            padding: 25px;
            background: linear-gradient(135deg, <?php echo $themeColor; ?>15 0%, transparent 100%);
        }
        
        .cadeira-header.aprovado {
            background: linear-gradient(135deg, #28a74515 0%, transparent 100%);
        }
        
        .cadeira-header.reprovado {
            background: linear-gradient(135deg, #dc354515 0%, transparent 100%);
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
            flex-shrink: 0;
        }
        
        .badge-em_andamento {
            background: #fff3cd;
            color: #856404;
        }
        
        .badge-aprovado {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-reprovado {
            background: #f8d7da;
            color: #721c24;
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
        
        .cadeira-descricao {
            color: #555;
            line-height: 1.6;
            margin-bottom: 20px;
            font-size: 14px;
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
        
        .progress-fill.aprovado {
            background: linear-gradient(90deg, #28a745, #28a745cc);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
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
            font-size: 24px;
            font-weight: bold;
            color: <?php echo $themeColor; ?>;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 12px;
            color: #7f8c8d;
        }
        
        .cadeira-actions {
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
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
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
            
            .stats-grid {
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
            <p>Acompanhe seu progresso e acesse os materiais das suas cadeiras</p>
        </div>
        
        <?php if (count($cadeiras) > 0): ?>
            <div class="cadeiras-grid">
                <?php foreach ($cadeiras as $cad): ?>
                    <div class="cadeira-card <?php echo $cad['status']; ?>">
                        <div class="cadeira-header <?php echo $cad['status']; ?>">
                            <div class="cadeira-titulo">
                                <h3><?php echo htmlspecialchars($cad['cadeira_nome']); ?></h3>
                                <span class="cadeira-badge badge-<?php echo $cad['status']; ?>">
                                    <?php 
                                    echo $cad['status'] === 'em_andamento' ? 'Em Andamento' : 
                                         ($cad['status'] === 'aprovado' ? 'Aprovado' : 'Reprovado'); 
                                    ?>
                                </span>
                            </div>
                            <div class="cadeira-meta">
                                <span class="meta-item">📋 <?php echo htmlspecialchars($cad['codigo']); ?></span>
                                <span class="meta-item">📅 <?php echo $cad['semestre']; ?>º Semestre</span>
                                <span class="meta-item">⏱️ <?php echo $cad['carga_horaria']; ?>h</span>
                                <span class="meta-item">
                                    <?php echo $cad['modo'] === 'principal' ? '🎓 Principal' : '📖 Auxiliar'; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="cadeira-body">
                            <?php if ($cad['descricao']): ?>
                                <div class="cadeira-descricao">
                                    <?php echo nl2br(htmlspecialchars(substr($cad['descricao'], 0, 150))); ?>
                                    <?php echo strlen($cad['descricao']) > 150 ? '...' : ''; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="progress-section">
                                <div class="progress-label">
                                    <span>Progresso Geral</span>
                                    <span><?php echo $cad['progresso']; ?>%</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill <?php echo $cad['status']; ?>" 
                                         style="width: <?php echo $cad['progresso']; ?>%"></div>
                                </div>
                            </div>
                            
                            <div class="stats-grid">
                                <div class="stat-box">
                                    <div class="stat-value"><?php echo $cad['total_aulas']; ?></div>
                                    <div class="stat-label">Total Aulas</div>
                                </div>
                                <div class="stat-box">
                                    <div class="stat-value"><?php echo $cad['aulas_concluidas']; ?></div>
                                    <div class="stat-label">Concluídas</div>
                                </div>
                                <div class="stat-box">
                                    <div class="stat-value">
                                        <?php echo $cad['nota_final'] ? number_format($cad['nota_final'], 1) : '-'; ?>
                                    </div>
                                    <div class="stat-label">Nota Final</div>
                                </div>
                            </div>
                            
                            <div style="margin-bottom: 15px; padding: 12px; background: #f8f9fa; border-radius: 8px;">
                                <strong style="color: #2c3e50; font-size: 13px;">Docente:</strong>
                                <span style="color: #555; font-size: 13px;"><?php echo htmlspecialchars($cad['docente_nome']); ?></span>
                            </div>
                            
                            <div class="cadeira-actions">
                                <?php if ($cad['status'] === 'aprovado'): ?>
                                    <a href="aulas.php?cadeira=<?php echo $cad['cadeira_id']; ?>" 
                                       class="btn-action btn-secondary">
                                        📚 Revisar Aulas
                                    </a>
                                    <a href="certificados.php?cadeira=<?php echo $cad['cadeira_id']; ?>" 
                                       class="btn-action btn-success">
                                        🎓 Ver Certificado
                                    </a>
                                <?php else: ?>
                                    <a href="aulas.php?cadeira=<?php echo $cad['cadeira_id']; ?>" 
                                       class="btn-action btn-primary">
                                        🎥 Acessar Aulas
                                    </a>
                                    <a href="avaliacoes.php?cadeira=<?php echo $cad['cadeira_id']; ?>" 
                                       class="btn-action btn-secondary">
                                        📝 Avaliações
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">📚</div>
                <h3>Você ainda não está matriculado em nenhuma cadeira</h3>
                <p>Entre em contato com a administração para realizar sua matrícula</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>