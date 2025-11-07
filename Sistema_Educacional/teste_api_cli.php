<?php
// Teste da API via CLI
$apiKey = 'AIzaSyDdywldxvT6gqE9DBCLSu8ptTJckRonXew';
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $apiKey;

$data = json_encode([
    'contents' => [
        ['parts' => [['text' => 'Responda apenas: Teste OK']]]
    ]
]);

echo "Testando API Gemini...\n";
echo "URL: " . substr($url, 0, 80) . "...\n\n";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $data,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT => 30,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "HTTP Code: $httpCode\n";

if ($error) {
    echo "ERRO cURL: $error\n";
    exit(1);
}

if ($httpCode !== 200) {
    echo "ERRO HTTP $httpCode\n";
    echo "Resposta: $response\n";
    exit(1);
}

$decoded = json_decode($response, true);

if (isset($decoded['candidates'][0]['content']['parts'][0]['text'])) {
    echo "SUCESSO!\n";
    echo "Resposta: " . $decoded['candidates'][0]['content']['parts'][0]['text'] . "\n";
    exit(0);
} elseif (isset($decoded['error'])) {
    echo "ERRO da API: " . $decoded['error']['message'] . "\n";
    exit(1);
} else {
    echo "Resposta inesperada:\n";
    echo $response . "\n";
    exit(1);
}
?>
