<?php
/**
 * Teste simples e direto da API Gemini
 */

// Sua chave API
$apiKey = 'AIzaSyDdywldxvT6gqE9DBCLSu8ptTJckRonXew';

// Endpoint correto da API
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key=" . $apiKey;

// Payload
$data = [
    'contents' => [
        [
            'parts' => [
                ['text' => 'Diga apenas: Olá, estou funcionando!']
            ]
        ]
    ]
];

$json = json_encode($data);

echo "<h1>Teste Direto da API Gemini</h1>";
echo "<p>Enviando requisição...</p>";

// Iniciar cURL
$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $json,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT => 30,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);

curl_close($ch);

echo "<h2>Resultado:</h2>";
echo "<p><strong>HTTP Code:</strong> $httpCode</p>";

if ($error) {
    echo "<p style='color:red'><strong>Erro cURL:</strong> $error</p>";
}

if ($response) {
    echo "<h3>Resposta:</h3>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
    
    $decoded = json_decode($response, true);
    
    if (isset($decoded['candidates'][0]['content']['parts'][0]['text'])) {
        echo "<h3 style='color:green'>✅ Sucesso!</h3>";
        echo "<p><strong>Texto:</strong> " . htmlspecialchars($decoded['candidates'][0]['content']['parts'][0]['text']) . "</p>";
    } elseif (isset($decoded['error'])) {
        echo "<h3 style='color:red'>❌ Erro da API:</h3>";
        echo "<p>" . htmlspecialchars($decoded['error']['message']) . "</p>";
    }
} else {
    echo "<p style='color:red'>Nenhuma resposta recebida</p>";
}

// Verificar se cURL está habilitado
echo "<hr>";
echo "<h3>Informações do Sistema:</h3>";
echo "<p>cURL habilitado: " . (function_exists('curl_init') ? 'Sim' : 'Não') . "</p>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>OpenSSL: " . (extension_loaded('openssl') ? 'Sim' : 'Não') . "</p>";
?>
