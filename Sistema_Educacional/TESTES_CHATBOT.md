# 🧪 Guia de Testes do Chatbot

## Pré-requisitos para Testes

Antes de começar os testes, certifique-se de que:

1. ✅ O SQL de migração foi executado no phpMyAdmin
2. ✅ O usuário chatbot foi criado no banco de dados
3. ✅ A API Key do Gemini está configurada em config.php
4. ✅ Existe pelo menos um aluno cadastrado no sistema
5. ✅ O aluno está matriculado em pelo menos uma cadeira

## Checklist de Testes

### 7.1 - Teste de Fluxo Básico de Conversação

**Objetivo**: Verificar que o chatbot aparece na lista e responde mensagens

**Passos**:
1. [ ] Faça login como aluno
2. [ ] Acesse a página de Chat (menu ou dashboard)
3. [ ] Verifique que "Assistente Virtual de Apoio" aparece no topo da lista de contatos
4. [ ] Verifique que o chatbot tem ícone 🤖 e cor diferenciada (gradiente roxo/azul)
5. [ ] Clique no chatbot para abrir a conversa
6. [ ] Digite uma mensagem simples: "Olá, pode me ajudar?"
7. [ ] Clique em "Enviar"
8. [ ] Verifique que aparece o indicador "digitando..." (três pontos animados)
9. [ ] Aguarde a resposta (deve aparecer em até 10 segundos)
10. [ ] Verifique que a resposta do chatbot aparece com ícone 🤖
11. [ ] Verifique que ambas as mensagens foram salvas no banco de dados
12. [ ] Recarregue a página e verifique que o histórico foi mantido

**Resultado Esperado**: 
- Chatbot aparece na lista com estilo especial
- Mensagens são enviadas e recebidas via AJAX
- Histórico é persistido no banco de dados

---

### 7.2 - Teste de Cenários de Erro

**Objetivo**: Verificar tratamento de erros

#### Teste 7.2.1 - API Key Inválida

**Passos**:
1. [ ] Abra config.php
2. [ ] Modifique GEMINI_API_KEY para um valor inválido
3. [ ] Faça login como aluno e acesse o chat
4. [ ] Envie uma mensagem ao chatbot
5. [ ] Verifique a mensagem de erro exibida

**Resultado Esperado**: 
- Mensagem amigável: "Não foi possível obter resposta da API. Tente novamente em alguns instantes."
- Erro não expõe detalhes técnicos

#### Teste 7.2.2 - Mensagem Muito Longa

**Passos**:
1. [ ] Restaure a API Key correta
2. [ ] Tente enviar uma mensagem com mais de 2000 caracteres
3. [ ] Verifique a validação

**Resultado Esperado**: 
- Alert: "Mensagem muito longa. Limite: 2000 caracteres."
- Mensagem não é enviada

#### Teste 7.2.3 - Rate Limiting

**Passos**:
1. [ ] Envie 10 mensagens rapidamente ao chatbot (dentro de 1 minuto)
2. [ ] Tente enviar a 11ª mensagem
3. [ ] Verifique a mensagem de erro

**Resultado Esperado**: 
- Erro: "Muitas mensagens enviadas. Por favor, aguarde um momento antes de tentar novamente."

#### Teste 7.2.4 - Timeout Simulado

**Passos**:
1. [ ] Desconecte a internet temporariamente
2. [ ] Envie uma mensagem ao chatbot
3. [ ] Verifique o tratamento de erro

**Resultado Esperado**: 
- Alert: "Erro de conexão. Por favor, tente novamente."
- Mensagem do usuário é removida do chat

---

### 7.3 - Teste de Contexto Educacional

**Objetivo**: Verificar que o chatbot usa informações do aluno

#### Teste 7.3.1 - Perguntas sobre Cadeiras

**Passos**:
1. [ ] Faça login como aluno matriculado em cadeiras
2. [ ] Pergunte: "Quais são minhas cadeiras?"
3. [ ] Verifique se a resposta menciona as cadeiras matriculadas
4. [ ] Pergunte: "Qual é meu progresso em [nome da cadeira]?"
5. [ ] Verifique se a resposta inclui percentual de progresso

**Resultado Esperado**: 
- Chatbot menciona cadeiras específicas do aluno
- Informações de progresso são precisas

#### Teste 7.3.2 - Aluno sem Matrículas

**Passos**:
1. [ ] Crie um aluno novo sem matrículas
2. [ ] Faça login e acesse o chatbot
3. [ ] Pergunte sobre cadeiras
4. [ ] Verifique a resposta

**Resultado Esperado**: 
- Chatbot informa que não há cadeiras matriculadas
- Sugere contatar administração

#### Teste 7.3.3 - Aluno com Múltiplas Cadeiras

**Passos**:
1. [ ] Use aluno matriculado em 5+ cadeiras
2. [ ] Pergunte sobre todas as cadeiras
3. [ ] Verifique que apenas as 5 mais relevantes são mencionadas

**Resultado Esperado**: 
- Contexto limitado a 5 cadeiras (configurável)
- Prioriza cadeiras em andamento

---

### 7.4 - Teste de Performance e Responsividade

**Objetivo**: Verificar tempos de resposta e interface

