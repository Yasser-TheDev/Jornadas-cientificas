<?php
/**
 * Script de teste da API Gemini
 * Acesse: http://localhost/sistema-educacional/testar_api_gemini.php
 */

require_once 'config.php';

echo "<h1>Teste da API Google Gemini</h1>";
echo "<hr>";

// Verificar configuração
echo "<h2>1. Verificar Configuração</h2>";

if (!defined('GEMINI_API_KEY')) {
    echo "❌ GEMINI_API_KEY não está definida em config.php<br>";
    exit;
}

echo "✅ GEMINI_API_KEY definida: " . substr(GEMINI_API_KEY, 0, 20) . "...<br>";
echo "✅ GEMINI_MODEL: " . GEMINI_MODEL . "<br>";
echo "✅ GEMINI_TIMEOUT: " . GEMINI_TIMEOUT . " segundos<br>";

// Verificar extensão cURL
echo "<h2>2. Verificar Extensão cURL</h2>";

if (!function_exists('curl_init')) {
    echo "❌ Extensão cURL não está instalada no PHP<br>";
    echo "Solução: Habilite extension=curl no php.ini<br>";
    exit;
}

echo "✅ Extensão cURL está disponível<br>";

// Testar conexão com a API
echo "<h2>3. Testar Conexão com API</h2>";

$apiKey = GEMINI_API_KEY;
$model = GEMINI_MODEL;
$endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

$payload = [
    'contents' => [
        [
            'parts' => [
                ['text' => 'Olá, responda apenas "Teste bem-sucedido!"']
            ]
        ]
    ],
    'generationConfig' => [
        'temperature' => 0.7,
        'maxOutputTokens' => 100,
    ]
];

$jsonPayload = json_encode($payload);

echo "Endpoint: {$endpoint}<br>";
echo "Enviando requisição...<br><br>";

$ch = curl_init();

$url = $endpoint . '?key=' . $apiKey;

curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $jsonPayload,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
    ],
    CURLOPT_TIMEOUT => 30,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => true,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
$curlInfo = curl_getinfo($ch);

curl_close($ch);

echo "<h3>Resultado:</h3>";
echo "<strong>HTTP Code:</strong> {$httpCode}<br>";

if ($response === false) {
    echo "❌ <strong>Erro cURL:</strong> {$curlError}<br>";
    echo "<pre>";
    print_r($curlInfo);
    echo "</pre>";
    exit;
}

if ($httpCode !== 200) {
    echo "❌ <strong>Erro HTTP {$httpCode}</strong><br>";
    echo "<strong>Resposta:</strong><br>";
    echo "<pre>";
    echo htmlspecialchars($response);
    echo "</pre>";
    
    // Tentar decodificar erro
    $errorData = json_decode($response, true);
    if (isset($errorData['error'])) {
        echo "<br><strong>Detalhes do Erro:</strong><br>";
        echo "Código: " . ($errorData['error']['code'] ?? 'N/A') . "<br>";
        echo "Mensagem: " . ($errorData['error']['message'] ?? 'N/A') . "<br>";
        echo "Status: " . ($errorData['error']['status'] ?? 'N/A') . "<br>";
    }
    exit;
}

echo "✅ <strong>Conexão bem-sucedida!</strong><br><br>";

// Decodificar resposta
$data = json_decode($response, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo "❌ Erro ao decodificar JSON: " . json_last_error_msg() . "<br>";
    echo "<pre>";
    echo htmlspecialchars($response);
    echo "</pre>";
    exit;
}

echo "<strong>Resposta da API:</strong><br>";
echo "<pre>";
print_r($data);
echo "</pre>";

// Extrair texto
if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
    $text = $data['candidates'][0]['content']['parts'][0]['text'];
    echo "<br><strong>Texto Gerado:</strong><br>";
    echo "<div style='background:#e8f5e9;padding:15px;border-radius:5px;'>";
    echo nl2br(htmlspecialchars($text));
    echo "</div>";
    
    echo "<br><h2>✅ TESTE COMPLETO - API FUNCIONANDO!</h2>";
} else {
    echo "❌ Estrutura de resposta inesperada<br>";
}

echo "<hr>";
echo "<h2>4. Verificar ChatbotService</h2>";

try {
    require_once 'classes/ChatbotService.php';
    echo "✅ Classe ChatbotService carregada com sucesso<br>";
    
    $chatbot = new ChatbotService(GEMINI_API_KEY);
    echo "✅ ChatbotService instanciado com sucesso<br>";
    
} catch (Exception $e) {
    echo "❌ Erro ao carregar ChatbotService: " . $e->getMessage() . "<br>";
}

echo "<hr>";
echo "<h2>5. Verificar Usuário Chatbot</h2>";

try {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT * FROM usuarios WHERE tipo = 'chatbot'");
    $stmt->execute();
    $chatbot = $stmt->fetch();
    
    if ($chatbot) {
        echo "✅ Usuário chatbot encontrado<br>";
        echo "ID: " . $chatbot['id'] . "<br>";
        echo "Nome: " . $chatbot['nome'] . "<br>";
        echo "Email: " . $chatbot['email'] . "<br>";
        echo "Ativo: " . ($chatbot['ativo'] ? 'Sim' : 'Não') . "<br>";
    } else {
        echo "❌ Usuário chatbot não encontrado no banco de dados<br>";
        echo "Execute o SQL em migration_chatbot.sql<br>";
    }
} catch (Exception $e) {
    echo "❌ Erro ao verificar banco: " . $e->getMessage() . "<br>";
}

echo "<hr>";
echo "<a href='chat.php' style='display:inline-block;padding:10px 20px;background:#1E90FF;color:white;text-decoration:none;border-radius:5px;'>Ir para Chat</a>";
?>
