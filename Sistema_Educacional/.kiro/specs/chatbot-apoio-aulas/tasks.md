# Implementation Plan - Chatbot de Apoio às Aulas

- [x] 1. Configurar infraestrutura base do chatbot


  - Adicionar constantes de configuração da Gemini API em config.php (GEMINI_API_KEY, GEMINI_MODEL, GEMINI_TIMEOUT, etc.)
  - Criar usuário chatbot no banco de dados com tipo 'chatbot' e email 'chatbot@sistema.edu'
  - Verificar que o usuário chatbot foi criado corretamente e está ativo
  - _Requirements: 6.1, 6.2_





- [ ] 2. Implementar classe ChatbotService
- [ ] 2.1 Criar estrutura base da classe ChatbotService
  - Criar arquivo classes/ChatbotService.php com namespace e estrutura básica


  - Implementar construtor que recebe API key e inicializa propriedades (db, apiKey, apiEndpoint)
  - Adicionar constantes para configuração (timeout, max tokens, etc.)
  - _Requirements: 6.1, 6.4_

- [ ] 2.2 Implementar método getStudentContext()
  - Buscar cadeiras matriculadas do aluno com progresso, notas e status


  - Buscar últimas 3 aulas acessadas pelo aluno
  - Buscar avaliações pendentes (questionários e exames)
  - Limitar contexto a 5 cadeiras mais relevantes (em andamento primeiro)
  - Formatar dados em array estruturado conforme design
  - _Requirements: 2.1, 2.2, 2.3, 2.4, 2.5_



- [ ] 2.3 Implementar método buildPrompt()
  - Criar template de prompt com instruções de sistema em português
  - Inserir contexto educacional formatado no prompt
  - Inserir mensagem do usuário no prompt
  - Adicionar instruções sobre limite de palavras (500) e tom educacional
  - Validar tamanho total do prompt (< 4000 tokens estimados)
  - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5_



- [ ] 2.4 Implementar método callGeminiAPI()
  - Configurar requisição HTTP POST para endpoint da Gemini API
  - Adicionar header com API key (x-goog-api-key)
  - Configurar timeout de 30 segundos


  - Enviar prompt no formato JSON esperado pela API
  - Tratar resposta HTTP e extrair texto gerado
  - Implementar tratamento de erros (timeout, HTTP não-200, resposta malformada)
  - _Requirements: 3.5, 6.4, 7.2, 7.3_

- [ ] 2.5 Implementar método processResponse()
  - Validar que resposta não está vazia
  - Limitar resposta a 500 palavras se necessário
  - Sanitizar HTML perigoso mantendo formatação básica




  - Retornar resposta formatada
  - _Requirements: 4.4_

- [ ] 2.6 Implementar método principal processMessage()
  - Validar mensagem do usuário (1-2000 caracteres)
  - Chamar getStudentContext() para coletar dados do aluno


  - Chamar buildPrompt() para montar prompt completo
  - Chamar callGeminiAPI() para obter resposta
  - Chamar processResponse() para processar resposta
  - Armazenar mensagem do usuário no banco (mensagens_chat)
  - Armazenar resposta do chatbot no banco (mensagens_chat)


  - Retornar array com sucesso e ambas as mensagens
  - Implementar try-catch com categorias de erro conforme design
  - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 5.5_



- [ ] 3. Modificar interface de chat para suportar chatbot
- [ ] 3.1 Adicionar chatbot na lista de contatos em chat.php
  - Buscar usuário chatbot do banco de dados
  - Adicionar chatbot no início do array de contatos
  - Adicionar classe CSS especial 'chatbot' ao item do chatbot
  - Usar ícone 🤖 para o avatar do chatbot
  - Aplicar estilo visual diferenciado (gradiente roxo/azul)
  - _Requirements: 1.1, 1.2, 1.3, 1.4_






- [x] 3.2 Adicionar estilos CSS para chatbot em chat.php

  - Criar classe .contact-item.chatbot com gradiente e borda dourada
  - Estilizar avatar do chatbot com fundo transparente
  - Adicionar efeito hover com scale
  - Criar estilos para indicador "digitando..." com animação de pontos
  - _Requirements: 1.2_

- [ ] 3.3 Implementar indicador "digitando..." em JavaScript
  - Criar função showTypingIndicator() que adiciona elemento visual ao chat


  - Criar função hideTypingIndicator() que remove o elemento
  - Adicionar animação CSS para os três pontos pulsantes
  - _Requirements: 7.1, 7.5_




