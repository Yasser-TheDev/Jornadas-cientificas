# Sistema Educacional Híbrido

Sistema completo de gestão educacional com suporte para vídeo-aulas, chat, questionários e certificação automática.

## 📋 Requisitos

- **XAMPP** (Apache + MySQL + PHP 8.x)
- **Navegador Web** moderno (Chrome, Firefox, Edge)
- **Espaço em disco**: Mínimo 500MB para uploads

## 🚀 Instalação

### 1. Preparar o XAMPP

1. Baixe e instale o XAMPP em: https://www.apachefriends.org/
2. Inicie o **Apache** e o **MySQL** no painel de controle do XAMPP

### 2. Criar a Base de Dados

1. Acesse: `http://localhost/phpmyadmin`
2. Crie uma nova base de dados chamada `sistema_educacional`
3. Importe o arquivo `database.sql` (ou execute o script SQL fornecido)
4. O sistema criará automaticamente um utilizador administrador:
   - **Email**: `admin@sistema.edu`
   - **Senha**: `admin123`

### 3. Configurar o Sistema

1. Copie todos os arquivos do sistema para a pasta: `C:\xampp\htdocs\sistema-educacional\`
2. Abra o arquivo `config.php` e verifique as configurações:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'sistema_educacional');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```
3. Certifique-se que as pastas de upload têm permissões de escrita:
   - `uploads/videos/`
   - `uploads/anexos/`
   - `uploads/fotos/`
   - `uploads/certificados/`

### 4. Acessar o Sistema

1. Abra o navegador e acesse: `http://localhost/sistema-educacional`
2. Faça login com as credenciais do administrador
3. **IMPORTANTE**: Altere a senha padrão imediatamente após o primeiro acesso

## 📁 Estrutura do Projeto

```
sistema-educacional/
├── config.php                  # Configuração e conexão DB
├── login.php                   # Página de login
├── logout.php                  # Logout
├── dashboard.php              # Dashboard principal
├── perfil.php                 # Página de perfil
├── chat.php                   # Sistema de chat
├── admin/                     # Páginas do Administrador
│   ├── usuarios.php           # Gestão de utilizadores
│   ├── cadeiras.php           # Gestão de cadeiras
│   └── matriculas.php         # Gestão de matrículas
├── docente/                   # Páginas do Docente
│   ├── cadeiras.php           # Minhas cadeiras
│   ├── aulas.php              # Gestão de aulas
│   ├── questionarios.php      # Criar questionários
│   └── alunos.php             # Acompanhar alunos
├── aluno/                     # Páginas do Aluno
│   ├── cadeiras.php           # Minhas cadeiras
│   ├── aulas.php              # Assistir aulas
│   ├── avaliacoes.php         # Fazer avaliações
│   └── certificados.php       # Meus certificados
├── uploads/                   # Arquivos enviados
│   ├── videos/
│   ├── anexos/
│   ├── fotos/
│   └── certificados/
└── classes/                   # Classes PHP (futuras)
```

## 👥 Perfis de Utilizadores

