<?php
/**
 * ChatbotService - Serviço de integração com Google Gemini API
 * Processa mensagens de alunos e retorna respostas contextualizadas
 */

class ChatbotService {
    private $db;
    private $apiKey;
    private $apiEndpoint;
    private $model;
    private $timeout;
    
    /**
     * Construtor
     * @param string $apiKey Chave da API do Google Gemini
     */
    public function __construct($apiKey) {
        $this->db = Database::getInstance()->getConnection();
        $this->apiKey = $apiKey;
        $this->model = defined('GEMINI_MODEL') ? GEMINI_MODEL : 'gemini-pro';
        $this->timeout = defined('GEMINI_TIMEOUT') ? GEMINI_TIMEOUT : 30;
        $this->apiEndpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent";
    }
    
    /**
     * Processa mensagem do aluno e retorna resposta do chatbot
     * @param int $studentId ID do aluno
     * @param string $message Mensagem do aluno
     * @return array ['success' => bool, 'userMessage' => array, 'botMessage' => array, 'error' => string]
     */
    public function processMessage($studentId, $message) {
        try {
            // Validar mensagem
            $message = trim($message);
            
            if (empty($message)) {
                throw new Exception('Mensagem vazia');
            }
            
            if (strlen($message) > 2000) {
                throw new Exception('Mensagem muito longa. Por favor, limite a 2000 caracteres.');
            }
            
            // Sanitizar mensagem
            $message = strip_tags($message);
            
            // Prevenir injection no prompt
            $message = str_replace(['```', '###', 'SYSTEM:', 'INSTRUÇÕES:'], '', $message);
            
            // Buscar ID do chatbot
            $stmt = $this->db->prepare("SELECT id FROM usuarios WHERE email = ?");
            $stmt->execute([CHATBOT_USER_EMAIL]);
            $chatbot = $stmt->fetch();
            
            if (!$chatbot) {
                throw new Exception('Chatbot não encontrado no sistema');
            }
            
            $chatbotId = $chatbot['id'];
            
            // Armazenar mensagem do usuário
            $stmt = $this->db->prepare("
                INSERT INTO mensagens_chat (remetente_id, destinatario_id, mensagem, enviado_em) 
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$studentId, $chatbotId, $message]);
            $userMessageId = $this->db->lastInsertId();
            
            // Buscar mensagem completa do usuário
            $stmt = $this->db->prepare("
                SELECT m.*, u.nome as remetente_nome, u.foto_perfil
                FROM mensagens_chat m
                INNER JOIN usuarios u ON m.remetente_id = u.id
                WHERE m.id = ?
            ");
            $stmt->execute([$userMessageId]);
            $userMessage = $stmt->fetch();
            
            // Coletar contexto do aluno
            $context = $this->getStudentContext($studentId);
            
            // Montar prompt
            $prompt = $this->buildPrompt($message, $context);
            
            // Chamar API
            $apiResponse = $this->callGeminiAPI($prompt);
            
            if ($apiResponse === null) {
                throw new Exception('Não foi possível obter resposta da API. Tente novamente em alguns instantes.');
            }
            
            // Processar resposta
            $botResponse = $this->processResponse($apiResponse);
            
            // Armazenar resposta do chatbot
            $stmt = $this->db->prepare("
                INSERT INTO mensagens_chat (remetente_id, destinatario_id, mensagem, enviado_em) 
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$chatbotId, $studentId, $botResponse]);
            $botMessageId = $this->db->lastInsertId();
            
            // Buscar mensagem completa do chatbot
            $stmt = $this->db->prepare("
                SELECT m.*, u.nome as remetente_nome, u.foto_perfil
                FROM mensagens_chat m
                INNER JOIN usuarios u ON m.remetente_id = u.id
                WHERE m.id = ?
            ");
            $stmt->execute([$botMessageId]);
            $botMessage = $stmt->fetch();
            
            // Log de sucesso
            $responseTime = microtime(true) - $_SERVER['REQUEST_TIME_FLOAT'];
            error_log(sprintf(
                'Chatbot: User %d sent message, response time: %.2fs',
                $studentId,
                $responseTime
            ));
            
            return [
                'success' => true,
                'userMessage' => $userMessage,
                'botMessage' => $botMessage
            ];
            
        } catch (PDOException $e) {
            error_log('ChatbotService::processMessage DB Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Erro ao processar mensagem. Por favor, tente novamente.'
            ];
        } catch (Exception $e) {
            error_log('ChatbotService::processMessage Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Coleta contexto educacional do aluno
     * @param int $studentId ID do aluno
     * @return array Contexto estruturado com cadeiras, progresso, aulas e avaliações
     */
    public function getStudentContext($studentId) {
        $context = [
            'student' => [],
            'enrollments' => [],
            'recent_lessons' => [],
            'pending_assessments' => []
        ];
        
        try {
            // Buscar dados do aluno
            $stmt = $this->db->prepare("SELECT id, nome, email FROM usuarios WHERE id = ?");
            $stmt->execute([$studentId]);
            $context['student'] = $stmt->fetch();
            
            if (!$context['student']) {
                return $context;
            }
            
            // Buscar cadeiras matriculadas (máximo 5, priorizando em andamento)
            $stmt = $this->db->prepare("
                SELECT 
                    c.codigo as subject_code,
                    c.nome as subject_name,
                    c.semestre as semester,
                    m.progresso as progress,
                    m.nota_final as grade,
                    m.status,
                    u.nome as teacher_name,
                    (SELECT COUNT(*) FROM aulas WHERE cadeira_id = c.id) as total_lessons,
                    (SELECT COUNT(*) FROM progresso_aluno pa 
                     INNER JOIN aulas a ON pa.aula_id = a.id 
                     WHERE pa.aluno_id = ? AND a.cadeira_id = c.id AND pa.concluido = 1) as completed_lessons
                FROM matriculas m
                INNER JOIN cadeiras c ON m.cadeira_id = c.id
                INNER JOIN usuarios u ON m.docente_id = u.id
                WHERE m.aluno_id = ?
                ORDER BY 
                    CASE m.status 
                        WHEN 'em_andamento' THEN 1 
                        WHEN 'aprovado' THEN 2 
                        ELSE 3 
                    END,
                    c.semestre
                LIMIT ?
            ");
            $maxSubjects = defined('CHATBOT_MAX_CONTEXT_SUBJECTS') ? CHATBOT_MAX_CONTEXT_SUBJECTS : 5;
            $stmt->execute([$studentId, $studentId, $maxSubjects]);
            $context['enrollments'] = $stmt->fetchAll();
            
            // Buscar últimas aulas acessadas
            $stmt = $this->db->prepare("
                SELECT 
                    a.titulo as title,
                    c.nome as subject,
                    pa.concluido as completed,
                    pa.atualizado_em as date
                FROM progresso_aluno pa
                INNER JOIN aulas a ON pa.aula_id = a.id
                INNER JOIN cadeiras c ON a.cadeira_id = c.id
                WHERE pa.aluno_id = ?
                ORDER BY pa.atualizado_em DESC
                LIMIT ?
            ");
            $maxLessons = defined('CHATBOT_MAX_RECENT_LESSONS') ? CHATBOT_MAX_RECENT_LESSONS : 3;
            $stmt->execute([$studentId, $maxLessons]);
            $context['recent_lessons'] = $stmt->fetchAll();
            
            // Buscar avaliações pendentes (questionários)
            $stmt = $this->db->prepare("
                SELECT 
                    q.titulo as title,
                    c.nome as subject,
                    'questionario' as type,
                    (q.tentativas_permitidas - COALESCE(
                        (SELECT COUNT(*) FROM tentativas_questionario 
                         WHERE questionario_id = q.id AND aluno_id = ?), 0
                    )) as attempts_left
                FROM questionarios q
                INNER JOIN aulas a ON q.aula_id = a.id
                INNER JOIN cadeiras c ON a.cadeira_id = c.id
                INNER JOIN matriculas m ON c.id = m.cadeira_id
                WHERE m.aluno_id = ?
                AND m.status = 'em_andamento'
                AND NOT EXISTS (
                    SELECT 1 FROM tentativas_questionario tq
                    WHERE tq.questionario_id = q.id 
                    AND tq.aluno_id = ?
                    AND tq.nota >= q.nota_minima
                )
                ORDER BY a.ordem
                LIMIT 5
            ");
            $stmt->execute([$studentId, $studentId, $studentId]);
            $context['pending_assessments'] = $stmt->fetchAll();
            
        } catch (PDOException $e) {
            error_log('ChatbotService::getStudentContext Error: ' . $e->getMessage());
        }
        
        return $context;
    }
    
    /**
     * Monta prompt completo com instruções de sistema, contexto e mensagem
     * @param string $message Mensagem do usuário
     * @param array $context Contexto educacional
     * @return string Prompt formatado
     */
    public function buildPrompt($message, $context) {
        $maxWords = defined('CHATBOT_MAX_RESPONSE_WORDS') ? CHATBOT_MAX_RESPONSE_WORDS : 500;
        
        // Formatar informações das cadeiras
        $enrollmentsSummary = '';
        if (!empty($context['enrollments'])) {
            $enrollmentsSummary = "\n";
            foreach ($context['enrollments'] as $enroll) {
                $statusPt = $enroll['status'] === 'em_andamento' ? 'Em Andamento' : 
                           ($enroll['status'] === 'aprovado' ? 'Aprovado' : 'Reprovado');
                $enrollmentsSummary .= sprintf(
                    "- %s (%s) - %dº Semestre\n  Progresso: %d%% (%d/%d aulas concluídas)\n  Nota: %s | Status: %s | Docente: %s\n",
                    $enroll['subject_name'],
                    $enroll['subject_code'],
                    $enroll['semester'],
                    $enroll['progress'],
                    $enroll['completed_lessons'],
                    $enroll['total_lessons'],
                    $enroll['grade'] ? number_format($enroll['grade'], 1) : 'Sem nota',
                    $statusPt,
                    $enroll['teacher_name']
                );
            }
        } else {
            $enrollmentsSummary = "Nenhuma cadeira matriculada no momento.\n";
        }
        
        // Calcular progresso geral
        $overallProgress = 0;
        if (!empty($context['enrollments'])) {
            $totalProgress = array_sum(array_column($context['enrollments'], 'progress'));
            $overallProgress = round($totalProgress / count($context['enrollments']));
        }
        
        // Formatar últimas aulas
        $recentLessons = '';
        if (!empty($context['recent_lessons'])) {
            $recentLessons = "\n";
            foreach ($context['recent_lessons'] as $lesson) {
                $status = $lesson['completed'] ? '✓ Concluída' : '○ Em progresso';
                $recentLessons .= sprintf(
                    "- %s (%s) - %s - %s\n",
                    $lesson['title'],
                    $lesson['subject'],
                    $status,
                    date('d/m/Y', strtotime($lesson['date']))
                );
            }
        } else {
            $recentLessons = "Nenhuma aula acessada recentemente.\n";
        }
        
        // Formatar avaliações pendentes
        $pendingAssessments = '';
        if (!empty($context['pending_assessments'])) {
            $pendingAssessments = "\n";
            foreach ($context['pending_assessments'] as $assessment) {
                $pendingAssessments .= sprintf(
                    "- %s (%s) - %d tentativas restantes\n",
                    $assessment['title'],
                    $assessment['subject'],
                    $assessment['attempts_left']
                );
            }
        } else {
            $pendingAssessments = "Nenhuma avaliação pendente no momento.\n";
        }
        
        // Montar prompt completo com suporte multilíngue
        $prompt = <<<PROMPT
Você é um Assistente Virtual de Apoio educacional para o Sistema Educacional Híbrido de Moçambique.

CONTEXTO DO ALUNO:
Nome: {$context['student']['nome']}
Email: {$context['student']['email']}

Cadeiras Matriculadas:{$enrollmentsSummary}
Progresso Geral: {$overallProgress}%

Últimas Aulas Acessadas:{$recentLessons}
Avaliações Pendentes:{$pendingAssessments}

INSTRUÇÕES IMPORTANTES SOBRE IDIOMAS:
1. DETECTE automaticamente o idioma da pergunta do aluno
2. RESPONDA no MESMO IDIOMA que o aluno usou na pergunta
3. Suporte os seguintes idiomas de Moçambique:
   - Português (língua oficial)
   - Changana/Tsonga (Xichangana)
   - Sena (Cisena)
   - Makhuwa (Emakhuwa)
   - Ndau (Cindau)
   - Tswa (Xitswa)
   - Inglês (segunda língua oficial)
4. Se o aluno perguntar em português, responda em português
5. Se o aluno perguntar em changana, responda em changana
6. Se o aluno perguntar em qualquer língua local, responda nessa língua
7. Se não conseguir identificar o idioma, use português por padrão

INSTRUÇÕES DE CONTEÚDO:
1. Seja amigável, encorajador e motivador com o aluno
2. Foque em ajudar com dúvidas sobre as cadeiras matriculadas acima
3. Use as informações do contexto para dar respostas personalizadas
4. Se não tiver informação suficiente no contexto, sugira que o aluno consulte o docente responsável
5. Limite suas respostas a no máximo {$maxWords} palavras
6. Use formatação clara com parágrafos curtos e listas quando apropriado
7. Não invente informações que não estão no contexto fornecido
8. Se o aluno perguntar sobre tópicos não relacionados às suas cadeiras, redirecione gentilmente para assuntos educacionais
9. Seja específico ao mencionar cadeiras, aulas ou avaliações - use os nomes exatos do contexto
10. Respeite a cultura e contexto moçambicano nas suas respostas

EXEMPLOS DE RESPOSTAS MULTILÍNGUES:

Pergunta em Português: "Quais são minhas cadeiras?"
Resposta em Português: "Olá! Você está matriculado em [lista de cadeiras]..."

Pergunta em Changana: "Hi yini swikolo swa mina?"
Resposta em Changana: "Xewani! U nghenisiwile eka [lista de cadeiras]..."

Pergunta em Inglês: "What are my subjects?"
Resposta em Inglês: "Hello! You are enrolled in [list of subjects]..."

PERGUNTA DO ALUNO:
{$message}

RESPOSTA (no mesmo idioma da pergunta, máximo {$maxWords} palavras):
PROMPT;

        return $prompt;
    }
    
    /**
     * Faz requisição HTTP para a Gemini API
     * @param string $prompt Prompt completo
     * @return string|null Resposta da API ou null em caso de erro
     */
    public function callGeminiAPI($prompt) {
        try {
            // Preparar payload JSON
            $payload = [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'temperature' => 0.7,
                    'topK' => 40,
                    'topP' => 0.95,
                    'maxOutputTokens' => 1024,
                ]
            ];
            
            $jsonPayload = json_encode($payload);
            
            // Configurar requisição cURL
            $ch = curl_init();
            
            $url = $this->apiEndpoint . '?key=' . $this->apiKey;
            
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $jsonPayload,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                ],
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => false, // Desabilitar verificação SSL temporariamente
                CURLOPT_SSL_VERIFYHOST => false,
            ]);
            
            // Executar requisição
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            
            curl_close($ch);
            
            // Verificar erros de conexão
            if ($response === false) {
                $errorDetails = sprintf(
                    'cURL Error: %s | URL: %s | Timeout: %d',
                    $curlError,
                    substr($url, 0, 100),
                    $this->timeout
                );
                error_log('ChatbotService::callGeminiAPI ' . $errorDetails);
                throw new Exception('Erro de conexão com a API');
            }
            
            // Verificar código HTTP
            if ($httpCode !== 200) {
                error_log('ChatbotService::callGeminiAPI HTTP Error ' . $httpCode . ': ' . $response);
                
                // Tentar extrair mensagem de erro da resposta
                $errorData = json_decode($response, true);
                if (isset($errorData['error']['message'])) {
                    throw new Exception('API Error: ' . $errorData['error']['message']);
                }
                
                throw new Exception('API retornou código HTTP ' . $httpCode);
            }
            
            // Decodificar resposta JSON
            $data = json_decode($response, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                error_log('ChatbotService::callGeminiAPI JSON Error: ' . json_last_error_msg());
                throw new Exception('Resposta da API malformada');
            }
            
            // Extrair texto da resposta
            if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                return $data['candidates'][0]['content']['parts'][0]['text'];
            }
            
            // Verificar se houve bloqueio de conteúdo
            if (isset($data['candidates'][0]['finishReason']) && 
                $data['candidates'][0]['finishReason'] === 'SAFETY') {
                throw new Exception('Conteúdo bloqueado por filtros de segurança');
            }
            
            error_log('ChatbotService::callGeminiAPI Unexpected response structure: ' . $response);
            throw new Exception('Estrutura de resposta inesperada');
            
        } catch (Exception $e) {
            error_log('ChatbotService::callGeminiAPI Exception: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Processa e valida resposta da API
     * @param string $apiResponse Resposta bruta da API
     * @return string Resposta processada e sanitizada
     */
    public function processResponse($apiResponse) {
        if (empty($apiResponse)) {
            return 'Desculpe, não consegui gerar uma resposta. Por favor, tente reformular sua pergunta.';
        }
        
        // Remover espaços extras
        $response = trim($apiResponse);
        
        // Limitar número de palavras se necessário
        $maxWords = defined('CHATBOT_MAX_RESPONSE_WORDS') ? CHATBOT_MAX_RESPONSE_WORDS : 500;
        $words = explode(' ', $response);
        
        if (count($words) > $maxWords) {
            $response = implode(' ', array_slice($words, 0, $maxWords));
            // Tentar terminar em uma frase completa
            $lastPeriod = strrpos($response, '.');
            $lastQuestion = strrpos($response, '?');
            $lastExclamation = strrpos($response, '!');
            
            $lastSentenceEnd = max($lastPeriod, $lastQuestion, $lastExclamation);
            if ($lastSentenceEnd !== false && $lastSentenceEnd > strlen($response) * 0.8) {
                $response = substr($response, 0, $lastSentenceEnd + 1);
            } else {
                $response .= '...';
            }
        }
        
        // Sanitizar HTML perigoso mas manter formatação básica
        $allowedTags = '<p><br><strong><em><ul><ol><li><b><i>';
        $response = strip_tags($response, $allowedTags);
        
        // Escapar caracteres especiais HTML
        $response = htmlspecialchars($response, ENT_QUOTES, 'UTF-8', false);
        
        // Converter quebras de linha em <br> para exibição
        $response = nl2br($response);
        
        return $response;
    }
}
?>
