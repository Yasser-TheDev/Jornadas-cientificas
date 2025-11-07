# Design Document - Chatbot de Apoio às Aulas

## Overview

O chatbot de apoio às aulas será implementado como um contato especial no sistema de chat existente, utilizando a Google Gemini API para fornecer respostas contextualizadas sobre as cadeiras, aulas e progresso do aluno. A solução reutiliza a infraestrutura de chat existente (tabela `mensagens_chat`, interface em `chat.php`) e adiciona lógica de processamento de IA para mensagens enviadas a um usuário virtual representando o chatbot.

### Principais Decisões de Design

1. **Reutilização da Infraestrutura Existente**: O chatbot será implementado como um usuário especial do tipo 'chatbot' na tabela `usuarios`, permitindo reutilizar toda a interface e lógica de chat existente.

2. **Processamento Assíncrono**: Utilizaremos AJAX para enviar mensagens e receber respostas sem recarregar a página, proporcionando experiência fluida.

3. **Contexto Educacional Dinâmico**: O sistema coletará informações relevantes do aluno (cadeiras, progresso, avaliações) antes de cada requisição à API.

4. **Segurança da API Key**: A chave da Gemini API será armazenada em `config.php` e nunca exposta ao cliente.

## Architecture

### Componentes do Sistema

```
┌─────────────────────────────────────────────────────────────┐
│                    CAMADA DE APRESENTAÇÃO                    │
├─────────────────────────────────────────────────────────────┤
│  chat.php (Interface Existente)                             │
│  └── Adiciona item "Assistente Virtual" na lista           │
│  └── Detecta quando contato é chatbot                      │
│  └── Adiciona indicador "digitando..."                     │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                     CAMADA DE API AJAX                       │
├─────────────────────────────────────────────────────────────┤
│  api/chat_ajax.php (Modificado)                            │
│  └── Detecta mensagens para chatbot                        │
│  └── Chama ChatbotService                                  │
│  └── Retorna resposta em JSON                              │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                   CAMADA DE LÓGICA DE NEGÓCIO               │
├─────────────────────────────────────────────────────────────┤
│  classes/ChatbotService.php (Novo)                         │
│  ├── getStudentContext(): Coleta dados do aluno           │
│  ├── buildPrompt(): Monta prompt com contexto             │
│  ├── callGeminiAPI(): Faz requisição à API                │
│  └── processResponse(): Processa e valida resposta        │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                    CAMADA DE INTEGRAÇÃO                      │
├─────────────────────────────────────────────────────────────┤
│  Google Gemini API                                          │
│  └── Endpoint: generativelanguage.googleapis.com           │
│  └── Modelo: gemini-pro                                    │
│  └── Timeout: 30 segundos                                  │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                    CAMADA DE PERSISTÊNCIA                    │
├─────────────────────────────────────────────────────────────┤
│  Base de Dados MySQL                                        │
│  ├── usuarios (chatbot user)                               │
│  ├── mensagens_chat (histórico)                            │
│  ├── matriculas (contexto do aluno)                        │
│  ├── cadeiras (informações das disciplinas)                │
│  ├── aulas (conteúdos disponíveis)                         │
│  └── progresso_aluno (status de conclusão)                 │
└─────────────────────────────────────────────────────────────┘
```

### Fluxo de Dados

1. **Aluno envia mensagem** → Interface detecta que é para chatbot
2. **AJAX envia requisição** → `api/chat_ajax.php?action=send_message`
3. **API valida e armazena** → Mensagem salva em `mensagens_chat`
4. **ChatbotService coleta contexto** → Busca dados do aluno no BD
5. **ChatbotService monta prompt** → Combina mensagem + contexto
6. **Requisição à Gemini API** → POST com prompt completo
7. **Processa resposta** → Valida e formata resposta da IA
8. **Armazena resposta** → Salva como mensagem do chatbot
9. **Retorna JSON** → Frontend exibe resposta ao aluno

## Components and Interfaces

### 1. Usuário Chatbot (Database)

**Tabela**: `usuarios`

```sql
INSERT INTO usuarios (nome, email, senha, tipo, ativo, foto_perfil) 
VALUES (
    'Assistente Virtual de Apoio',
    'chatbot@sistema.edu',
    '', -- Sem senha, não faz login
    'chatbot',
    1,
    NULL
);
```

**Campos Especiais**:
- `tipo`: 'chatbot' (novo tipo de usuário)
- `email`: Identificador único do chatbot
- `senha`: Vazio (chatbot não faz login)

### 2. ChatbotService Class

