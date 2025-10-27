<?php
require_once 'config.php';
requireLogin();

$db = Database::getInstance()->getConnection();
$userId = getUserId();
$userType = getUserType();
$themeColor = getThemeColor($userType);

// Buscar contatos (docentes ou alunos dependendo do perfil)
$contatos = [];
if (isAluno()) {
    // Aluno vê seus docentes
    $stmt = $db->prepare("
        SELECT DISTINCT u.id, u.nome, u.email, u.foto_perfil,
               (SELECT COUNT(*) FROM mensagens_chat 
                WHERE remetente_id = u.id AND destinatario_id = ? AND lida = 0) as nao_lidas
        FROM usuarios u
        INNER JOIN matriculas m ON m.docente_id = u.id
        WHERE m.aluno_id = ? AND u.tipo = 'docente'
        ORDER BY u.nome
    ");
    $stmt->execute([$userId, $userId]);
    $contatos = $stmt->fetchAll();
} elseif (isDocente()) {
    // Docente vê seus alunos
    $stmt = $db->prepare("
        SELECT DISTINCT u.id, u.nome, u.email, u.foto_perfil,
               (SELECT COUNT(*) FROM mensagens_chat 
                WHERE remetente_id = u.id AND destinatario_id = ? AND lida = 0) as nao_lidas
        FROM usuarios u
        INNER JOIN matriculas m ON m.aluno_id = u.id
        WHERE m.docente_id = ? AND u.tipo = 'aluno'
        ORDER BY u.nome
    ");
    $stmt->execute([$userId, $userId]);
    $contatos = $stmt->fetchAll();
}

// Contato selecionado
$contatoSelecionadoId = isset($_GET['contato']) ? intval($_GET['contato']) : null;
$contatoSelecionado = null;
$mensagens = [];

if ($contatoSelecionadoId) {
    // Buscar dados do contato
    foreach ($contatos as $c) {
        if ($c['id'] == $contatoSelecionadoId) {
            $contatoSelecionado = $c;
            break;
        }
    }
    
    if ($contatoSelecionado) {
        // Marcar mensagens como lidas
        $stmt = $db->prepare("
            UPDATE mensagens_chat SET lida = 1 
            WHERE remetente_id = ? AND destinatario_id = ?
        ");
        $stmt->execute([$contatoSelecionadoId, $userId]);
        
        // Buscar mensagens
        $stmt = $db->prepare("
            SELECT m.*, u.nome as remetente_nome
            FROM mensagens_chat m
            INNER JOIN usuarios u ON m.remetente_id = u.id
            WHERE (m.remetente_id = ? AND m.destinatario_id = ?)
               OR (m.remetente_id = ? AND m.destinatario_id = ?)
            ORDER BY m.enviado_em ASC
        ");
        $stmt->execute([$userId, $contatoSelecionadoId, $contatoSelecionadoId, $userId]);
        $mensagens = $stmt->fetchAll();
    }
}

// Processar envio de mensagem
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send') {
    $destinatarioId = intval($_POST['destinatario_id'] ?? 0);
    $mensagem = trim($_POST['mensagem'] ?? '');
    
    if (!empty($mensagem) && $destinatarioId > 0) {
        try {
            $stmt = $db->prepare("
                INSERT INTO mensagens_chat (remetente_id, destinatario_id, mensagem) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$userId, $destinatarioId, $mensagem]);
            
            // Redirecionar para atualizar
            header("Location: chat.php?contato=" . $destinatarioId);
            exit();
        } catch (PDOException $e) {
            $error = "Erro ao enviar mensagem.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - <?php echo SITE_NAME; ?></title>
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
        
        .chat-container {
            max-width: 1400px;
            margin: 20px auto;
            height: calc(100vh - 110px);
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 20px;
            padding: 0 20px;
        }
        
        .contacts-panel {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            flex-direction: column;
        }
        
        .contacts-header {
            background: <?php echo $themeColor; ?>;
            color: white;
            padding: 20px;
            font-weight: 600;
            font-size: 18px;
        }
        
        .contacts-list {
            flex: 1;
            overflow-y: auto;
        }
        
        .contact-item {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            color: inherit;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .contact-item:hover {
            background: #f8f9fa;
        }
        
        .contact-item.active {
            background: <?php echo $themeColor; ?>15;
            border-left: 4px solid <?php echo $themeColor; ?>;
        }
        
        .contact-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            background: <?php echo $themeColor; ?>;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 20px;
            flex-shrink: 0;
        }
        
        .contact-info {
            flex: 1;
            min-width: 0;
        }
        
        .contact-name {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 3px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .contact-email {
            font-size: 13px;
            color: #7f8c8d;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .unread-badge {
            background: #e74c3c;
            color: white;
            border-radius: 20px;
            padding: 3px 8px;
            font-size: 12px;
            font-weight: 600;
            min-width: 20px;
            text-align: center;
        }
        
        .chat-panel {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            flex-direction: column;
        }
        
        .chat-header {
            background: <?php echo $themeColor; ?>;
            color: white;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .chat-header-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
        }
        
        .chat-header-info h3 {
            margin-bottom: 3px;
        }
        
        .chat-header-info p {
            font-size: 13px;
            opacity: 0.9;
        }
        
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            background: #f8f9fa;
        }
        
        .message {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }
        
        .message.sent {
            flex-direction: row-reverse;
        }
        
        .message-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #bdc3c7;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 14px;
            flex-shrink: 0;
        }
        
        .message-content {
            max-width: 60%;
        }
        
        .message-bubble {
            padding: 12px 16px;
            border-radius: 18px;
            word-wrap: break-word;
            line-height: 1.5;
        }
        
        .message.received .message-bubble {
            background: white;
            color: #2c3e50;
            border-bottom-left-radius: 4px;
        }
        
        .message.sent .message-bubble {
            background: <?php echo $themeColor; ?>;
            color: white;
            border-bottom-right-radius: 4px;
        }
        
        .message-time {
            font-size: 11px;
            color: #95a5a6;
            margin-top: 5px;
            padding: 0 5px;
        }
        
        .message.sent .message-time {
            text-align: right;
        }
        
        .chat-input-area {
            padding: 20px;
            border-top: 1px solid #e0e0e0;
            background: white;
        }
        
        .chat-input-form {
            display: flex;
            gap: 10px;
        }
        
        .chat-input-form textarea {
            flex: 1;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 25px;
            font-size: 15px;
            resize: none;
            font-family: inherit;
            transition: all 0.3s;
        }
        
        .chat-input-form textarea:focus {
            outline: none;
            border-color: <?php echo $themeColor; ?>;
        }
        
        .btn-send {
            background: <?php echo $themeColor; ?>;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-send:hover {
            opacity: 0.9;
            transform: scale(1.05);
        }
        
        .empty-chat {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            color: #95a5a6;
            gap: 15px;
        }
        
        .empty-chat-icon {
            font-size: 80px;
        }
        
        @media (max-width: 768px) {
            .chat-container {
                grid-template-columns: 1fr;
                height: auto;
            }
            
            .contacts-panel {
                max-height: 300px;
            }
            
            .chat-panel {
                height: calc(100vh - 450px);
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand">💬 Chat</div>
            <a href="dashboard.php" class="btn-back">← Voltar ao Dashboard</a>
        </div>
    </nav>
    
    <div class="chat-container">
        <!-- Painel de Contatos -->
        <div class="contacts-panel">
            <div class="contacts-header">
                <?php echo isAluno() ? 'Meus Docentes' : 'Meus Alunos'; ?>
            </div>
            <div class="contacts-list">
                <?php if (count($contatos) > 0): ?>
                    <?php foreach ($contatos as $contato): ?>
                        <a href="chat.php?contato=<?php echo $contato['id']; ?>" 
                           class="contact-item <?php echo $contatoSelecionadoId == $contato['id'] ? 'active' : ''; ?>">
                            <?php if ($contato['foto_perfil'] && file_exists(UPLOAD_PATH . 'fotos/' . $contato['foto_perfil'])): ?>
                                <img src="uploads/fotos/<?php echo htmlspecialchars($contato['foto_perfil']); ?>" 
                                     alt="" class="contact-avatar">
                            <?php else: ?>
                                <div class="contact-avatar">
                                    <?php echo strtoupper(substr($contato['nome'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="contact-info">
                                <div class="contact-name"><?php echo htmlspecialchars($contato['nome']); ?></div>
                                <div class="contact-email"><?php echo htmlspecialchars($contato['email']); ?></div>
                            </div>
                            
                            <?php if ($contato['nao_lidas'] > 0): ?>
                                <span class="unread-badge"><?php echo $contato['nao_lidas']; ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="padding: 40px 20px; text-align: center; color: #95a5a6;">
                        <p>Nenhum contato disponível</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Painel de Chat -->
        <div class="chat-panel">
            <?php if ($contatoSelecionado): ?>
                <div class="chat-header">
                    <?php if ($contatoSelecionado['foto_perfil'] && file_exists(UPLOAD_PATH . 'fotos/' . $contatoSelecionado['foto_perfil'])): ?>
                        <img src="uploads/fotos/<?php echo htmlspecialchars($contatoSelecionado['foto_perfil']); ?>" 
                             alt="" class="chat-header-avatar">
                    <?php else: ?>
                        <div class="chat-header-avatar">
                            <?php echo strtoupper(substr($contatoSelecionado['nome'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="chat-header-info">
                        <h3><?php echo htmlspecialchars($contatoSelecionado['nome']); ?></h3>
                        <p><?php echo htmlspecialchars($contatoSelecionado['email']); ?></p>
                    </div>
                </div>
                
                <div class="chat-messages" id="chatMessages">
                    <?php foreach ($mensagens as $msg): ?>
                        <div class="message <?php echo $msg['remetente_id'] == $userId ? 'sent' : 'received'; ?>">
                            <div class="message-avatar">
                                <?php echo strtoupper(substr($msg['remetente_nome'], 0, 1)); ?>
                            </div>
                            <div class="message-content">
                                <div class="message-bubble">
                                    <?php echo nl2br(htmlspecialchars($msg['mensagem'])); ?>
                                </div>
                                <div class="message-time">
                                    <?php echo formatDate($msg['enviado_em']); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="chat-input-area">
                    <form method="POST" class="chat-input-form" onsubmit="return validarMensagem()">
                        <input type="hidden" name="action" value="send">
                        <input type="hidden" name="destinatario_id" value="<?php echo $contatoSelecionado['id']; ?>">
                        <textarea name="mensagem" id="mensagemInput" rows="1" 
                                  placeholder="Digite sua mensagem..." 
                                  onkeydown="handleKeyPress(event)"></textarea>
                        <button type="submit" class="btn-send">Enviar</button>
                    </form>
                </div>
            <?php else: ?>
                <div class="empty-chat">
                    <div class="empty-chat-icon">💬</div>
                    <h3>Selecione um contato</h3>
                    <p>Escolha um contato para começar a conversar</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Auto-scroll para última mensagem
        function scrollToBottom() {
            const chatMessages = document.getElementById('chatMessages');
            if (chatMessages) {
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }
        }
        
        // Scroll ao carregar
        window.addEventListener('load', scrollToBottom);
        
        // Validar mensagem antes de enviar
        function validarMensagem() {
            const mensagem = document.getElementById('mensagemInput').value.trim();
            if (mensagem === '') {
                alert('Por favor, digite uma mensagem.');
                return false;
            }
            return true;
        }
        
        // Enviar com Enter (Shift+Enter para nova linha)
        function handleKeyPress(event) {
            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();
                event.target.form.submit();
            }
        }
        
        // Auto-expandir textarea
        const textarea = document.getElementById('mensagemInput');
        if (textarea) {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = Math.min(this.scrollHeight, 150) + 'px';
            });
        }
        
        // Recarregar mensagens a cada 5 segundos (opcional - melhor com AJAX)
        <?php if ($contatoSelecionado): ?>
        setInterval(function() {
            // Implementar AJAX para recarregar apenas novas mensagens
            // Por enquanto, mantemos sem reload automático para evitar perda de digitação
        }, 5000);
        <?php endif; ?>
    </script>
</body>
</html>