- [ ] 3.4 Modificar envio de mensagens para usar AJAX
  - Prevenir submit padrão do formulário quando destinatário é chatbot
  - Capturar mensagem e enviar via AJAX para api/chat_ajax.php
  - Mostrar indicador "digitando..." enquanto aguarda resposta

  - Adicionar mensagem do usuário ao chat imediatamente
  - Adicionar resposta do chatbot ao chat quando recebida
  - Esconder indicador "digitando..." após resposta
  - Fazer scroll automático para última mensagem
  - Tratar erros e exibir mensagens amigáveis

  - _Requirements: 7.1, 7.2, 7.3, 7.4, 7.5_

- [ ] 4. Modificar API de chat para processar mensagens do chatbot
- [x] 4.1 Detectar quando destinatário é chatbot em chat_ajax.php



  - No case 'send_message', buscar tipo do destinatário
  - Adicionar condicional para verificar se tipo === 'chatbot'
  - _Requirements: 3.2_

- [x] 4.2 Integrar ChatbotService no fluxo de mensagens

  - Importar classe ChatbotService quando destinatário é chatbot
  - Instanciar ChatbotService com GEMINI_API_KEY
  - Chamar processMessage() passando userId e mensagem
  - Retornar JSON com userMessage e botMessage em caso de sucesso
  - Retornar JSON com erro em caso de falha

  - Manter fluxo normal para mensagens entre humanos
  - _Requirements: 3.3, 3.4, 6.3_

- [x] 4.3 Implementar rate limiting para chatbot




  - Contar mensagens do usuário para chatbot no último minuto
  - Bloquear se exceder 10 mensagens/minuto
  - Retornar erro amigável quando rate limit é atingido
  - _Requirements: 7.2_

- [x] 5. Implementar tratamento de erros e logging

- [ ] 5.1 Adicionar validações de configuração
  - Verificar se GEMINI_API_KEY está definida antes de usar chatbot
  - Exibir mensagem amigável se API key não estiver configurada
  - Verificar se usuário chatbot existe no banco
  - _Requirements: 6.2, 6.3_


- [ ] 5.2 Implementar logging de uso e erros
  - Logar cada mensagem processada com userId e tempo de resposta
  - Logar erros de API sem expor detalhes técnicos ao usuário
  - Usar error_log() do PHP para registrar em arquivo de log
  - _Requirements: 6.5_


- [ ] 5.3 Adicionar mensagens de erro amigáveis
  - Mapear erros técnicos para mensagens compreensíveis ao usuário
  - Implementar mensagens conforme tabela no design (timeout, rate limit, etc.)
  - Nunca expor detalhes técnicos ou stack traces ao frontend
  - _Requirements: 3.5, 6.5_

- [ ] 6. Implementar segurança e validações
- [ ] 6.1 Adicionar validações de entrada
  - Validar tamanho da mensagem (1-2000 caracteres)
  - Sanitizar mensagem removendo tags HTML
  - Prevenir injection no prompt removendo caracteres especiais
  - _Requirements: 3.1_

- [ ] 6.2 Implementar controle de acesso
  - Verificar que apenas alunos podem usar chatbot
  - Verificar que conta do aluno está ativa
  - Retornar erro se usuário não tem permissão
  - _Requirements: 1.3_

- [ ] 6.3 Sanitizar resposta da API
  - Remover tags HTML perigosas mantendo formatação básica
  - Aplicar htmlspecialchars em outputs
  - Limitar tamanho da resposta
  - _Requirements: 4.4_

- [ ] 7. Testar funcionalidade completa
- [ ] 7.1 Testar fluxo básico de conversação
  - Login como aluno e verificar chatbot na lista de contatos
  - Enviar mensagem simples e verificar resposta contextualizada
  - Verificar que histórico é mantido no banco de dados
  - Verificar que mensagens aparecem corretamente na interface
  - _Requirements: 1.1, 1.3, 3.3, 3.4, 5.1, 5.2, 5.3, 5.4_

- [ ] 7.2 Testar cenários de erro
  - Testar com API key inválida e verificar mensagem de erro
  - Testar mensagem muito longa e verificar validação
  - Simular timeout e verificar tratamento
  - Testar rate limiting enviando muitas mensagens
  - _Requirements: 3.5, 6.2, 6.3, 7.2_

- [ ] 7.3 Testar contexto educacional
  - Fazer perguntas sobre cadeiras matriculadas e verificar respostas contextualizadas
  - Verificar que chatbot menciona progresso e aulas do aluno
  - Testar com aluno sem matrículas
  - Testar com aluno com múltiplas cadeiras
  - _Requirements: 2.1, 2.2, 2.3, 4.3_

- [ ] 7.4 Testar performance e responsividade
  - Verificar tempo de resposta (deve ser < 10s na maioria dos casos)
  - Testar indicador "digitando..." funciona corretamente
  - Verificar interface em dispositivos móveis
  - Testar scroll automático para última mensagem
  - _Requirements: 7.1, 7.2, 7.3, 7.4, 7.5_
