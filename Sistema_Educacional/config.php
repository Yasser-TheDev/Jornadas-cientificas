<?php
// config.php - Configuração do Sistema Educacional

// Configurações do Servidor
define('DB_HOST', 'localhost');
define('DB_NAME', 'sistema_educacional');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Configurações do Sistema
define('SITE_NAME', 'Sistema Educacional Híbrido');
define('SITE_URL', 'http://localhost/sistema-educacional');
define('UPLOAD_PATH', __DIR__ . '/uploads/');
define('MAX_UPLOAD_SIZE', 104857600); // 100MB em bytes

// Configurações da API do Google Gemini
define('GEMINI_API_KEY', 'AIzaSyDdywldxvT6gqE9DBCLSu8ptTJckRonXew');
define('GEMINI_MODEL', 'gemini-2.5-flash'); // Modelo mais recente e estável
define('GEMINI_TIMEOUT', 30); // segundos

// Configurações do Chatbot
define('CHATBOT_MAX_CONTEXT_SUBJECTS', 5); // Máximo de cadeiras no contexto
define('CHATBOT_MAX_RECENT_LESSONS', 3); // Últimas aulas a incluir
define('CHATBOT_MAX_RESPONSE_WORDS', 500); // Limite de palavras na resposta
define('CHATBOT_RATE_LIMIT', 10); // Mensagens por minuto
define('CHATBOT_USER_EMAIL', 'chatbot@sistema.edu'); // Email do usuário chatbot

// Configurações de Sessão
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Mudar para 1 em produção com HTTPS
session_start();

// Timezone
date_default_timezone_set('Africa/Maputo');

// Classe de Conexão com Base de Dados
class Database {
    private static $instance = null;
    private $conn;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $this->conn = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch(PDOException $e) {
            die("Erro de conexão: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    // Prevenir clonagem
    private function __clone() {}
    
    // Prevenir deserialização
    public function __wakeup() {
        throw new Exception("Não é permitido deserializar singleton");
    }
}

// Funções Auxiliares
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']);
}

function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getUserType() {
    return $_SESSION['user_type'] ?? null;
}

function getUserName() {
    return $_SESSION['user_name'] ?? '';
}

function getUserEmail() {
    return $_SESSION['user_email'] ?? '';
}

function isAdmin() {
    return getUserType() === 'admin';
}

function isDocente() {
    return getUserType() === 'docente';
}

function isAluno() {
    return getUserType() === 'aluno';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: dashboard.php');
        exit();
    }
}

function requireDocente() {
    requireLogin();
    if (!isDocente()) {
        header('Location: dashboard.php');
        exit();
    }
}

function requireAluno() {
    requireLogin();
    if (!isAluno()) {
        header('Location: dashboard.php');
        exit();
    }
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function setFlashMessage($message, $type = 'info') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'] ?? 'info';
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        return ['message' => $message, 'type' => $type];
    }
    return null;
}

function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

function formatDate($date) {
    return date('d/m/Y H:i', strtotime($date));
}

function getThemeColor($userType) {
    switch($userType) {
        case 'admin':
            return '#2F2F2F';
        case 'docente':
            return '#2E8B57';
        case 'aluno':
            return '#1E90FF';
        default:
            return '#333333';
    }
}

// Criar diretórios de upload se não existirem
$uploadDirs = [
    UPLOAD_PATH . 'videos/',
    UPLOAD_PATH . 'anexos/',
    UPLOAD_PATH . 'fotos/',
    UPLOAD_PATH . 'certificados/'
];

foreach ($uploadDirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Autoload de classes
spl_autoload_register(function ($class_name) {
    $file = __DIR__ . '/classes/' . $class_name . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});
?>