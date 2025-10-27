<?php
require_once 'config.php';
requireLogin();

$db = Database::getInstance()->getConnection();
$userId = getUserId();
$userType = getUserType();
$userName = getUserName();

// Buscar estatísticas baseadas no tipo de usuário
$stats = [];

try {
    if (isAdmin()) {
        // Estatísticas do Administrador
        $stmt = $db->query("SELECT COUNT(*) as total FROM usuarios WHERE tipo = 'docente' AND ativo = 1");
        $stats['docentes'] = $stmt->fetch()['total'];
        
        $stmt = $db->query("SELECT COUNT(*) as total FROM usuarios WHERE tipo = 'aluno' AND ativo = 1");
        $stats['alunos'] = $stmt->fetch()['total'];
        
        $stmt = $db->query("SELECT COUNT(*) as total FROM cadeiras WHERE ativo = 1");
        $stats['cadeiras'] = $stmt->fetch()['total'];
        
        $stmt = $db->query("SELECT COUNT(*) as total FROM matriculas WHERE status = 'em_andamento'");
        $stats['matriculas_ativas'] = $stmt->fetch()['total'];
        
    } elseif (isDocente()) {
        // Estatísticas do Docente
        $stmt = $db->prepare("SELECT COUNT(DISTINCT m.aluno_id) as total 
                              FROM matriculas m 
                              WHERE m.docente_id = ?");
        $stmt->execute([$userId]);
        $stats['meus_alunos'] = $stmt->fetch()['total'];
        
        $stmt = $db->prepare("SELECT COUNT(DISTINCT dc.cadeira_id) as total 
                              FROM docente_cadeira dc 
                              WHERE dc.docente_id = ?");
        $stmt->execute([$userId]);
        $stats['minhas_cadeiras'] = $stmt->fetch()['total'];
        
        $stmt = $db->prepare("SELECT COUNT(*) as total 
                              FROM mensagens_chat 
                              WHERE destinatario_id = ? AND lida = 0");
        $stmt->execute([$userId]);
        $stats['mensagens_nao_lidas'] = $stmt->fetch()['total'];
        
        $stmt = $db->prepare("SELECT COUNT(*) as total 
                              FROM comentarios c
                              INNER JOIN aulas a ON c.aula_id = a.id
                              INNER JOIN docente_cadeira dc ON a.cadeira_id = dc.cadeira_id
                              WHERE dc.docente_id = ?
                              ORDER BY c.criado_em DESC
                              LIMIT 1");
        $stmt->execute([$userId]);
        $stats['comentarios_recentes'] = $stmt->fetch()['total'];
        
    } elseif (isAluno()) {
        // Estatísticas do Aluno
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM matriculas WHERE aluno_id = ?");
        $stmt->execute([$userId]);
        $stats['minhas_matriculas'] = $stmt->fetch()['total'];
        
        $stmt = $db->prepare("SELECT COUNT(*) as total 
                              FROM matriculas 
                              WHERE aluno_id = ? AND status = 'aprovado'");
        $stmt->execute([$userId]);
        $stats['cadeiras_concluidas'] = $stmt->fetch()['total'];
        
        $stmt = $db->prepare("SELECT AVG(progresso) as media 
                              FROM matriculas 
                              WHERE aluno_id = ? AND status = 'em_andamento'");
        $stmt->execute([$userId]);
        $stats['progresso_medio'] = round($stmt->fetch()['media'] ?? 0);
        
        $stmt = $db->prepare("SELECT COUNT(*) as total 
                              FROM mensagens_chat 
                              WHERE destinatario_id = ? AND lida = 0");
        $stmt->execute([$userId]);
        $stats['mensagens_nao_lidas'] = $stmt->fetch()['total'];
    }
} catch (PDOException $e) {
    // Log do erro
}

$themeColor = getThemeColor($userType);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo SITE_NAME; ?></title>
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
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
        }
        
        .navbar-brand {
            font-size: 24px;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-badge {
            width: 35px;
            height: 35px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 16px;
        }
        
        .navbar-user {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-info {
            text-align: right;
        }
        
        .user-name {
            font-weight: 600;
            font-size: 16px;
        }
        
        .user-role {
            font-size: 12px;
            opacity: 0.9;
            text-transform: uppercase;
        }
        
        .btn-logout {
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-logout:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .welcome-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .welcome-section h1 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 32px;
        }
        
        .welcome-section p {
            color: #7f8c8d;
            font-size: 16px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border-left: 4px solid <?php echo $themeColor; ?>;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .stat-label {
            color: #7f8c8d;
            font-size: 14px;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .stat-value {
            font-size: 36px;
            font-weight: bold;
            color: <?php echo $themeColor; ?>;
        }
        
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }
        
        .menu-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        
        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .menu-icon {
            width: 60px;
            height: 60px;
            background: <?php echo $themeColor; ?>;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: white;
            margin-bottom: 20px;
        }
        
        .menu-title {
            font-size: 20px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .menu-description {
            color: #7f8c8d;
            font-size: 14px;
            line-height: 1.6;
        }
        
        .flash-message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            animation: slideInDown 0.5s;
        }
        
        .flash-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        
        .flash-error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        
        .flash-info {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
        }
        
        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @media (max-width: 768px) {
            .navbar-content {
                flex-direction: column;
                height: auto;
                padding: 15px 20px;
                gap: 15px;
            }
            
            .user-info {
                text-align: center;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .menu-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand">
                <div class="user-badge">
                    <?php echo strtoupper(substr($userType, 0, 1)); ?>
                </div>
                <span><?php echo SITE_NAME; ?></span>
            </div>
            
            <div class="navbar-user">
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($userName); ?></div>
                    <div class="user-role">
                        <?php 
                        echo $userType === 'admin' ? 'Administrador' : 
                             ($userType === 'docente' ? 'Docente' : 'Aluno'); 
                        ?>
                    </div>
                </div>
                <a href="logout.php" class="btn-logout">Sair</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <?php
        $flash = getFlashMessage();
        if ($flash):
        ?>
            <div class="flash-message flash-<?php echo $flash['type']; ?>">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
        <?php endif; ?>
        
        <div class="welcome-section">
            <h1>Bem-vindo, <?php echo htmlspecialchars($userName); ?>!</h1>
            <p>
                <?php
                if (isAdmin()) {
                    echo "Painel de Administração - Gerencie utilizadores, cadeiras e todo o sistema.";
                } elseif (isDocente()) {
                    echo "Painel do Docente - Gerencie suas aulas, alunos e avaliações.";
                } else {
                    echo "Painel do Aluno - Acesse suas cadeiras, aulas e acompanhe seu progresso.";
                }
                ?>
            </p>
        </div>
        
        <div class="stats-grid">
            <?php if (isAdmin()): ?>
                <div class="stat-card">
                    <div class="stat-label">Docentes</div>
                    <div class="stat-value"><?php echo $stats['docentes']; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Alunos</div>
                    <div class="stat-value"><?php echo $stats['alunos']; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Cadeiras</div>
                    <div class="stat-value"><?php echo $stats['cadeiras']; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Matrículas Ativas</div>
                    <div class="stat-value"><?php echo $stats['matriculas_ativas']; ?></div>
                </div>
            <?php elseif (isDocente()): ?>
                <div class="stat-card">
                    <div class="stat-label">Meus Alunos</div>
                    <div class="stat-value"><?php echo $stats['meus_alunos']; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Minhas Cadeiras</div>
                    <div class="stat-value"><?php echo $stats['minhas_cadeiras']; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Mensagens</div>
                    <div class="stat-value"><?php echo $stats['mensagens_nao_lidas']; ?></div>
                </div>
            <?php else: ?>
                <div class="stat-card">
                    <div class="stat-label">Cadeiras Matriculadas</div>
                    <div class="stat-value"><?php echo $stats['minhas_matriculas']; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Concluídas</div>
                    <div class="stat-value"><?php echo $stats['cadeiras_concluidas']; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Progresso Médio</div>
                    <div class="stat-value"><?php echo $stats['progresso_medio']; ?>%</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Mensagens</div>
                    <div class="stat-value"><?php echo $stats['mensagens_nao_lidas']; ?></div>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="menu-grid">
            <?php if (isAdmin()): ?>
                <a href="admin/usuarios.php" class="menu-card">
                    <div class="menu-icon">👥</div>
                    <div class="menu-title">Gerir Utilizadores</div>
                    <div class="menu-description">Criar, editar e gerenciar contas de docentes e alunos.</div>
                </a>
                
                <a href="admin/cadeiras.php" class="menu-card">
                    <div class="menu-icon">📚</div>
                    <div class="menu-title">Gerir Cadeiras</div>
                    <div class="menu-description">Administrar cadeiras/disciplinas e associar docentes.</div>
                </a>
                
                <a href="admin/matriculas.php" class="menu-card">
                    <div class="menu-icon">📝</div>
                    <div class="menu-title">Matrículas</div>
                    <div class="menu-description">Gerenciar matrículas de alunos nas cadeiras.</div>
                </a>
                
                <a href="perfil.php" class="menu-card">
                    <div class="menu-icon">⚙️</div>
                    <div class="menu-title">Meu Perfil</div>
                    <div class="menu-description">Atualizar informações pessoais e senha.</div>
                </a>
                
            <?php elseif (isDocente()): ?>
                <a href="docente/cadeiras.php" class="menu-card">
                    <div class="menu-icon">📚</div>
                    <div class="menu-title">Minhas Cadeiras</div>
                    <div class="menu-description">Visualizar e gerenciar suas cadeiras.</div>
                </a>
                
                <a href="docente/aulas.php" class="menu-card">
                    <div class="menu-icon">🎥</div>
                    <div class="menu-title">Vídeo-Aulas</div>
                    <div class="menu-description">Criar e gerenciar vídeo-aulas e materiais.</div>
                </a>
                
                <a href="docente/questionarios.php" class="menu-card">
                    <div class="menu-icon">❓</div>
                    <div class="menu-title">Questionários</div>
                    <div class="menu-description">Criar e gerenciar questionários e exames.</div>
                </a>
                
                <a href="docente/alunos.php" class="menu-card">
                    <div class="menu-icon">👨‍🎓</div>
                    <div class="menu-title">Meus Alunos</div>
                    <div class="menu-description">Acompanhar progresso e desempenho dos alunos.</div>
                </a>
                
                <a href="chat.php" class="menu-card">
                    <div class="menu-icon">💬</div>
                    <div class="menu-title">Chat</div>
                    <div class="menu-description">Comunicar com os alunos.</div>
                </a>
                
                <a href="perfil.php" class="menu-card">
                    <div class="menu-icon">⚙️</div>
                    <div class="menu-title">Meu Perfil</div>
                    <div class="menu-description">Atualizar informações pessoais e senha.</div>
                </a>
                
            <?php else: ?>
                <a href="aluno/cadeiras.php" class="menu-card">
                    <div class="menu-icon">📚</div>
                    <div class="menu-title">Minhas Cadeiras</div>
                    <div class="menu-description">Acessar suas cadeiras matriculadas.</div>
                </a>
                
                <a href="aluno/aulas.php" class="menu-card">
                    <div class="menu-icon">🎥</div>
                    <div class="menu-title">Vídeo-Aulas</div>
                    <div class="menu-description">Assistir aulas e baixar materiais.</div>
                </a>
                
                <a href="aluno/avaliacoes.php" class="menu-card">
                    <div class="menu-icon">📝</div>
                    <div class="menu-title">Avaliações</div>
                    <div class="menu-description">Realizar questionários e exames.</div>
                </a>
                
                <a href="aluno/certificados.php" class="menu-card">
                    <div class="menu-icon">🎓</div>
                    <div class="menu-title">Certificados</div>
                    <div class="menu-description">Visualizar e baixar seus certificados.</div>
                </a>
                
                <a href="chat.php" class="menu-card">
                    <div class="menu-icon">💬</div>
                    <div class="menu-title">Chat</div>
                    <div class="menu-description">Comunicar com seus docentes.</div>
                </a>
                
                <a href="perfil.php" class="menu-card">
                    <div class="menu-icon">⚙️</div>
                    <div class="menu-title">Meu Perfil</div>
                    <div class="menu-description">Atualizar informações pessoais e senha.</div>
                </a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>