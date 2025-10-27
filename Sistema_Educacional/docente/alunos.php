<?php
require_once '../config.php';
requireDocente();

$db = Database::getInstance()->getConnection();
$userId = getUserId();
$themeColor = getThemeColor('docente');

// Buscar cadeiras do docente
$stmt = $db->prepare("
    SELECT c.id, c.nome, c.codigo
    FROM cadeiras c
    INNER JOIN docente_cadeira dc ON c.id = dc.cadeira_id
    WHERE dc.docente_id = ? AND c.ativo = 1
    ORDER BY c.nome
");
$stmt->execute([$userId]);
$cadeiras = $stmt->fetchAll();

$cadeiraId = isset($_GET['cadeira']) ? intval($_GET['cadeira']) : null;
$alunoId = isset($_GET['aluno']) ? intval($_GET['aluno']) : null;

if ($cadeiraId) {
    // Buscar alunos da cadeira
    $stmt = $db->prepare("
        SELECT u.id, u.nome, u.email, u.foto_perfil,
               m.progresso, m.status, m.nota_final, m.data_matricula,
               (SELECT COUNT(*) FROM aulas WHERE cadeira_id = m.cadeira_id) as total_aulas,
               (SELECT COUNT(*) FROM progresso_aluno pa 
                INNER JOIN aulas a ON pa.aula_id = a.id 
                WHERE pa.aluno_id = u.id AND a.cadeira_id = m.cadeira_id AND pa.concluido = 1) as aulas_concluidas
        FROM usuarios u
        INNER JOIN matriculas m ON u.id = m.aluno_id
        WHERE m.cadeira_id = ? AND m.docente_id = ?
        ORDER BY u.nome
    ");
    $stmt->execute([$cadeiraId, $userId]);
    $alunos = $stmt->fetchAll();
    
    // Se um aluno específico foi selecionado
    if ($alunoId) {
        $alunoSelecionado = null;
        foreach ($alunos as $aluno) {
            if ($aluno['id'] == $alunoId) {
                $alunoSelecionado = $aluno;
                break;
            }
        }
        
        if ($alunoSelecionado) {
            // Buscar progresso detalhado
            $stmt = $db->prepare("
                SELECT a.*, pa.concluido, pa.data_conclusao, pa.tempo_assistido
                FROM aulas a
                LEFT JOIN progresso_aluno pa ON a.id = pa.aula_id AND pa.aluno_id = ?
                WHERE a.cadeira_id = ?
                ORDER BY a.ordem
            ");
            $stmt->execute([$alunoId, $cadeiraId]);
            $progressoAulas = $stmt->fetchAll();
            
            // Buscar tentativas de questionários
            $stmt = $db->prepare("
                SELECT q.titulo, tq.nota, tq.aprovado, tq.data_conclusao, q.nota_minima
                FROM tentativas_questionario tq
                INNER JOIN questionarios q ON tq.questionario_id = q.id
                INNER JOIN aulas a ON q.aula_id = a.id
                WHERE tq.aluno_id = ? AND a.cadeira_id = ?
                ORDER BY tq.data_conclusao DESC
            ");
            $stmt->execute([$alunoId, $cadeiraId]);
            $tentativasQuestionarios = $stmt->fetchAll();
            
            // Buscar tentativas de exame
            $stmt = $db->prepare("
                SELECT e.titulo, te.nota, te.aprovado, te.data_conclusao, e.nota_minima
                FROM tentativas_exame te
                INNER JOIN exames e ON te.exame_id = e.id
                WHERE te.aluno_id = ? AND e.cadeira_id = ?
                ORDER BY te.data_conclusao DESC
            ");
            $stmt->execute([$alunoId, $cadeiraId]);
            $tentativasExame = $stmt->fetchAll();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Alunos - <?php echo SITE_NAME; ?></title>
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
            max-width: 1600px;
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
            max-width: 1600px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .cadeira-selector {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .cadeira-selector label {
            display: block;
            margin-bottom: 10px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 16px;
        }
        
        .cadeira-selector select {
            width: 100%;
            padding: 14px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            background: white;
            cursor: pointer;
        }
        
        .content-wrapper {
            display: grid;
            grid-template-columns: 400px 1fr;
            gap: 30px;
        }
        
        .alunos-list {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            height: fit-content;
        }
        
        .alunos-list h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 22px;
        }
        
        .aluno-item {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            color: inherit;
            display: block;
            border: 2px solid transparent;
        }
        
        .aluno-item:hover {
            background: #f8f9fa;
            border-color: <?php echo $themeColor; ?>30;
        }
        
        .aluno-item.active {
            background: <?php echo $themeColor; ?>15;
            border-color: <?php echo $themeColor; ?>;
        }
        
        .aluno-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
        }
        
        .aluno-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            background: <?php echo $themeColor; ?>;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }
        
        .aluno-info {
            flex: 1;
        }
        
        .aluno-nome {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 3px;
        }
        
        .aluno-email {
            font-size: 12px;
            color: #7f8c8d;
        }
        
        .aluno-progresso-mini {
            height: 6px;
            background: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .progresso-fill-mini {
            height: 100%;
            background: <?php echo $themeColor; ?>;
            border-radius: 10px;
        }
        
        .aluno-detalhes {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .perfil-header {
            display: flex;
            align-items: center;
            gap: 25px;
            margin-bottom: 30px;
            padding-bottom: 25px;
            border-bottom: 2px solid #e0e0e0;
        }
        
        .perfil-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            background: <?php echo $themeColor; ?>;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 40px;
            border: 4px solid <?php echo $themeColor; ?>30;
        }
        
        .perfil-info h2 {
            color: #2c3e50;
            margin-bottom: 5px;
            font-size: 28px;
        }
        
        .perfil-info p {
            color: #7f8c8d;
            font-size: 15px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, <?php echo $themeColor; ?>15 0%, transparent 100%);
            padding: 20px;
            border-radius: 12px;
            border: 2px solid <?php echo $themeColor; ?>30;
        }
        
        .stat-label {
            font-size: 13px;
            color: #7f8c8d;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: <?php echo $themeColor; ?>;
        }
        
        .section-title {
            color: #2c3e50;
            font-size: 20px;
            margin: 30px 0 15px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid <?php echo $themeColor; ?>;
        }
        
        .progresso-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        
        .progresso-table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            color: #2c3e50;
            text-transform: uppercase;
        }
        
        .progresso-table td {
            padding: 12px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .progresso-table tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .badge-concluido {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-pendente {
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
        
        .tentativa-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .tentativa-info {
            flex: 1;
        }
        
        .tentativa-titulo {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 3px;
        }
        
        .tentativa-data {
            font-size: 12px;
            color: #7f8c8d;
        }
        
        .tentativa-nota {
            font-size: 24px;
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
        
        @media (max-width: 1024px) {
            .content-wrapper {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand">👨‍🎓 Meus Alunos</div>
            <a href="../dashboard.php" class="btn-back">← Dashboard</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="cadeira-selector">
            <label for="cadeira_select">Selecione a Cadeira:</label>
            <select id="cadeira_select" onchange="if(this.value) window.location.href='alunos.php?cadeira='+this.value">
                <option value="">Escolha uma cadeira...</option>
                <?php foreach ($cadeiras as $cad): ?>
                    <option value="<?php echo $cad['id']; ?>" <?php echo $cadeiraId == $cad['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cad['nome'] . ' (' . $cad['codigo'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <?php if ($cadeiraId && isset($alunos)): ?>
            <div class="content-wrapper">
                <!-- Lista de Alunos -->
                <div class="alunos-list">
                    <h2>Alunos (<?php echo count($alunos); ?>)</h2>
                    <?php if (count($alunos) > 0): ?>
                        <?php foreach ($alunos as $aluno): ?>
                            <a href="alunos.php?cadeira=<?php echo $cadeiraId; ?>&aluno=<?php echo $aluno['id']; ?>" 
                               class="aluno-item <?php echo $alunoId == $aluno['id'] ? 'active' : ''; ?>">
                                <div class="aluno-header">
                                    <?php if ($aluno['foto_perfil'] && file_exists('../' . UPLOAD_PATH . 'fotos/' . $aluno['foto_perfil'])): ?>
                                        <img src="../uploads/fotos/<?php echo htmlspecialchars($aluno['foto_perfil']); ?>" 
                                             alt="" class="aluno-avatar">
                                    <?php else: ?>
                                        <div class="aluno-avatar">
                                            <?php echo strtoupper(substr($aluno['nome'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="aluno-info">
                                        <div class="aluno-nome"><?php echo htmlspecialchars($aluno['nome']); ?></div>
                                        <div class="aluno-email"><?php echo htmlspecialchars($aluno['email']); ?></div>
                                    </div>
                                </div>
                                <div class="aluno-progresso-mini">
                                    <div class="progresso-fill-mini" style="width: <?php echo $aluno['progresso']; ?>%"></div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">👥</div>
                            <p>Nenhum aluno matriculado</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Detalhes do Aluno -->
                <div class="aluno-detalhes">
                    <?php if ($alunoSelecionado): ?>
                        <div class="perfil-header">
                            <?php if ($alunoSelecionado['foto_perfil']): ?>
                                <img src="../uploads/fotos/<?php echo htmlspecialchars($alunoSelecionado['foto_perfil']); ?>" 
                                     alt="" class="perfil-avatar">
                            <?php else: ?>
                                <div class="perfil-avatar">
                                    <?php echo strtoupper(substr($alunoSelecionado['nome'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="perfil-info">
                                <h2><?php echo htmlspecialchars($alunoSelecionado['nome']); ?></h2>
                                <p><?php echo htmlspecialchars($alunoSelecionado['email']); ?></p>
                                <p style="margin-top: 5px;">
                                    <span class="status-badge badge-<?php echo $alunoSelecionado['status']; ?>">
                                        <?php 
                                        echo $alunoSelecionado['status'] === 'em_andamento' ? 'Em Andamento' : 
                                             ($alunoSelecionado['status'] === 'aprovado' ? 'Aprovado' : 'Reprovado'); 
                                        ?>
                                    </span>
                                </p>
                            </div>
                        </div>
                        
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-label">Progresso</div>
                                <div class="stat-value"><?php echo $alunoSelecionado['progresso']; ?>%</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-label">Aulas Concluídas</div>
                                <div class="stat-value"><?php echo $alunoSelecionado['aulas_concluidas']; ?>/<?php echo $alunoSelecionado['total_aulas']; ?></div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-label">Nota Final</div>
                                <div class="stat-value"><?php echo $alunoSelecionado['nota_final'] ? number_format($alunoSelecionado['nota_final'], 1) : '-'; ?></div>
                            </div>
                        </div>
                        
                        <h3 class="section-title">Progresso nas Aulas</h3>
                        <table class="progresso-table">
                            <thead>
                                <tr>
                                    <th>Ordem</th>
                                    <th>Aula</th>
                                    <th>Status</th>
                                    <th>Data Conclusão</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($progressoAulas as $prog): ?>
                                    <tr>
                                        <td><?php echo $prog['ordem']; ?></td>
                                        <td><?php echo htmlspecialchars($prog['titulo']); ?></td>
                                        <td>
                                            <span class="status-badge badge-<?php echo $prog['concluido'] ? 'concluido' : 'pendente'; ?>">
                                                <?php echo $prog['concluido'] ? '✓ Concluído' : 'Pendente'; ?>
                                            </span>
                                        </td>
                                        <td><?php echo $prog['data_conclusao'] ? formatDate($prog['data_conclusao']) : '-'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <?php if (count($tentativasQuestionarios) > 0): ?>
                            <h3 class="section-title">Questionários Realizados</h3>
                            <?php foreach ($tentativasQuestionarios as $tent): ?>
                                <div class="tentativa-item">
                                    <div class="tentativa-info">
                                        <div class="tentativa-titulo"><?php echo htmlspecialchars($tent['titulo']); ?></div>
                                        <div class="tentativa-data"><?php echo formatDate($tent['data_conclusao']); ?></div>
                                    </div>
                                    <div>
                                        <div class="tentativa-nota"><?php echo number_format($tent['nota'], 1); ?></div>
                                        <span class="status-badge badge-<?php echo $tent['aprovado'] ? 'aprovado' : 'reprovado'; ?>">
                                            <?php echo $tent['aprovado'] ? 'Aprovado' : 'Reprovado'; ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        
                        <?php if (count($tentativasExame) > 0): ?>
                            <h3 class="section-title">Exames Finais</h3>
                            <?php foreach ($tentativasExame as $tent): ?>
                                <div class="tentativa-item" style="background: linear-gradient(135deg, #667eea15 0%, transparent 100%);">
                                    <div class="tentativa-info">
                                        <div class="tentativa-titulo">⭐ <?php echo htmlspecialchars($tent['titulo']); ?></div>
                                        <div class="tentativa-data"><?php echo formatDate($tent['data_conclusao']); ?></div>
                                    </div>
                                    <div>
                                        <div class="tentativa-nota"><?php echo number_format($tent['nota'], 1); ?></div>
                                        <span class="status-badge badge-<?php echo $tent['aprovado'] ? 'aprovado' : 'reprovado'; ?>">
                                            <?php echo $tent['aprovado'] ? 'Aprovado' : 'Reprovado'; ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">👤</div>
                            <h3>Selecione um Aluno</h3>
                            <p>Escolha um aluno na lista ao lado para ver os detalhes</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">📚</div>
                <h3>Selecione uma Cadeira</h3>
                <p>Escolha uma cadeira acima para ver seus alunos</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>