#### Teste 7.4.1 - Tempo de Resposta

**Passos**:
1. [ ] Envie 5 mensagens diferentes ao chatbot
2. [ ] Meça o tempo de resposta de cada uma
3. [ ] Calcule a média

**Resultado Esperado**: 
- 90% das respostas em menos de 10 segundos
- Nenhuma resposta excede 30 segundos (timeout)

#### Teste 7.4.2 - Indicador "Digitando..."

**Passos**:
1. [ ] Envie uma mensagem
2. [ ] Observe o indicador de digitando
3. [ ] Verifique que desaparece quando resposta chega

**Resultado Esperado**: 
- Indicador aparece imediatamente após envio
- Três pontos animados são visíveis
- Indicador desaparece ao receber resposta

#### Teste 7.4.3 - Interface Mobile

**Passos**:
1. [ ] Abra o chat em um dispositivo móvel ou redimensione o navegador
2. [ ] Verifique que o chatbot aparece corretamente
3. [ ] Envie mensagens e verifique responsividade

**Resultado Esperado**: 
- Interface se adapta a telas pequenas
- Botões e inputs são clicáveis
- Scroll funciona corretamente

#### Teste 7.4.4 - Scroll Automático

**Passos**:
1. [ ] Envie várias mensagens para criar histórico longo
2. [ ] Envie nova mensagem
3. [ ] Verifique que scroll vai automaticamente para última mensagem

**Resultado Esperado**: 
- Scroll automático após cada mensagem
- Última mensagem sempre visível

---

## Testes de Integração

### Verificar Banco de Dados

Execute no phpMyAdmin:

```sql
-- Verificar usuário chatbot
SELECT * FROM usuarios WHERE tipo = 'chatbot';

-- Verificar mensagens do chatbot
SELECT m.*, u.nome as remetente, u2.nome as destinatario
FROM mensagens_chat m
INNER JOIN usuarios u ON m.remetente_id = u.id
INNER JOIN usuarios u2 ON m.destinatario_id = u2.id
WHERE u.tipo = 'chatbot' OR u2.tipo = 'chatbot'
ORDER BY m.enviado_em DESC
LIMIT 20;

-- Verificar rate limiting (mensagens no último minuto)
SELECT COUNT(*) as total, remetente_id
FROM mensagens_chat
WHERE destinatario_id = (SELECT id FROM usuarios WHERE tipo = 'chatbot')
AND enviado_em > DATE_SUB(NOW(), INTERVAL 1 MINUTE)
GROUP BY remetente_id;
```

### Verificar Logs

Verifique os logs do servidor para erros:

**Windows (XAMPP)**:
```
C:\xampp\apache\logs\error.log
```

**Linux**:
```
/var/log/apache2/error.log
```

Procure por:
- `ChatbotService::` - Logs do serviço
- `Chatbot:` - Logs de uso
- `ChatbotService::callGeminiAPI` - Logs de API

---

## Problemas Comuns e Soluções

### Problema: Chatbot não aparece na lista

**Solução**:
1. Verifique se o SQL foi executado
2. Execute: `SELECT * FROM usuarios WHERE tipo = 'chatbot'`
3. Se não existir, execute o INSERT do migration_chatbot.sql

### Problema: Erro "Chatbot não está configurado"

**Solução**:
1. Verifique config.php
2. Confirme que GEMINI_API_KEY está definida
3. Teste a chave em: https://aistudio.google.com/

### Problema: Timeout constante

**Solução**:
1. Verifique conexão com internet
2. Teste API diretamente com cURL
3. Aumente GEMINI_TIMEOUT em config.php

### Problema: Resposta vazia ou erro JSON

**Solução**:
1. Verifique logs do servidor
2. Confirme formato da resposta da API
3. Teste com mensagem mais simples

### Problema: Rate limit muito restritivo

**Solução**:
1. Ajuste CHATBOT_RATE_LIMIT em config.php
2. Padrão é 10 mensagens/minuto
3. Aumente para 20 ou 30 se necessário

---

## Checklist Final

Antes de considerar o chatbot pronto para produção:

- [ ] Todos os testes de fluxo básico passaram
- [ ] Todos os cenários de erro são tratados adequadamente
- [ ] Contexto educacional está funcionando
- [ ] Performance está dentro dos limites (< 10s)
- [ ] Interface é responsiva em mobile
- [ ] Logs estão sendo gerados corretamente
- [ ] Banco de dados está armazenando mensagens
- [ ] Rate limiting está funcionando
- [ ] API Key está segura (não exposta no frontend)
- [ ] Documentação está completa

---

## Próximos Passos (Opcional)

Melhorias futuras que podem ser implementadas:

1. **Memória de Conversação**: Manter contexto das últimas 5 mensagens
2. **Sugestões Proativas**: Chatbot sugere tópicos baseado no progresso
3. **Integração com Materiais**: Referenciar aulas e anexos específicos
4. **Analytics**: Dashboard para admin ver uso do chatbot
5. **Feedback**: Permitir aluno avaliar respostas (👍/👎)
6. **Multilíngua**: Suporte para outros idiomas
7. **Voice Input**: Permitir perguntas por voz
