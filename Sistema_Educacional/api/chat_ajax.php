<?php
require_once '../config.php';

// Retornar JSON
header('Content-Type: application/json');

// Verificar autenticação
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Não autenticado']);
    exit();
}

$db = Database::getInstance()->getConnection();
$userId = getUserId();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get_messages':
            // Buscar mensagens entre dois usuários
            $contatoId = intval($_GET['contato_id'] ?? 0);
            $lastMessageId = intval($_GET['last_message_id'] ?? 0);
            
            if ($contatoId <= 0) {
                throw new Exception('Contato inválido');
            }
            
            // Marcar como lidas
            $stmt = $db->prepare("
                UPDATE mensagens_chat SET lida = 1 
                WHERE remetente_id = ? AND destinatario_id = ? AND lida = 0
            ");
            $stmt->execute([$contatoId, $userId]);
            
            // Buscar mensagens novas
            $query = "
                SELECT m.*, u.nome as remetente_nome, u.foto_perfil
                FROM mensagens_chat m
                INNER JOIN usuarios u ON m.remetente_id = u.id
                WHERE ((m.remetente_id = ? AND m.destinatario_id = ?)
                   OR (m.remetente_id = ? AND m.destinatario_id = ?))
            ";
            
            $params = [$userId, $contatoId, $contatoId, $userId];
            
            if ($lastMessageId > 0) {
                $query .= " AND m.id > ?";
                $params[] = $lastMessageId;
            }
            
            $query .= " ORDER BY m.enviado_em ASC";
            
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $mensagens = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'messages' => $mensagens
            ]);
            break;
            
        case 'send_message':
            // Enviar nova mensagem
            $destinatarioId = intval($_POST['destinatario_id'] ?? 0);
            $mensagem = trim($_POST['mensagem'] ?? '');
            
            if ($destinatarioId <= 0) {
                throw new Exception('Destinatário inválido');
            }
            
            if (empty($mensagem)) {
                throw new Exception('Mensagem vazia');
            }
            
            if (strlen($mensagem) > 2000) {
                throw new Exception('Mensagem muito longa');
            }
            
            // Verificar tipo do destinatário
            $stmt = $db->prepare("SELECT tipo FROM usuarios WHERE id = ?");
            $stmt->execute([$destinatarioId]);
            $destinatario = $stmt->fetch();
            
            if (!$destinatario) {
                throw new Exception('Destinatário não encontrado');
            }
            
            // Se destinatário é chatbot, processar com IA
            if ($destinatario['tipo'] === 'chatbot') {
                // Verificar se usuário é aluno
                if (!isAluno()) {
                    throw new Exception('Apenas alunos podem usar o chatbot');
                }
                
                // Verificar API key configurada
                if (!defined('GEMINI_API_KEY') || empty(GEMINI_API_KEY)) {
                    throw new Exception('Chatbot não está configurado. Contate o administrador.');
                }
                
                // Implementar rate limiting
                $rateLimit = defined('CHATBOT_RATE_LIMIT') ? CHATBOT_RATE_LIMIT : 10;
                $stmt = $db->prepare("
                    SELECT COUNT(*) as total 
                    FROM mensagens_chat 
                    WHERE remetente_id = ? 
                    AND destinatario_id = ?
                    AND enviado_em > DATE_SUB(NOW(), INTERVAL 1 MINUTE)
                ");
                $stmt->execute([$userId, $destinatarioId]);
                $count = $stmt->fetch()['total'];
                
                if ($count >= $rateLimit) {
                    throw new Exception('Muitas mensagens enviadas. Por favor, aguarde um momento antes de tentar novamente.');
                }
                
                // Processar com ChatbotService
                require_once '../classes/ChatbotService.php';
                $chatbot = new ChatbotService(GEMINI_API_KEY);
                $result = $chatbot->processMessage($userId, $mensagem);
                
                if ($result['success']) {
                    echo json_encode([
                        'success' => true,
                        'userMessage' => $result['userMessage'],
                        'botMessage' => $result['botMessage']
                    ]);
                } else {
                    throw new Exception($result['error']);
                }
                break;
            }
            
            // Fluxo normal para mensagens entre humanos
            // Verificar se o usuário pode enviar mensagem para esse destinatário
            $stmt = $db->prepare("
                SELECT COUNT(*) as pode_enviar
                FROM matriculas m
                WHERE (m.aluno_id = ? AND m.docente_id = ?)
                   OR (m.aluno_id = ? AND m.docente_id = ?)
            ");
            $stmt->execute([$userId, $destinatarioId, $destinatarioId, $userId]);
            $result = $stmt->fetch();
            
            if ($result['pode_enviar'] == 0) {
                throw new Exception('Você não pode enviar mensagem para este usuário');
            }
            
            // Inserir mensagem
            $stmt = $db->prepare("
                INSERT INTO mensagens_chat (remetente_id, destinatario_id, mensagem) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$userId, $destinatarioId, $mensagem]);
            
            $messageId = $db->lastInsertId();
            
            // Buscar mensagem completa
            $stmt = $db->prepare("
                SELECT m.*, u.nome as remetente_nome, u.foto_perfil
                FROM mensagens_chat m
                INNER JOIN usuarios u ON m.remetente_id = u.id
                WHERE m.id = ?
            ");
            $stmt->execute([$messageId]);
            $novaMensagem = $stmt->fetch();
            
            echo json_encode([
                'success' => true,
                'message' => $novaMensagem
            ]);
            break;
            
        case 'get_unread_count':
            // Contar mensagens não lidas
            $stmt = $db->prepare("
                SELECT COUNT(*) as total
                FROM mensagens_chat
                WHERE destinatario_id = ? AND lida = 0
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            
            echo json_encode([
                'success' => true,
                'count' => $result['total']
            ]);
            break;
            
        case 'mark_as_read':
            // Marcar mensagens como lidas
            $remetenteId = intval($_POST['remetente_id'] ?? 0);
            
            if ($remetenteId <= 0) {
                throw new Exception('Remetente inválido');
            }
            
            $stmt = $db->prepare("
                UPDATE mensagens_chat SET lida = 1
                WHERE remetente_id = ? AND destinatario_id = ?
            ");
            $stmt->execute([$remetenteId, $userId]);
            
            echo json_encode([
                'success' => true,
                'updated' => $stmt->rowCount()
            ]);
            break;
            
        default:
            throw new Exception('Ação inválida');
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>