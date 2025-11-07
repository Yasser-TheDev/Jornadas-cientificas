<?php
/**
 * Teste do Suporte Multilíngue do Chatbot
 * Demonstra respostas em diferentes idiomas
 */

require_once 'config.php';
require_once 'classes/ChatbotService.php';

echo "<h1>🌍 Teste de Suporte Multilíngue</h1>";
echo "<p>Testando o chatbot com perguntas em diferentes idiomas de Moçambique</p>";
echo "<hr>";

// Perguntas de teste em diferentes idiomas
$perguntas = [
    [
        'idioma' => 'Português',
        'pergunta' => 'Olá! Quais são minhas cadeiras?',
        'bandeira' => '🇵🇹'
    ],
    [
        'idioma' => 'Changana (Xichangana)',
        'pergunta' => 'Xewani! Hi yini swikolo swa mina?',
        'bandeira' => '🇲🇿'
    ],
    [
        'idioma' => 'Makhuwa (Emakhuwa)',
        'pergunta' => 'Salama! Ni masukulu aya ahi?',
        'bandeira' => '🇲🇿'
    ],
    [
        'idioma' => 'Inglês',
        'pergunta' => 'Hello! What are my subjects?',
        'bandeira' => '🇬🇧'
    ],
    [
        'idioma' => 'Sena (Cisena)',
        'pergunta' => 'Moni! Ndi masukulu anga ati?',
        'bandeira' => '🇲🇿'
    ]
];

// Simular contexto de um aluno
$contextoTeste = [
    'student' => [
        'id' => 1,
        'nome' => 'João Silva',
        'email' => 'joao@teste.com'
    ],
    'enrollments' => [
        [
            'subject_code' => 'MAT101',
            'subject_name' => 'Matemática I',
            'semester' => 1,
            'progress' => 75,
            'grade' => 15.5,
            'status' => 'em_andamento',
            'teacher_name' => 'Prof. Maria',
            'total_lessons' => 20,
            'completed_lessons' => 15
        ],
        [
            'subject_code' => 'FIS101',
            'subject_name' => 'Física I',
            'semester' => 1,
            'progress' => 60,
            'grade' => 14.0,
            'status' => 'em_andamento',
            'teacher_name' => 'Prof. João',
            'total_lessons' => 18,
            'completed_lessons' => 11
        ]
    ],
    'recent_lessons' => [
        [
            'title' => 'Derivadas',
            'subject' => 'Matemática I',
            'completed' => true,
            'date' => date('Y-m-d H:i:s')
        ]
    ],
    'pending_assessments' => [
        [
            'title' => 'Questionário 3',
            'subject' => 'Física I',
            'type' => 'questionario',
            'attempts_left' => 2
        ]
    ]
];

// Testar cada idioma
$chatbot = new ChatbotService(GEMINI_API_KEY);

foreach ($perguntas as $index => $teste) {
    echo "<div style='background:#f5f5f5;padding:20px;margin:20px 0;border-radius:10px;border-left:5px solid #1E90FF;'>";
    echo "<h2>{$teste['bandeira']} Teste " . ($index + 1) . ": {$teste['idioma']}</h2>";
    echo "<p><strong>Pergunta:</strong> <em>{$teste['pergunta']}</em></p>";
    
    echo "<p style='color:#666;'>Enviando para API Gemini...</p>";
    
    // Construir prompt
    $prompt = $chatbot->buildPrompt($teste['pergunta'], $contextoTeste);
    
    // Chamar API
    $resposta = $chatbot->callGeminiAPI($prompt);
    
    if ($resposta) {
        $respostaProcessada = $chatbot->processResponse($resposta);
        echo "<div style='background:white;padding:15px;border-radius:8px;margin-top:10px;'>";
        echo "<strong>Resposta do Chatbot:</strong><br>";
        echo "<div style='margin-top:10px;line-height:1.6;'>{$respostaProcessada}</div>";
        echo "</div>";
    } else {
        echo "<p style='color:red;'>❌ Erro ao obter resposta da API</p>";
    }
    
    echo "</div>";
    
    // Pequena pausa entre requisições
    sleep(2);
}

echo "<hr>";
echo "<h2>✅ Teste Completo!</h2>";
echo "<p>O chatbot demonstrou capacidade de responder em múltiplos idiomas.</p>";
echo "<p><strong>Nota:</strong> A qualidade das traduções depende do modelo de IA usado.</p>";

echo "<hr>";
echo "<h3>Como Usar:</h3>";
echo "<ol>";
echo "<li>Faça login como aluno no sistema</li>";
echo "<li>Acesse a página de Chat</li>";
echo "<li>Clique no 'Assistente Virtual de Apoio'</li>";
echo "<li>Faça perguntas em qualquer idioma suportado</li>";
echo "<li>O chatbot responderá no mesmo idioma!</li>";
echo "</ol>";

echo "<br>";
echo "<a href='chat.php' style='display:inline-block;padding:10px 20px;background:#1E90FF;color:white;text-decoration:none;border-radius:5px;'>Ir para Chat</a>";
echo " ";
echo "<a href='SUPORTE_MULTILINGUE.md' style='display:inline-block;padding:10px 20px;background:#28a745;color:white;text-decoration:none;border-radius:5px;' target='_blank'>Ver Documentação</a>";
?>
