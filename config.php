<?php
// config.php - Cấu hình kết nối database & các hàm dùng chung

define('DB_HOST', 'localhost');
define('DB_NAME', 'saitoken');
define('DB_USER', 'saitoken');
define('DB_PASS', 'otaku2706'); // Đổi lại thông tin thật khi triển khai

date_default_timezone_set('Asia/Ho_Chi_Minh');

// Các namepath không được phép đăng ký vì trùng với route hệ thống
define('RESERVED_NAMEPATHS', [
    'admin', 'api', 'login', 'register', 'dashboard', 'index', 'assets',
    'style', 'script', 'www', 'mail', 'ftp', 'root', 'config', 'install',
    'user', 'users', 'public', 'static', 'app', 'system', 'support',
    'help', 'about', 'contact', 'terms', 'privacy', 'null', 'undefined',
    'profile', 'home', 'setup', 'schema', 'db', 'database', 'test'
]);

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode([
        'success' => false,
        'message' => 'Kết nối database thất bại.'
    ]));
}

function startSessionOnce() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Luôn truy vấn lại DB thay vì tin tưởng dữ liệu session cũ,
// để tránh trường hợp quyền/trạng thái đã bị admin thay đổi nhưng session cũ vẫn còn hiệu lực.
function currentUser() {
    global $pdo;
    startSessionOnce();
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = $pdo->prepare("SELECT id, username, email, full_name, namepath, bio, avatar_url,
        facebook_url, instagram_url, role, status, created_at FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        session_destroy();
        return null;
    }
    return $user;
}

function requireLogin() {
    $user = currentUser();
    if (!$user) {
        http_response_code(401);
        die(json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập']));
    }
    return $user;
}

function requireApproved() {
    $user = requireLogin();
    if ($user['status'] !== 'approved') {
        http_response_code(403);
        die(json_encode(['success' => false, 'message' => 'Tài khoản chưa được duyệt hoặc đã bị khóa']));
    }
    return $user;
}

function requireAdmin() {
    $user = requireLogin();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        die(json_encode(['success' => false, 'message' => 'Bạn không có quyền quản trị']));
    }
    return $user;
}

function clientIp() {
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// Chống spam: giới hạn số lần thực hiện 1 hành động (vd. register/login) theo IP trong 1 khoảng thời gian
function checkRateLimit($action, $maxAttempts, $windowSeconds) {
    global $pdo;
    $ip = clientIp();

    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM rate_limits
        WHERE ip_address = ? AND action = ? AND created_at > (NOW() - INTERVAL ? SECOND)");
    $stmt->execute([$ip, $action, $windowSeconds]);
    $count = (int)$stmt->fetch()['cnt'];

    if ($count >= $maxAttempts) {
        http_response_code(429);
        die(json_encode([
            'success' => false,
            'message' => 'Bạn thao tác quá nhiều lần. Vui lòng thử lại sau ít phút.'
        ]));
    }

    $stmt = $pdo->prepare("INSERT INTO rate_limits (ip_address, action) VALUES (?, ?)");
    $stmt->execute([$ip, $action]);
}

function logAdminAction($adminId, $action, $targetUserId = null, $details = null) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO admin_actions_log (admin_id, action, target_user_id, details) VALUES (?, ?, ?, ?)");
    $stmt->execute([$adminId, $action, $targetUserId, $details]);
}

function isValidNamepath($namepath) {
    if (!preg_match('/^[a-z0-9][a-z0-9\-]{2,29}$/', $namepath)) {
        return false;
    }
    if (in_array($namepath, RESERVED_NAMEPATHS, true)) {
        return false;
    }
    return true;
}

function unreadNotificationCount($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) c FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return (int)$stmt->fetch()['c'];
}

function jsonInput() {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}
// Lưu ý: KHÔNG set header JSON ở đây vì config.php còn được include bởi
// các trang HTML (profile.php, dashboard.php, admin.php). api.php sẽ tự set header riêng.
