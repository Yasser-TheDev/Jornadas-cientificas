<?php
$apiKey = 'AIzaSyDdywldxvT6gqE9DBCLSu8ptTJckRonXew';
$url = "https://generativelanguage.googleapis.com/v1beta/models?key=" . $apiKey;

echo "Listando modelos disponíveis...\n\n";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: $httpCode\n\n";

if ($httpCode === 200) {
    $data = json_decode($response, true);
    
    if (isset($data['models'])) {
        echo "Modelos disponíveis:\n";
        foreach ($data['models'] as $model) {
            $name = $model['name'] ?? 'N/A';
            $displayName = $model['displayName'] ?? 'N/A';
            $methods = isset($model['supportedGenerationMethods']) ? implode(', ', $model['supportedGenerationMethods']) : 'N/A';
            
            echo "\n- Nome: $name\n";
            echo "  Display: $displayName\n";
            echo "  Métodos: $methods\n";
        }
    }
} else {
    echo "Erro: $response\n";
}
?>