**Arquivo**: `classes/ChatbotService.php`

```php
class ChatbotService {
    private $db;
    private $apiKey;
    private $apiEndpoint = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent';
    
    public function __construct($apiKey) {}
    
    // Coleta contexto educacional do aluno
    public function getStudentContext($studentId): array {}
    
    // Monta prompt com instruções de sistema + contexto + mensagem
    public function buildPrompt($message, $context): string {}
    
    // Faz requisição HTTP à Gemini API
    public function callGeminiAPI($prompt): ?string {}
    
    // Processa resposta do chatbot
    public function processResponse($apiResponse): string {}
    
    // Método principal: processa mensagem completa
    public function processMessage($studentId, $message): array {}
}
```

### 3. Modificações em chat_ajax.php


**Adição no switch case 'send_message'**:

```php
// Detectar se destinatário é chatbot
$stmt = $db->prepare("SELECT tipo FROM usuarios WHERE id = ?");
$stmt->execute([$destinatarioId]);
$destinatario = $stmt->fetch();

if ($destinatario['tipo'] === 'chatbot') {
    // Processar com IA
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
} else {
    // Fluxo normal de chat entre humanos
    // ... código existente ...
}
```

### 4. Modificações em chat.php

**Adição na lista de contatos**:

```php
// Buscar chatbot
$stmtBot = $db->prepare("
    SELECT id, nome, email, foto_perfil, 0 as nao_lidas
    FROM usuarios 
    WHERE tipo = 'chatbot' AND ativo = 1
    LIMIT 1
");
$stmtBot->execute();
$chatbot = $stmtBot->fetch();

// Adicionar chatbot no início da lista
if ($chatbot) {
    array_unshift($contatos, $chatbot);
}
```

**Estilo especial para chatbot**:

```css
.contact-item.chatbot {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-left: 4px solid #ffd700;
}

.contact-item.chatbot .contact-avatar {
    background: rgba(255,255,255,0.3);
    font-size: 24px;
}

.contact-item.chatbot:hover {
    transform: scale(1.02);
}
```

**Indicador "digitando..."**:

```javascript
function showTypingIndicator() {
    const indicator = document.createElement('div');
    indicator.id = 'typing-indicator';
    indicator.className = 'message received';
    indicator.innerHTML = `
        <div class="message-avatar">🤖</div>
        <div class="message-content">
            <div class="message-bubble typing">
                <span></span><span></span><span></span>
            </div>
        </div>
    `;
    document.getElementById('chatMessages').appendChild(indicator);
    scrollToBottom();
}

function hideTypingIndicator() {
    const indicator = document.getElementById('typing-indicator');
    if (indicator) indicator.remove();
}
```

## Data Models

### Contexto Educacional (Estrutura de Dados)

```php
[
    'student' => [
        'id' => 123,
        'name' => 'João Silva',
        'email' => 'joao@exemplo.com'
    ],
    'enrollments' => [
        [
            'subject_code' => 'MAT101',
            'subject_name' => 'Matemática I',
            'semester' => 1,
            'progress' => 75, // percentual
            'grade' => 15.5,
            'status' => 'em_andamento',
            'total_lessons' => 20,
            'completed_lessons' => 15,
            'teacher_name' => 'Prof. Maria'
        ],
        // ... mais cadeiras (máximo 5)
    ],
    'recent_lessons' => [
        [
            'title' => 'Derivadas',
            'subject' => 'Matemática I',
            'completed' => true,
            'date' => '2025-11-01'
        ],
        // ... últimas 3 aulas
    ],
    'pending_assessments' => [
        [
            'title' => 'Questionário 3',
            'subject' => 'Física I',
            'type' => 'questionario',
            'attempts_left' => 2
        ],
        // ... avaliações pendentes
    ]
]
```

### Prompt Template

```
Você é um Assistente Virtual de Apoio educacional para o Sistema Educacional Híbrido.

CONTEXTO DO ALUNO:
Nome: {student_name}
Cadeiras Matriculadas: {enrollments_summary}
Progresso Geral: {overall_progress}%
Últimas Aulas: {recent_lessons}
Avaliações Pendentes: {pending_assessments}

INSTRUÇÕES:
1. Responda SEMPRE em português brasileiro
2. Seja educacional, amigável e encorajador
3. Foque em ajudar com dúvidas sobre as cadeiras matriculadas
4. Se não tiver informação suficiente, sugira consultar o docente
5. Limite respostas a 500 palavras
6. Use formatação clara (listas, parágrafos curtos)
7. Não invente informações que não estão no contexto

PERGUNTA DO ALUNO:
{user_message}

RESPOSTA:
```

