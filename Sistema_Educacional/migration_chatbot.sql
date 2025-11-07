-- Migration para adicionar suporte ao tipo 'chatbot' na tabela usuarios
-- Execute este SQL no phpMyAdmin ou MySQL Workbench

-- Verificar estrutura atual da tabela usuarios
-- A coluna 'tipo' deve aceitar ENUM com valores: 'admin', 'docente', 'aluno', 'chatbot'

-- Modificar coluna tipo para incluir 'chatbot'
ALTER TABLE usuarios 
MODIFY COLUMN tipo ENUM('admin', 'docente', 'aluno', 'chatbot') NOT NULL DEFAULT 'aluno';

-- Inserir usuário chatbot (se não existir)
INSERT INTO usuarios (nome, email, senha, tipo, ativo, criado_em)
SELECT 'Assistente Virtual de Apoio', 'chatbot@sistema.edu', '', 'chatbot', 1, NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM usuarios WHERE email = 'chatbot@sistema.edu'
);

-- Verificar se foi criado
SELECT id, nome, email, tipo, ativo 
FROM usuarios 
WHERE tipo = 'chatbot';
