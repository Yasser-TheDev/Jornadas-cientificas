# Requirements Document

## Introduction

Este documento especifica os requisitos para um chatbot de apoio às aulas integrado ao sistema de gestão educacional. O chatbot será implementado como um assistente virtual que aparece na lista de contatos dos alunos, utilizando a API do Google Gemini para fornecer suporte educacional contextualizado sobre as cadeiras, aulas e conteúdos do aluno.

## Glossary

- **Sistema**: O sistema de gestão educacional baseado em PHP
- **Chatbot**: Assistente virtual de apoio às aulas implementado usando Google Gemini API
- **Aluno**: Usuário do tipo 'aluno' autenticado no Sistema
- **Painel de Contatos**: Interface localizada em chat.php que exibe a lista de docentes e contatos do Aluno
- **Contexto Educacional**: Informações sobre cadeiras matriculadas, aulas, progresso e conteúdos do Aluno
- **Gemini API**: Serviço de inteligência artificial do Google para processamento de linguagem natural
- **Mensagem do Chatbot**: Resposta gerada pelo Chatbot e armazenada no banco de dados
- **Sessão de Chat**: Conversa contínua entre o Aluno e o Chatbot identificada por um ID único

## Requirements

### Requirement 1

**User Story:** Como aluno, quero ver um assistente virtual na minha lista de contatos, para que eu possa acessá-lo facilmente quando precisar de ajuda com minhas aulas.

#### Acceptance Criteria

1. WHEN o Aluno acessa a página chat.php, THE Sistema SHALL exibir um item "Assistente Virtual de Apoio" no topo da lista de contatos
2. THE Sistema SHALL exibir o item do Chatbot com um ícone distintivo (🤖) e cor diferenciada para identificação visual
3. WHEN o Aluno clica no item do Chatbot, THE Sistema SHALL abrir a interface de chat com o Chatbot
4. THE Sistema SHALL manter o item do Chatbot sempre visível no Painel de Contatos independente do número de docentes

### Requirement 2

**User Story:** Como aluno, quero que o chatbot tenha acesso às informações das minhas cadeiras e progresso, para que ele possa me dar respostas personalizadas e relevantes.

#### Acceptance Criteria

1. WHEN o Chatbot processa uma pergunta do Aluno, THE Sistema SHALL recuperar as cadeiras matriculadas do Aluno do banco de dados
2. WHEN o Chatbot processa uma pergunta do Aluno, THE Sistema SHALL recuperar o progresso de aulas do Aluno do banco de dados
3. WHEN o Chatbot processa uma pergunta do Aluno, THE Sistema SHALL recuperar as avaliações e notas do Aluno do banco de dados
4. THE Sistema SHALL formatar o Contexto Educacional em texto estruturado antes de enviar para a Gemini API
5. THE Sistema SHALL incluir no máximo 5 cadeiras mais relevantes no Contexto Educacional para otimizar o tamanho da requisição

### Requirement 3

**User Story:** Como aluno, quero enviar perguntas ao chatbot sobre minhas aulas, para que eu possa obter ajuda e esclarecimentos sobre os conteúdos.

#### Acceptance Criteria

1. WHEN o Aluno digita uma mensagem na interface do Chatbot, THE Sistema SHALL validar que a mensagem contém entre 1 e 2000 caracteres
2. WHEN o Aluno envia uma mensagem válida, THE Sistema SHALL armazenar a mensagem no banco de dados com remetente_id do Aluno
3. WHEN o Aluno envia uma mensagem válida, THE Sistema SHALL enviar a mensagem junto com o Contexto Educacional para a Gemini API
4. WHEN a Gemini API retorna uma resposta, THE Sistema SHALL armazenar a resposta como Mensagem do Chatbot no banco de dados
5. IF a Gemini API retorna erro ou timeout após 30 segundos, THEN THE Sistema SHALL exibir mensagem de erro amigável ao Aluno

### Requirement 4

**User Story:** Como aluno, quero que o chatbot responda de forma educacional e contextualizada, para que as respostas sejam úteis para meu aprendizado.

#### Acceptance Criteria

1. WHEN o Sistema envia requisição para a Gemini API, THE Sistema SHALL incluir instruções de sistema definindo o papel educacional do Chatbot
2. THE Sistema SHALL configurar o Chatbot para responder em português brasileiro
3. THE Sistema SHALL configurar o Chatbot para focar em explicações educacionais relacionadas ao Contexto Educacional do Aluno
4. THE Sistema SHALL configurar o Chatbot para limitar respostas a no máximo 500 palavras
5. WHEN o Chatbot não possui informação suficiente no Contexto Educacional, THE Sistema SHALL instruir o Chatbot a sugerir que o Aluno consulte o docente

### Requirement 5

**User Story:** Como aluno, quero ver o histórico das minhas conversas com o chatbot, para que eu possa revisar as explicações anteriores.

#### Acceptance Criteria

1. WHEN o Aluno abre o chat com o Chatbot, THE Sistema SHALL exibir todas as mensagens anteriores da Sessão de Chat em ordem cronológica
2. THE Sistema SHALL exibir mensagens do Aluno alinhadas à direita com estilo visual distinto
3. THE Sistema SHALL exibir Mensagens do Chatbot alinhadas à esquerda com ícone de robô
4. THE Sistema SHALL exibir timestamp formatado para cada mensagem
5. THE Sistema SHALL manter o histórico de mensagens persistente no banco de dados por no mínimo 90 dias

### Requirement 6

**User Story:** Como desenvolvedor, quero que a integração com a API do Google Gemini seja segura e configurável, para que possamos gerenciar credenciais e limites de uso adequadamente.

#### Acceptance Criteria

1. THE Sistema SHALL armazenar a chave da Gemini API em variável de configuração no arquivo config.php
2. THE Sistema SHALL validar a presença da chave da Gemini API antes de processar mensagens do Chatbot
3. WHEN a chave da Gemini API não está configurada, THE Sistema SHALL exibir mensagem informativa ao Aluno
4. THE Sistema SHALL implementar timeout de 30 segundos para requisições à Gemini API
5. THE Sistema SHALL registrar erros de API em log do servidor sem expor detalhes técnicos ao Aluno

### Requirement 7

**User Story:** Como aluno, quero que o chatbot responda rapidamente, para que eu possa ter uma experiência fluida de conversação.

#### Acceptance Criteria

1. WHEN o Aluno envia uma mensagem, THE Sistema SHALL exibir indicador visual de "digitando" enquanto aguarda resposta da Gemini API
2. THE Sistema SHALL processar e exibir a resposta do Chatbot em no máximo 10 segundos para 90% das requisições
3. WHEN o processamento excede 10 segundos, THE Sistema SHALL manter o indicador visual ativo até 30 segundos
4. THE Sistema SHALL utilizar requisições AJAX para enviar e receber mensagens sem recarregar a página
5. WHEN a resposta do Chatbot é recebida, THE Sistema SHALL adicionar a mensagem ao chat com animação suave