## Error Handling

### Categorias de Erros

1. **Erros de Configuração**
   - API Key não configurada
   - API Key inválida
   - Chatbot user não existe no BD

2. **Erros de Rede**
   - Timeout (> 30s)
   - Falha de conexão
   - Resposta HTTP não-200

3. **Erros de API**
   - Rate limit excedido
   - Quota esgotada
   - Resposta malformada

4. **Erros de Validação**
   - Mensagem vazia
   - Mensagem muito longa (> 2000 chars)
   - Contexto muito grande

### Estratégias de Tratamento

```php
try {
    // Validação prévia
    if (empty(GEMINI_API_KEY)) {
        throw new ConfigException('API Key não configurada');
    }
    
    if (strlen($message) > 2000) {
        throw new ValidationException('Mensagem muito longa');
    }
    
    // Chamada à API com timeout
    $response = $this->callGeminiAPI($prompt);
    
    if ($response === null) {
        throw new APIException('Falha ao comunicar com API');
    }
    
    return ['success' => true, 'response' => $response];
    
} catch (ConfigException $e) {
    return [
        'success' => false,
        'error' => 'Chatbot não está configurado. Contate o administrador.',
        'log' => $e->getMessage()
    ];
} catch (ValidationException $e) {
    return [
        'success' => false,
        'error' => $e->getMessage()
    ];
} catch (APIException $e) {
    return [
        'success' => false,
        'error' => 'Desculpe, estou com dificuldades técnicas. Tente novamente em alguns instantes.',
        'log' => $e->getMessage()
    ];
} catch (Exception $e) {
    error_log('Chatbot Error: ' . $e->getMessage());
    return [
        'success' => false,
        'error' => 'Ocorreu um erro inesperado. Por favor, tente novamente.'
    ];
}
```

### Mensagens de Erro Amigáveis

| Erro Técnico | Mensagem ao Usuário |
|--------------|---------------------|
| API Key missing | "O assistente virtual não está disponível no momento. Contate o suporte." |
| Timeout | "Estou demorando para responder. Por favor, tente novamente." |
| Rate limit | "Muitas perguntas ao mesmo tempo. Aguarde alguns segundos." |
| Invalid response | "Desculpe, não consegui processar sua pergunta. Reformule e tente novamente." |
| Network error | "Problema de conexão. Verifique sua internet e tente novamente." |

## Testing Strategy

### 1. Testes Unitários (Opcionais)

**ChatbotService::getStudentContext()**
- Testar com aluno sem matrículas
- Testar com aluno com múltiplas cadeiras
- Testar formatação do contexto

**ChatbotService::buildPrompt()**
- Verificar inclusão de todas as seções
- Testar limite de tamanho
- Validar escape de caracteres especiais

**ChatbotService::callGeminiAPI()**
- Mock de resposta bem-sucedida
- Mock de timeout
- Mock de erro HTTP

### 2. Testes de Integração

**Fluxo Completo**
```
1. Criar usuário chatbot no BD
2. Configurar API key válida
3. Fazer login como aluno
4. Enviar mensagem ao chatbot
5. Verificar resposta recebida
6. Verificar armazenamento no BD
```

**Cenários de Erro**
```
1. API key inválida → Mensagem de erro amigável
2. Timeout simulado → Mensagem de timeout
3. Mensagem muito longa → Validação client-side
```

### 3. Testes Manuais

**Checklist de Validação**
- [ ] Chatbot aparece na lista de contatos
- [ ] Ícone e cor diferenciados
- [ ] Indicador "digitando..." funciona
- [ ] Resposta é contextualizada
- [ ] Histórico é mantido
- [ ] Erros são tratados graciosamente
- [ ] Performance aceitável (< 10s)
- [ ] Funciona em mobile

### 4. Testes de Performance

**Métricas**
- Tempo de resposta: < 10s (90% dos casos)
- Timeout máximo: 30s
- Tamanho do contexto: < 4000 tokens
- Tamanho da resposta: < 2000 caracteres

**Testes de Carga**
- 10 alunos simultâneos
- 50 mensagens/minuto
- Verificar rate limits da API

## Security Considerations

### 1. Proteção da API Key

```php
// config.php
define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: 'sua-chave-aqui');

// Nunca expor no frontend
// Nunca logar em arquivos acessíveis
// Usar variáveis de ambiente em produção
```

### 2. Validação de Entrada

