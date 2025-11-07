# 🤖 Instruções de Instalação do Chatbot

## Passo 1: Atualizar Estrutura do Banco de Dados

Abra o **phpMyAdmin** (http://localhost/phpmyadmin) e execute o seguinte SQL:

```sql
-- Modificar coluna tipo para incluir 'chatbot'
ALTER TABLE usuarios 
MODIFY COLUMN tipo ENUM('admin', 'docente', 'aluno', 'chatbot') NOT NULL DEFAULT 'aluno';

-- Inserir usuário chatbot
INSERT INTO usuarios (nome, email, senha, tipo, ativo, criado_em)
VALUES ('Assistente Virtual de Apoio', 'chatbot@sistema.edu', '', 'chatbot', 1, NOW());

-- Verificar se foi criado
SELECT id, nome, email, tipo, ativo 
FROM usuarios 
WHERE tipo = 'chatbot';
```

## Passo 2: Verificar Configuração

As seguintes constantes já foram adicionadas ao `config.php`:

- ✅ `GEMINI_API_KEY` - Sua chave da API
- ✅ `GEMINI_MODEL` - Modelo gemini-pro
- ✅ `GEMINI_TIMEOUT` - 30 segundos
- ✅ Configurações do chatbot (limites, contexto, etc.)

## Passo 3: Testar Criação do Chatbot (Opcional)

Acesse no navegador:
```
http://localhost/sistema-educacional/criar_chatbot.php
```

Este script verifica se o chatbot foi criado corretamente e exibe as configurações.

## Passo 4: Próximas Etapas

Agora que a infraestrutura base está configurada, as próximas tarefas são:

1. ✅ **Tarefa 1 Completa** - Infraestrutura base configurada
2. ⏳ **Tarefa 2** - Implementar classe ChatbotService
3. ⏳ **Tarefa 3** - Modificar interface de chat
4. ⏳ **Tarefa 4** - Modificar API de chat
5. ⏳ **Tarefa 5** - Implementar tratamento de erros
6. ⏳ **Tarefa 6** - Implementar segurança
7. ⏳ **Tarefa 7** - Testar funcionalidade

## Verificação

Para verificar se tudo está correto:

1. Execute o SQL acima no phpMyAdmin
2. Acesse `criar_chatbot.php` no navegador
3. Deve mostrar "✅ Chatbot criado com sucesso!" ou "✅ Chatbot já existe"
4. Verifique que a API Key está configurada

## Problemas Comuns

**Erro: "Unknown column 'tipo' in field list"**
- Execute o ALTER TABLE para modificar a coluna tipo

**Erro: "Duplicate entry 'chatbot@sistema.edu'"**
- O chatbot já existe, tudo certo!

**API Key não configurada**
- Verifique se a constante GEMINI_API_KEY está definida em config.php