### Administrador
- **Cor do tema**: Cinzento-escuro (#2F2F2F)
- **Permissões**:
  - Criar e gerir docentes e alunos
  - Criar e gerir cadeiras
  - Atribuir docentes às cadeiras
  - Matricular alunos
  - Redefinir senhas
  - Acesso total ao sistema

### Docente
- **Cor do tema**: Verde (#2E8B57)
- **Permissões**:
  - Gerir suas cadeiras
  - Criar vídeo-aulas e anexos
  - Criar questionários e exames
  - Visualizar e responder comentários
  - Comunicar com alunos via chat
  - Acompanhar progresso dos alunos
  - Alterar senha e perfil

### Aluno
- **Cor do tema**: Azul (#1E90FF)
- **Permissões**:
  - Assistir vídeo-aulas
  - Baixar vídeos e anexos
  - Comentar nas aulas
  - Realizar questionários e exames
  - Comunicar com docentes via chat
  - Visualizar e baixar certificados
  - Alterar senha e perfil

## 🎯 Funcionalidades Principais

### 1. Vídeo-Aulas
- Upload de vídeos
- Download opcional por aluno
- Sistema de comentários
- Controle de progresso
- Anexos múltiplos (PDF, ZIP, EXE, etc.)

### 2. Avaliações
- Questionários após cada aula
- Exame final da cadeira
- Múltiplas tentativas configuráveis
- Correção automática
- Nota mínima de aprovação

### 3. Chat
- Comunicação direta aluno ↔ docente
- Histórico de mensagens
- Notificações de mensagens não lidas

### 4. Certificação
- Geração automática em PDF
- Dados da instituição
- Dados do aluno e cadeira
- Código único de verificação

### 5. Modos de Utilização

#### Vertente Auxiliar
- Acesso livre a todas as aulas
- Sem sequência obrigatória
- Não emite certificado
- Ideal para revisão

#### Vertente Principal
- Aulas em sequência obrigatória
- Questionário obrigatório após cada aula
- Exame final obrigatório
- Certificado após aprovação

## 🔧 Configurações Importantes

### Upload de Arquivos
O tamanho máximo de upload é definido em `config.php`:
```php
define('MAX_UPLOAD_SIZE', 104857600); // 100MB
```

Para alterar o limite no PHP, edite o arquivo `php.ini`:
```ini
upload_max_filesize = 100M
post_max_size = 100M
max_execution_time = 300
```

### Segurança
- Todas as senhas são criptografadas com `password_hash()`
- Sessões seguras com `httponly`
- Proteção contra SQL Injection (PDO com prepared statements)
- Validação de dados de entrada
- Controle de acesso por tipo de utilizador

## 📝 Criar Utilizadores Iniciais

Após fazer login como administrador:

1. Acesse **Gestão de Utilizadores**
2. Clique em **+ Criar Utilizador**
3. Preencha os dados:
   - Nome completo
   - Email (será o login)
   - Tipo (Docente ou Aluno)
   - Senha inicial

## 📚 Criar Cadeiras

1. Acesse **Gerir Cadeiras**
2. Crie uma nova cadeira com:
   - Nome e código
   - Descrição
   - Semestre
   - Carga horária
   - Modo (Auxiliar ou Principal)
3. Associe docentes à cadeira

## 🎓 Matricular Alunos

1. Acesse **Matrículas**
2. Selecione o aluno
3. Selecione a cadeira
4. Selecione o docente responsável
5. Confirme a matrícula

## 🎥 Criar Vídeo-Aulas (Docente)

1. Acesse **Vídeo-Aulas**
2. Selecione a cadeira
3. Clique em **Nova Aula**
4. Preencha:
   - Título e descrição
   - Upload do vídeo
   - Ordem da aula
   - Permitir download (sim/não)
5. Adicione anexos opcionais

## ❓ Criar Questionários (Docente)

1. Acesse **Questionários**
2. Selecione a aula
3. Crie o questionário:
   - Título e descrição
   - Tempo limite
   - Nota mínima de aprovação
   - Tentativas permitidas
4. Adicione questões:
   - Múltipla escolha
   - Verdadeiro/Falso
   - Dissertativa

## 🏆 Emissão de Certificados

Os certificados são gerados automaticamente quando:
1. O aluno completa todas as aulas (modo principal)
2. Realiza todos os questionários com aprovação
3. Aprova no exame final
4. Atinge a nota mínima da cadeira

O certificado ficará disponível em **Meus Certificados** (perfil do aluno).

## 🐛 Resolução de Problemas

### Erro de Conexão com a Base de Dados
- Verifique se o MySQL está ativo no XAMPP
- Confirme as credenciais em `config.php`
- Verifique se a base de dados foi criada

### Upload de Arquivo Falha
- Verifique permissões das pastas `uploads/`
- Confirme o limite de upload no `php.ini`
- Reinicie o Apache após alterar `php.ini`

### Página em Branco
- Ative a exibição de erros em `php.ini`:
  ```ini
  display_errors = On
  error_reporting = E_ALL
  ```
- Verifique o log de erros do Apache

### Sessão Expirada Constantemente
- Aumente o tempo de sessão em `php.ini`:
  ```ini
  session.gc_maxlifetime = 3600
  ```

## 📞 Suporte

Para questões e suporte:
- Consulte a documentação completa
- Verifique os logs de erro do sistema
- Entre em contato com o administrador do sistema

## 📄 Licença

Sistema desenvolvido para fins educacionais.

---

**Versão**: 1.0  
**Data**: 2025  
**Compatibilidade**: PHP 8.x, MySQL 5.7+