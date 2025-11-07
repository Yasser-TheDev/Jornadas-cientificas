# 🔧 Troubleshooting - Chatbot

## Erro: "Não foi possível obter resposta da API"

Este erro pode ter várias causas. Siga os passos abaixo:

### Passo 1: Verificar Configuração Básica

Execute no navegador:
```
http://localhost/sistema-educacional/teste_simples_api.php
```

Este teste vai mostrar:
- Se a API Key está funcionando
- Se há problemas de conexão
- Se o cURL está habilitado
- Mensagens de erro específicas da API

### Passo 2: Verificar Extensões PHP

Abra o arquivo `php.ini` (em XAMPP: `C:\xampp\php\php.ini`) e verifique se estas linhas estão **descomentadas** (sem `;` no início):

```ini
extension=curl
extension=openssl
extension=mbstring
```

Depois, **reinicie o Apache** no XAMPP Control Panel.

### Passo 3: Verificar API Key

1. Acesse: https://aistudio.google.com/app/apikey
2. Verifique se sua API Key está ativa
3. Teste a key diretamente no AI Studio
4. Confirme que não há limites de quota excedidos

### Passo 4: Verificar Firewall/Antivírus

Alguns firewalls ou antivírus bloqueiam conexões HTTPS do PHP:

1. Temporariamente desabilite o antivírus
2. Teste novamente
3. Se funcionar, adicione exceção para o PHP

### Passo 5: Verificar Certificados SSL

Se o erro for relacionado a SSL, edite `classes/ChatbotService.php`:

Já adicionei estas linhas (desabilitam verificação SSL temporariamente):
```php
CURLOPT_SSL_VERIFYPEER => false,
CURLOPT_SSL_VERIFYHOST => false,
```

**Nota**: Em produção, você deve usar certificados válidos.

### Passo 6: Verificar Logs

Verifique o arquivo de log do Apache:
```
C:\xampp\apache\logs\error.log
```

Procure por linhas com:
- `ChatbotService::`
- `cURL Error`
- `API Error`

### Passo 7: Testar com cURL Direto

Abra o terminal/CMD e teste:

```bash
curl -X POST "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key=SUA_API_KEY" \
-H "Content-Type: application/json" \
-d "{\"contents\":[{\"parts\":[{\"text\":\"Olá\"}]}]}"
```

Se funcionar no terminal mas não no PHP, o problema é com as configurações do PHP.

### Passo 8: Verificar Timeout

Se a API está demorando muito, aumente o timeout em `config.php`:

```php
define('GEMINI_TIMEOUT', 60); // Aumentar para 60 segundos
```

### Passo 9: Verificar Proxy

Se você está atrás de um proxy corporativo, adicione em `ChatbotService.php`:

```php
CURLOPT_PROXY => 'seu_proxy:porta',
CURLOPT_PROXYUSERPWD => 'usuario:senha',
```

### Passo 10: Teste Alternativo - Usar file_get_contents

Se cURL não funcionar, você pode tentar com `file_get_contents`:

Crie arquivo `teste_file_get_contents.php`:

```php
<?php
$apiKey = 'AIzaSyDdywldxvT6gqE9DBCLSu8ptTJckRonXew';
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key=" . $apiKey;

$data = json_encode([
    'contents' => [
        ['parts' => [['text' => 'Olá']]]
    ]
]);

$options = [
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/json',
        'content' => $data,
        'timeout' => 30,
    ],
    'ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false,
    ]
];

$context = stream_context_create($options);
$response = file_get_contents($url, false, $context);

echo $response;
?>
```

## Erros Comuns e Soluções

### Erro: "API key not valid"

**Causa**: API Key inválida ou expirada

**Solução**:
1. Gere nova API Key em https://aistudio.google.com/app/apikey
2. Atualize em `config.php`
3. Reinicie o Apache

### Erro: "Resource has been exhausted"

**Causa**: Quota da API excedida

**Solução**:
1. Aguarde reset da quota (geralmente diário)
2. Ou upgrade para plano pago
3. Ou crie novo projeto no Google Cloud

### Erro: "SSL certificate problem"

**Causa**: Certificados SSL desatualizados

**Solução**:
1. Baixe certificados atualizados: https://curl.se/ca/cacert.pem
2. Salve em `C:\xampp\php\extras\ssl\cacert.pem`
3. Edite `php.ini`:
   ```ini
   curl.cainfo = "C:\xampp\php\extras\ssl\cacert.pem"
   openssl.cafile = "C:\xampp\php\extras\ssl\cacert.pem"
   ```
4. Reinicie Apache

### Erro: "Failed to connect to generativelanguage.googleapis.com"

**Causa**: Problema de rede ou firewall

**Solução**:
1. Verifique conexão com internet
2. Teste ping: `ping generativelanguage.googleapis.com`
3. Desabilite temporariamente firewall/antivírus
4. Verifique se não está atrás de proxy

### Erro: "Timeout was reached"

**Causa**: API demorando muito para responder

**Solução**:
1. Aumente timeout em `config.php`
2. Verifique velocidade da internet
3. Tente em horário diferente (menos tráfego)

## Verificação Rápida

Execute este checklist:

- [ ] cURL está habilitado no PHP
- [ ] OpenSSL está habilitado no PHP
- [ ] API Key está correta em config.php
- [ ] Usuário chatbot existe no banco de dados
- [ ] Apache foi reiniciado após mudanças
- [ ] Firewall não está bloqueando
- [ ] Internet está funcionando
- [ ] Certificados SSL estão atualizados

## Ainda não funciona?

Se após todos os passos ainda não funcionar:

1. Execute `teste_simples_api.php` e copie a saída completa
2. Verifique `error.log` do Apache
3. Abra console do navegador (F12) e veja erros JavaScript
4. Teste com outro navegador
5. Teste em outro computador/rede

## Contato para Suporte

Se precisar de ajuda adicional, forneça:
- Saída do `teste_simples_api.php`
- Conteúdo do `error.log` (últimas 50 linhas)
- Versão do PHP (`php -v`)
- Sistema operacional
- Mensagem de erro completa