```php
// Sanitizar mensagem do usuário
$message = trim(strip_tags($message));

// Limitar tamanho
if (strlen($message) > 2000) {
    throw new Exception('Mensagem muito longa');
}

// Prevenir injection no prompt
$message = str_replace(['```', '###', 'SYSTEM:'], '', $message);
```

### 3. Controle de Acesso

```php
// Apenas alunos podem usar chatbot
if (!isAluno()) {
    throw new Exception('Acesso negado');
}

// Verificar se aluno está ativo
$stmt = $db->prepare("SELECT ativo FROM usuarios WHERE id = ?");
$stmt->execute([$userId]);
if (!$stmt->fetch()['ativo']) {
    throw new Exception('Conta inativa');
}
```

### 4. Rate Limiting

```php
// Limitar mensagens por minuto
$stmt = $db->prepare("
    SELECT COUNT(*) as total 
    FROM mensagens_chat 
    WHERE remetente_id = ? 
    AND destinatario_id = (SELECT id FROM usuarios WHERE tipo = 'chatbot')
    AND enviado_em > DATE_SUB(NOW(), INTERVAL 1 MINUTE)
");
$stmt->execute([$userId]);
$count = $stmt->fetch()['total'];

if ($count >= 10) {
    throw new Exception('Muitas mensagens. Aguarde um momento.');
}
```

### 5. Sanitização de Resposta

```php
// Remover conteúdo potencialmente perigoso da resposta da IA
$response = strip_tags($response, '<p><br><strong><em><ul><ol><li>');
$response = htmlspecialchars($response, ENT_QUOTES, 'UTF-8');
```

## Configuration

### Variáveis de Configuração (config.php)

```php
// API do Google Gemini
define('GEMINI_API_KEY', 'AIzaSyDdywldxvT6gqE9DBCLSu8ptTJckRonXew');
define('GEMINI_MODEL', 'gemini-pro');
define('GEMINI_TIMEOUT', 30); // segundos

// Configurações do Chatbot
define('CHATBOT_MAX_CONTEXT_SUBJECTS', 5); // Máximo de cadeiras no contexto
define('CHATBOT_MAX_RECENT_LESSONS', 3); // Últimas aulas a incluir
define('CHATBOT_MAX_RESPONSE_WORDS', 500); // Limite de palavras na resposta
define('CHATBOT_RATE_LIMIT', 10); // Mensagens por minuto
define('CHATBOT_USER_EMAIL', 'chatbot@sistema.edu'); // Email do usuário chatbot
```

## Deployment Notes

### Pré-requisitos

1. PHP 7.4+ com extensões:
   - curl (para requisições HTTP)
   - json (para parsing)
   - mbstring (para manipulação de strings)

2. Conta Google Cloud com Gemini API habilitada

3. API Key válida do Gemini

### Passos de Instalação

1. **Criar usuário chatbot no banco**
```sql
INSERT INTO usuarios (nome, email, senha, tipo, ativo) 
VALUES ('Assistente Virtual de Apoio', 'chatbot@sistema.edu', '', 'chatbot', 1);
```

2. **Adicionar configurações em config.php**
```php
define('GEMINI_API_KEY', 'sua-chave-aqui');
```

3. **Criar classe ChatbotService.php**
```bash
mkdir -p classes
# Copiar arquivo ChatbotService.php
```

4. **Modificar arquivos existentes**
- chat.php (adicionar chatbot na lista)
- api/chat_ajax.php (adicionar lógica de detecção)

5. **Testar funcionalidade**
- Login como aluno
- Verificar chatbot na lista
- Enviar mensagem de teste

### Monitoramento

**Logs a implementar**:
```php
// Log de uso
error_log(sprintf(
    'Chatbot: User %d sent message, response time: %.2fs',
    $userId,
    $responseTime
));

// Log de erros
error_log(sprintf(
    'Chatbot Error: %s for user %d',
    $errorMessage,
    $userId
));
```

**Métricas a acompanhar**:
- Número de mensagens/dia
- Tempo médio de resposta
- Taxa de erro
- Uso de quota da API

## Future Enhancements

1. **Memória de Conversação**: Manter contexto das últimas 5 mensagens
2. **Sugestões Proativas**: Chatbot sugere tópicos baseado no progresso
3. **Integração com Materiais**: Referenciar aulas e anexos específicos
4. **Análise de Sentimento**: Detectar frustração e ajustar tom
5. **Multilíngua**: Suporte para outros idiomas
6. **Voice Input**: Permitir perguntas por voz
7. **Analytics Dashboard**: Painel para admin ver uso do chatbot
