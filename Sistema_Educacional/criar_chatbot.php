<?php
/**
 * Script para criar usuário chatbot no banco de dados
 * Execute este arquivo uma vez para configurar o chatbot
 * Acesse: http://localhost/sistema-educacional/criar_chatbot.php
 */

require_once 'config.php';

$db = Database::getInstance()->getConnection();

try {
    // Verificar se chatbot já existe
    $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->execute([CHATBOT_USER_EMAIL]);
    $existente = $stmt->fetch();
    
    if ($existente) {
        echo "✅ Chatbot já existe no banco de dados!<br>";
        echo "ID: " . $existente['id'] . "<br>";
        echo "Email: " . CHATBOT_USER_EMAIL . "<br><br>";
        echo "Nenhuma ação necessária.<br>";
    } else {
        // Criar usuário chatbot
        $stmt = $db->prepare("
            INSERT INTO usuarios (nome, email, senha, tipo, ativo, criado_em) 
            VALUES (?, ?, '', 'chatbot', 1, NOW())
        ");
        $stmt->execute([
            'Assistente Virtual de Apoio',
            CHATBOT_USER_EMAIL
        ]);
        
        $chatbotId = $db->lastInsertId();
        
        echo "✅ Chatbot criado com sucesso!<br><br>";
        echo "<strong>Detalhes do Chatbot:</strong><br>";
        echo "ID: " . $chatbotId . "<br>";
        echo "Nome: Assistente Virtual de Apoio<br>";
        echo "Email: " . CHATBOT_USER_EMAIL . "<br>";
        echo "Tipo: chatbot<br>";
        echo "Status: Ativo<br><br>";
        echo "O chatbot agora está disponível para os alunos!<br>";
    }
    
    echo "<br><hr><br>";
    echo "<strong>Configuração da API:</strong><br>";
    
    if (defined('GEMINI_API_KEY') && !empty(GEMINI_API_KEY)) {
        echo "✅ API Key configurada: " . substr(GEMINI_API_KEY, 0, 20) . "...<br>";
        echo "✅ Modelo: " . GEMINI_MODEL . "<br>";
        echo "✅ Timeout: " . GEMINI_TIMEOUT . " segundos<br>";
    } else {
        echo "❌ API Key não configurada em config.php<br>";
        echo "Por favor, adicione a chave da Gemini API em config.php<br>";
    }
    
    echo "<br><hr><br>";
    echo "<strong>Próximos passos:</strong><br>";
    echo "1. Faça login como aluno<br>";
    echo "2. Acesse a página de Chat<br>";
    echo "3. Você verá o 'Assistente Virtual de Apoio' na lista de contatos<br>";
    echo "4. Clique nele e comece a conversar!<br><br>";
    
    echo "<a href='login.php' style='display:inline-block; padding:10px 20px; background:#1E90FF; color:white; text-decoration:none; border-radius:5px;'>Ir para Login</a>";
    
} catch (PDOException $e) {
    echo "❌ Erro ao criar chatbot: " . $e->getMessage() . "<br>";
    echo "Verifique se a tabela 'usuarios' existe e tem a coluna 'tipo'.<br>";
}
?>
