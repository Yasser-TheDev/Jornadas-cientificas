<?php
require_once '../config.php';
requireAluno();

$db = Database::getInstance()->getConnection();
$userId = getUserId();
$userName = getUserName();
$themeColor = getThemeColor('aluno');

// Buscar certificados do aluno
$stmt = $db->prepare("
    SELECT c.*, cad.nome as cadeira_nome, cad.codigo, cad.carga_horaria,
           m.data_matricula, m.progresso
    FROM certificados c
    INNER JOIN cadeiras cad ON c.cadeira_id = cad.id
    INNER JOIN matriculas m ON c.matricula_id = m.id
    WHERE c.aluno_id = ?
    ORDER BY c.data_emissao DESC
");
$stmt->execute([$userId]);
$certificados = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Certificados - <?php echo SITE_NAME; ?></title>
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
            text-align: center;
            margin-bottom: 50px;
        }
        
        .page-header h1 {
            color: #2c3e50;
            font-size: 36px;
            margin-bottom: 10px;
        }
        
        .page-header p {
            color: #7f8c8d;
            font-size: 16px;
        }
        
        .certificados-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(500px, 1fr));
            gap: 30px;
        }
        
        .certificado-card {
            background: white;
            border-radius: 20px;
            padding: 0;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            overflow: hidden;
            transition: all 0.3s;
            border: 3px solid #f0f0f0;
        }
        
        .certificado-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 40px rgba(0,0,0,0.12);
            border-color: <?php echo $themeColor; ?>;
        }
        
        .certificado-header {
            background: linear-gradient(135deg, <?php echo $themeColor; ?> 0%, <?php echo $themeColor; ?>dd 100%);
            color: white;
            padding: 30px;
            text-align: center;
            position: relative;
        }
        
        .certificado-icon {
            font-size: 60px;
            margin-bottom: 15px;
        }
        
        .certificado-titulo {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 8px;
        }
        
        .certificado-subtitulo {
            font-size: 14px;
            opacity: 0.95;
        }
        
        .certificado-body {
            padding: 30px;
        }
        
        .info-group {
            margin-bottom: 20px;
        }
        
        .info-label {
            font-size: 12px;
            text-transform: uppercase;
            color: #7f8c8d;
            font-weight: 600;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }
        
        .info-value {
            font-size: 16px;
            color: #2c3e50;
            font-weight: 600;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .nota-destaque {
            background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
            color: #856404;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 25px;
            border: 2px solid #ffc107;
        }
        
        .nota-destaque .nota-label {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .nota-destaque .nota-valor {
            font-size: 48px;
            font-weight: bold;
        }
        
        .codigo-verificacao {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 25px;
            border: 2px dashed #dee2e6;
        }
        
        .codigo-label {
            font-size: 12px;
            color: #7f8c8d;
            margin-bottom: 8px;
        }
        
        .codigo-valor {
            font-family: 'Courier New', monospace;
            font-size: 18px;
            font-weight: bold;
            color: #2c3e50;
            letter-spacing: 2px;
        }
        
        .certificado-actions {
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
        
        .btn-download {
            background: <?php echo $themeColor; ?>;
            color: white;
        }
        
        .btn-download:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }
        
        .btn-view {
            background: #6c757d;
            color: white;
        }
        
        .btn-view:hover {
            background: #5a6268;
        }
        
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: #7f8c8d;
        }
        
        .empty-state-icon {
            font-size: 100px;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .empty-state p {
            font-size: 16px;
            margin-bottom: 30px;
        }
        
        .stats-summary {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .stats-summary h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 24px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .stat-box {
            background: linear-gradient(135deg, <?php echo $themeColor; ?>15 0%, transparent 100%);
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            border: 2px solid <?php echo $themeColor; ?>30;
        }
        
        .stat-box-icon {
            font-size: 36px;
            margin-bottom: 10px;
        }
        
        .stat-box-value {
            font-size: 32px;
            font-weight: bold;
            color: <?php echo $themeColor; ?>;
            margin-bottom: 5px;
        }
        
        .stat-box-label {
            font-size: 14px;
            color: #7f8c8d;
            font-weight: 600;
        }
        
        @media (max-width: 768px) {
            .certificados-grid {
                grid-template-columns: 1fr;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand">🎓 Meus Certificados</div>
            <a href="cadeiras.php" class="btn-back">← Minhas Cadeiras</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="page-header">
            <h1>Meus Certificados</h1>
            <p>Parabéns pelas conquistas! Baixe e compartilhe seus certificados</p>
        </div>
        
        <?php if (count($certificados) > 0): ?>
            <div class="stats-summary">
                <h2>Resumo das Conquistas</h2>
                <div class="stats-grid">
                    <div class="stat-box">
                        <div class="stat-box-icon">🎓</div>
                        <div class="stat-box-value"><?php echo count($certificados); ?></div>
                        <div class="stat-box-label">Certificados Obtidos</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-box-icon">📊</div>
                        <div class="stat-box-value">
                            <?php 
                            $mediaNotas = array_sum(array_column($certificados, 'nota_final')) / count($certificados);
                            echo number_format($mediaNotas, 1);
                            ?>
                        </div>
                        <div class="stat-box-label">Média Geral</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-box-icon">⏱️</div>
                        <div class="stat-box-value">
                            <?php 
                            $totalHoras = array_sum(array_column($certificados, 'carga_horaria'));
                            echo $totalHoras;
                            ?>
                        </div>
                        <div class="stat-box-label">Horas de Estudo</div>
                    </div>
                </div>
            </div>
            
            <div class="certificados-grid">
                <?php foreach ($certificados as $cert): ?>
                    <div class="certificado-card">
                        <div class="certificado-header">
                            <div class="certificado-icon">🏆</div>
                            <div class="certificado-titulo"><?php echo htmlspecialchars($cert['cadeira_nome']); ?></div>
                            <div class="certificado-subtitulo">Certificado de Conclusão</div>
                        </div>
                        
                        <div class="certificado-body">
                            <div class="nota-destaque">
                                <div class="nota-label">Nota Final</div>
                                <div class="nota-valor"><?php echo number_format($cert['nota_final'], 1); ?></div>
                            </div>
                            
                            <div class="info-grid">
                                <div class="info-group">
                                    <div class="info-label">Código da Cadeira</div>
                                    <div class="info-value"><?php echo htmlspecialchars($cert['codigo']); ?></div>
                                </div>
                                <div class="info-group">
                                    <div class="info-label">Carga Horária</div>
                                    <div class="info-value"><?php echo $cert['carga_horaria']; ?> horas</div>
                                </div>
                                <div class="info-group">
                                    <div class="info-label">Data de Emissão</div>
                                    <div class="info-value"><?php echo date('d/m/Y', strtotime($cert['data_emissao'])); ?></div>
                                </div>
                                <div class="info-group">
                                    <div class="info-label">Progresso</div>
                                    <div class="info-value"><?php echo $cert['progresso']; ?>% Concluído</div>
                                </div>
                            </div>
                            
                            <div class="codigo-verificacao">
                                <div class="codigo-label">Código de Verificação</div>
                                <div class="codigo-valor"><?php echo htmlspecialchars($cert['codigo_certificado']); ?></div>
                            </div>
                            
                            <div class="certificado-actions">
                                <?php if ($cert['caminho_pdf'] && file_exists('../' . $cert['caminho_pdf'])): ?>
                                    <a href="../<?php echo htmlspecialchars($cert['caminho_pdf']); ?>" 
                                       download class="btn-action btn-download">
                                        ⬇️ Baixar PDF
                                    </a>
                                    <a href="../<?php echo htmlspecialchars($cert['caminho_pdf']); ?>" 
                                       target="_blank" class="btn-action btn-view">
                                        👁️ Visualizar
                                    </a>
                                <?php else: ?>
                                    <button class="btn-action btn-download" onclick="alert('Certificado em processamento...')">
                                        ⏳ Processando...
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">🎓</div>
                <h3>Nenhum Certificado Ainda</h3>
                <p>Complete suas cadeiras com sucesso para receber certificados</p>
                <a href="cadeiras.php" class="btn-action btn-download" style="display: inline-flex; margin-top: 20px;">
                    📚 Ir para Minhas Cadeiras
                </a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>