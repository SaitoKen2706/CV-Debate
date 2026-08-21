<?php
// api.php - API xử lý toàn bộ thao tác của nền tảng cộng đồng
require_once 'config.php';
header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        // ---- Public / xác thực ----
        case 'register':        handleRegister(); break;
        case 'login':            handleLogin(); break;
        case 'logout':            handleLogout(); break;
        case 'check_auth':        handleCheckAuth(); break;
        case 'check_namepath':    handleCheckNamepath(); break;
        case 'directory':        handleDirectory(); break;
        case 'get_public':        handleGetPublic(); break;
        case 'get_announcements': handleGetAnnouncements(); break;

        // ---- Người dùng đã đăng nhập (hòm thư mở cho cả pending/banned xem được) ----
        case 'get_my_notifications':    requireLogin(); handleGetMyNotifications(); break;
        case 'mark_notification_read':    requireLogin(); handleMarkNotificationRead(); break;

        // ---- Người dùng đã đăng nhập & được duyệt ----
        case 'set_namepath':        requireApproved(); handleSetNamepath(); break;
        case 'update_profile':        requireApproved(); handleUpdateProfile(); break;
        case 'change_password':    requireApproved(); handleChangePassword(); break;
        case 'get_my_achievements':requireApproved(); handleGetMyAchievements(); break;
        case 'create':                requireApproved(); handleCreate(); break;
        case 'update':                requireApproved(); handleUpdate(); break;
        case 'delete':                requireApproved(); handleDelete(); break;

        // ---- Admin ----
        case 'admin_list_users':    requireAdmin(); handleAdminListUsers(); break;
        case 'admin_approve':        requireAdmin(); handleAdminApprove(); break;
        case 'admin_reject':        requireAdmin(); handleAdminReject(); break;
        case 'admin_ban':            requireAdmin(); handleAdminBan(); break;
        case 'admin_unban':        requireAdmin(); handleAdminUnban(); break;
        case 'admin_delete_user':    requireAdmin(); handleAdminDeleteUser(); break;
        case 'admin_update_user':    requireAdmin(); handleAdminUpdateUser(); break;
        case 'admin_stats':        requireAdmin(); handleAdminStats(); break;
        case 'admin_log':            requireAdmin(); handleAdminLog(); break;
        case 'admin_create_announcement': requireAdmin(); handleAdminCreateAnnouncement(); break;
        case 'admin_list_announcements':  requireAdmin(); handleAdminListAnnouncements(); break;
        case 'admin_delete_announcement': requireAdmin(); handleAdminDeleteAnnouncement(); break;
        case 'admin_send_notification':   requireAdmin(); handleAdminSendNotification(); break;

        default:
            throw new Exception('Action không hợp lệ');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

// ================== AUTH ==================

function handleRegister() {
    global $pdo;
    checkRateLimit('register', 5, 3600); // tối đa 5 lần / IP / giờ

    $data = jsonInput();
    $username = trim($data['username'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $fullName = trim($data['fullName'] ?? '');

    if ($username === '' || $email === '' || $password === '' || $fullName === '') {
        throw new Exception('Vui lòng nhập đầy đủ thông tin');
    }
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        throw new Exception('Tên đăng nhập chỉ gồm chữ, số, dấu gạch dưới (3-30 ký tự)');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Email không hợp lệ');
    }
    if (strlen($password) < 6) {
        throw new Exception('Mật khẩu phải có ít nhất 6 ký tự');
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) {
        throw new Exception('Tên đăng nhập hoặc email đã được sử dụng');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, status)
        VALUES (?, ?, ?, ?, 'pending')");
    $stmt->execute([$username, $email, $hash, $fullName]);

    echo json_encode([
        'success' => true,
        'message' => 'Đăng ký thành công! Tài khoản của bạn đang chờ quản trị viên duyệt.'
    ]);
}

function handleLogin() {
    global $pdo;
    checkRateLimit('login', 10, 600); // tối đa 10 lần / IP / 10 phút

    $data = jsonInput();
    $login = trim($data['username'] ?? '');
    $password = $data['password'] ?? '';

    if ($login === '' || $password === '') {
        throw new Exception('Vui lòng nhập đầy đủ thông tin');
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Tên đăng nhập hoặc mật khẩu không đúng']);
        return;
    }

    if ($user['status'] === 'banned') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Tài khoản của bạn đã bị khóa']);
        return;
    }
    if ($user['status'] === 'rejected') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Đăng ký của bạn đã bị từ chối. Liên hệ quản trị viên nếu có thắc mắc.']);
        return;
    }

    startSessionOnce();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];

    echo json_encode([
        'success' => true,
        'message' => 'Đăng nhập thành công',
        'status' => $user['status'],
        'role' => $user['role'],
        'namepath' => $user['namepath']
    ]);
}

function handleLogout() {
    startSessionOnce();
    $_SESSION = [];
    session_destroy();
    echo json_encode(['success' => true, 'message' => 'Đăng xuất thành công']);
}

function handleCheckAuth() {
    $user = currentUser();
    if (!$user) {
        echo json_encode(['success' => true, 'isLoggedIn' => false]);
        return;
    }
    echo json_encode([
        'success' => true,
        'isLoggedIn' => true,
        'user' => $user,
        'unreadCount' => unreadNotificationCount($user['id'])
    ]);
}

function handleCheckNamepath() {
    global $pdo;
    $namepath = strtolower(trim($_GET['namepath'] ?? ''));

    if (!isValidNamepath($namepath)) {
        echo json_encode(['success' => true, 'available' => false, 'reason' => 'Namepath không hợp lệ (3-30 ký tự, chữ thường/số/gạch ngang)']);
        return;
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE namepath = ?");
    $stmt->execute([$namepath]);
    $taken = (bool)$stmt->fetch();

    // Nếu người dùng đang đăng nhập và đó chính là namepath hiện tại của họ -> vẫn coi là "available" cho họ
    $user = currentUser();
    if ($taken && $user && $user['namepath'] === $namepath) {
        $taken = false;
    }

    echo json_encode(['success' => true, 'available' => !$taken]);
}

// ================== DIRECTORY / PUBLIC PROFILE ==================

function handleDirectory() {
    global $pdo;
    $q = trim($_GET['q'] ?? '');

    $sql = "SELECT u.id, u.full_name, u.namepath, u.bio, u.avatar_url,
            (SELECT COUNT(*) FROM achievements a WHERE a.user_id = u.id) as achievement_count
            FROM users u
            WHERE u.status = 'approved' AND u.namepath IS NOT NULL";
    $params = [];
    if ($q !== '') {
        $sql .= " AND (u.full_name LIKE ? OR u.namepath LIKE ?)";
        $params[] = "%$q%";
        $params[] = "%$q%";
    }
    $sql .= " ORDER BY achievement_count DESC, u.full_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
}

function handleGetPublic() {
    global $pdo;
    $namepath = strtolower(trim($_GET['namepath'] ?? ''));
    if ($namepath === '') {
        throw new Exception('Thiếu namepath');
    }

    $stmt = $pdo->prepare("SELECT id, full_name, namepath, bio, avatar_url, facebook_url, instagram_url, created_at
        FROM users WHERE namepath = ? AND status = 'approved'");
    $stmt->execute([$namepath]);
    $profile = $stmt->fetch();

    if (!$profile) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy trang này']);
        return;
    }

    $stmt = $pdo->prepare("SELECT * FROM achievements WHERE user_id = ? ORDER BY year DESC, created_at DESC");
    $stmt->execute([$profile['id']]);
    $achievements = $stmt->fetchAll();

    $debater = array_values(array_filter($achievements, fn($a) => $a['type'] === 'debater'));
    $adjudicator = array_values(array_filter($achievements, fn($a) => $a['type'] === 'adjudicator'));

    $viewer = currentUser();
    $isOwner = $viewer && $viewer['id'] == $profile['id'];

    echo json_encode([
        'success' => true,
        'profile' => $profile,
        'isOwner' => $isOwner,
        'data' => ['debater' => $debater, 'adjudicator' => $adjudicator]
    ]);
}

// ================== USER: PROFILE & ACHIEVEMENTS (own data only) ==================

function handleSetNamepath() {
    global $pdo;
    $user = currentUser();
    $data = jsonInput();
    $namepath = strtolower(trim($data['namepath'] ?? ''));

    if (!isValidNamepath($namepath)) {
        throw new Exception('Namepath không hợp lệ. Chỉ dùng chữ thường, số, dấu gạch ngang (3-30 ký tự).');
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE namepath = ? AND id != ?");
    $stmt->execute([$namepath, $user['id']]);
    if ($stmt->fetch()) {
        throw new Exception('Namepath này đã có người sử dụng');
    }

    $stmt = $pdo->prepare("UPDATE users SET namepath = ? WHERE id = ?");
    $stmt->execute([$namepath, $user['id']]);

    echo json_encode(['success' => true, 'message' => 'Đã cập nhật namepath', 'namepath' => $namepath]);
}

function handleUpdateProfile() {
    global $pdo;
    $user = currentUser();
    $data = jsonInput();

    $fullName = trim($data['fullName'] ?? $user['full_name']);
    $bio = trim($data['bio'] ?? '');
    $avatarUrl = trim($data['avatarUrl'] ?? '');
    $facebookUrl = trim($data['facebookUrl'] ?? '');
    $instagramUrl = trim($data['instagramUrl'] ?? '');

    if ($fullName === '') {
        throw new Exception('Họ tên không được để trống');
    }
    foreach (['avatarUrl' => $avatarUrl, 'facebookUrl' => $facebookUrl, 'instagramUrl' => $instagramUrl] as $label => $url) {
        if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) {
            throw new Exception('Đường dẫn không hợp lệ: ' . $label);
        }
    }

    $stmt = $pdo->prepare("UPDATE users SET full_name = ?, bio = ?, avatar_url = ?, facebook_url = ?, instagram_url = ? WHERE id = ?");
    $stmt->execute([$fullName, $bio ?: null, $avatarUrl ?: null, $facebookUrl ?: null, $instagramUrl ?: null, $user['id']]);

    echo json_encode(['success' => true, 'message' => 'Đã cập nhật hồ sơ']);
}

function handleChangePassword() {
    global $pdo;
    $user = currentUser();
    $data = jsonInput();
    $oldPassword = $data['oldPassword'] ?? '';
    $newPassword = $data['newPassword'] ?? '';

    if (strlen($newPassword) < 6) {
        throw new Exception('Mật khẩu mới phải có ít nhất 6 ký tự');
    }

    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $row = $stmt->fetch();

    if (!password_verify($oldPassword, $row['password'])) {
        throw new Exception('Mật khẩu hiện tại không đúng');
    }

    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->execute([$hash, $user['id']]);

    echo json_encode(['success' => true, 'message' => 'Đã đổi mật khẩu']);
}

function handleGetMyAchievements() {
    global $pdo;
    $user = currentUser();
    $stmt = $pdo->prepare("SELECT * FROM achievements WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user['id']]);
    $achievements = $stmt->fetchAll();

    $debater = array_values(array_filter($achievements, fn($a) => $a['type'] === 'debater'));
    $adjudicator = array_values(array_filter($achievements, fn($a) => $a['type'] === 'adjudicator'));

    echo json_encode(['success' => true, 'data' => ['debater' => $debater, 'adjudicator' => $adjudicator]]);
}

function achievementFields($data) {
    $type = $data['type'] ?? '';
    if (!in_array($type, ['debater', 'adjudicator'], true)) {
        throw new Exception('Loại thành tích không hợp lệ');
    }
    $format = $data['format'] ?? '';
    if (!in_array($format, ['WSDC', 'BP', 'AP'], true)) {
        throw new Exception('Format không hợp lệ');
    }
    if (empty($data['tournamentName']) || empty($data['year']) || empty($data['teams']) ||
        empty($data['deepestRound']) || empty($data['tabLink'])) {
        throw new Exception('Vui lòng nhập đầy đủ thông tin bắt buộc');
    }
    return [
        $type,
        trim($data['tournamentName']),
        trim($data['year']),
        $format,
        trim($data['teams']),
        trim($data['deepestRound']),
        $data['breakRank'] ?? null,
        $data['speakerAward'] ?? null,
        $data['chairRounds'] ?? null,
        $data['adjuRounds'] ?? null,
        $data['topAdjuAward'] ?? null,
        trim($data['tabLink'])
    ];
}

function handleCreate() {
    global $pdo;
    $user = currentUser();
    $data = jsonInput();
    $fields = achievementFields($data);

    $sql = "INSERT INTO achievements (
        user_id, type, tournament_name, year, format, teams, deepest_round,
        break_rank, speaker_award, chair_rounds, adju_rounds, top_adju_award, tab_link
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$user['id']], $fields));

    echo json_encode(['success' => true, 'message' => 'Thêm thành tích thành công', 'id' => $pdo->lastInsertId()]);
}

function ownedAchievementOrFail($pdo, $id, $userId) {
    $stmt = $pdo->prepare("SELECT id FROM achievements WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $userId]);
    if (!$stmt->fetch()) {
        http_response_code(403);
        throw new Exception('Bạn không có quyền chỉnh sửa thành tích này');
    }
}

function handleUpdate() {
    global $pdo;
    $user = currentUser();
    $data = jsonInput();
    $id = (int)($data['id'] ?? 0);
    if (!$id) throw new Exception('ID không hợp lệ');

    ownedAchievementOrFail($pdo, $id, $user['id']);
    $fields = achievementFields($data);

    $sql = "UPDATE achievements SET
        type = ?, tournament_name = ?, year = ?, format = ?, teams = ?,
        deepest_round = ?, break_rank = ?, speaker_award = ?,
        chair_rounds = ?, adju_rounds = ?, top_adju_award = ?, tab_link = ?
        WHERE id = ? AND user_id = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge($fields, [$id, $user['id']]));

    echo json_encode(['success' => true, 'message' => 'Cập nhật thành công']);
}

function handleDelete() {
    global $pdo;
    $user = currentUser();
    $data = jsonInput();
    $id = (int)($data['id'] ?? 0);
    if (!$id) throw new Exception('ID không hợp lệ');

    ownedAchievementOrFail($pdo, $id, $user['id']);

    $stmt = $pdo->prepare("DELETE FROM achievements WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user['id']]);

    echo json_encode(['success' => true, 'message' => 'Xóa thành công']);
}

function handleGetAnnouncements() {
    global $pdo;
    $stmt = $pdo->query("SELECT a.id, a.title, a.body, a.created_at, u.full_name as author_name
        FROM announcements a JOIN users u ON u.id = a.created_by
        ORDER BY a.created_at DESC LIMIT 12");
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
}

// ================== HÒM THƯ (NGƯỜI DÙNG) ==================

function handleGetMyNotifications() {
    global $pdo;
    $user = currentUser();
    $stmt = $pdo->prepare("SELECT n.id, n.title, n.body, n.is_read, n.created_at, u.full_name as sender_name
        FROM notifications n JOIN users u ON u.id = n.created_by
        WHERE n.user_id = ? ORDER BY n.created_at DESC");
    $stmt->execute([$user['id']]);
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
}

function handleMarkNotificationRead() {
    global $pdo;
    $user = currentUser();
    $data = jsonInput();
    $id = (int)($data['id'] ?? 0);
    if (!$id) throw new Exception('ID không hợp lệ');

    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user['id']]);

    echo json_encode(['success' => true]);
}

// ================== ADMIN ==================

function handleAdminListUsers() {
    global $pdo;
    $status = $_GET['status'] ?? '';
    $sql = "SELECT id, username, email, full_name, namepath, role, status, created_at, approved_at,
            (SELECT COUNT(*) FROM achievements a WHERE a.user_id = users.id) as achievement_count
            FROM users";
    $params = [];
    if (in_array($status, ['pending', 'approved', 'rejected', 'banned'], true)) {
        $sql .= " WHERE status = ?";
        $params[] = $status;
    }
    $sql .= " ORDER BY (status = 'pending') DESC, created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
}

function targetUserOrFail($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $u = $stmt->fetch();
    if (!$u) throw new Exception('Không tìm thấy người dùng');
    return $u;
}

function handleAdminApprove() {
    global $pdo;
    $admin = currentUser();
    $data = jsonInput();
    $id = (int)($data['id'] ?? 0);
    $target = targetUserOrFail($pdo, $id);

    $stmt = $pdo->prepare("UPDATE users SET status = 'approved', approved_by = ?, approved_at = NOW() WHERE id = ?");
    $stmt->execute([$admin['id'], $id]);
    logAdminAction($admin['id'], 'approve', $id);

    echo json_encode(['success' => true, 'message' => 'Đã duyệt tài khoản: ' . $target['username']]);
}

function handleAdminReject() {
    global $pdo;
    $admin = currentUser();
    $data = jsonInput();
    $id = (int)($data['id'] ?? 0);
    $reason = trim($data['reason'] ?? '');
    $target = targetUserOrFail($pdo, $id);

    $stmt = $pdo->prepare("UPDATE users SET status = 'rejected', reject_reason = ? WHERE id = ?");
    $stmt->execute([$reason ?: null, $id]);
    logAdminAction($admin['id'], 'reject', $id, $reason);

    echo json_encode(['success' => true, 'message' => 'Đã từ chối tài khoản: ' . $target['username']]);
}

function handleAdminBan() {
    global $pdo;
    $admin = currentUser();
    $data = jsonInput();
    $id = (int)($data['id'] ?? 0);
    $target = targetUserOrFail($pdo, $id);

    if ($target['role'] === 'admin') {
        throw new Exception('Không thể khóa tài khoản quản trị viên khác');
    }

    $stmt = $pdo->prepare("UPDATE users SET status = 'banned' WHERE id = ?");
    $stmt->execute([$id]);
    logAdminAction($admin['id'], 'ban', $id);

    echo json_encode(['success' => true, 'message' => 'Đã khóa tài khoản: ' . $target['username']]);
}

function handleAdminUnban() {
    global $pdo;
    $admin = currentUser();
    $data = jsonInput();
    $id = (int)($data['id'] ?? 0);
    $target = targetUserOrFail($pdo, $id);

    $stmt = $pdo->prepare("UPDATE users SET status = 'approved' WHERE id = ?");
    $stmt->execute([$id]);
    logAdminAction($admin['id'], 'unban', $id);

    echo json_encode(['success' => true, 'message' => 'Đã mở khóa tài khoản: ' . $target['username']]);
}

function handleAdminDeleteUser() {
    global $pdo;
    $admin = currentUser();
    $data = jsonInput();
    $id = (int)($data['id'] ?? 0);

    if ($id === $admin['id']) {
        throw new Exception('Không thể tự xóa chính mình');
    }
    $target = targetUserOrFail($pdo, $id);
    if ($target['role'] === 'admin') {
        throw new Exception('Không thể xóa tài khoản quản trị viên khác');
    }

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);
    logAdminAction($admin['id'], 'delete_user', null, $target['username']);

    echo json_encode(['success' => true, 'message' => 'Đã xóa tài khoản: ' . $target['username']]);
}

function handleAdminUpdateUser() {
    global $pdo;
    $admin = currentUser();
    $data = jsonInput();
    $id = (int)($data['id'] ?? 0);
    $target = targetUserOrFail($pdo, $id);

    $fullName = trim($data['fullName'] ?? $target['full_name']);
    $role = $data['role'] ?? $target['role'];
    $namepath = isset($data['namepath']) ? strtolower(trim($data['namepath'])) : $target['namepath'];

    if (!in_array($role, ['user', 'admin'], true)) {
        throw new Exception('Vai trò không hợp lệ');
    }
    if ($target['role'] === 'admin' && $role !== 'admin' && $id === $admin['id']) {
        throw new Exception('Không thể tự hạ quyền của chính mình');
    }
    if ($namepath !== null && $namepath !== '' && $namepath !== $target['namepath']) {
        if (!isValidNamepath($namepath)) {
            throw new Exception('Namepath không hợp lệ');
        }
        $stmt = $pdo->prepare("SELECT id FROM users WHERE namepath = ? AND id != ?");
        $stmt->execute([$namepath, $id]);
        if ($stmt->fetch()) {
            throw new Exception('Namepath đã được sử dụng');
        }
    }
    if ($namepath === '') $namepath = null;

    $stmt = $pdo->prepare("UPDATE users SET full_name = ?, role = ?, namepath = ? WHERE id = ?");
    $stmt->execute([$fullName, $role, $namepath, $id]);
    logAdminAction($admin['id'], 'update_user', $id);

    echo json_encode(['success' => true, 'message' => 'Đã cập nhật người dùng']);
}

function handleAdminStats() {
    global $pdo;
    $stats = [
        'total_users' => (int)$pdo->query("SELECT COUNT(*) c FROM users")->fetch()['c'],
        'pending_users' => (int)$pdo->query("SELECT COUNT(*) c FROM users WHERE status='pending'")->fetch()['c'],
        'approved_users' => (int)$pdo->query("SELECT COUNT(*) c FROM users WHERE status='approved'")->fetch()['c'],
        'banned_users' => (int)$pdo->query("SELECT COUNT(*) c FROM users WHERE status='banned'")->fetch()['c'],
        'total_achievements' => (int)$pdo->query("SELECT COUNT(*) c FROM achievements")->fetch()['c'],
    ];
    echo json_encode(['success' => true, 'data' => $stats]);
}

function handleAdminLog() {
    global $pdo;
    $stmt = $pdo->query("SELECT l.*, a.username as admin_username, t.username as target_username
        FROM admin_actions_log l
        JOIN users a ON a.id = l.admin_id
        LEFT JOIN users t ON t.id = l.target_user_id
        ORDER BY l.created_at DESC LIMIT 100");
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
}

// ---- Thông báo trang chủ (admin quản lý) ----

function handleAdminCreateAnnouncement() {
    global $pdo;
    $admin = currentUser();
    $data = jsonInput();
    $title = trim($data['title'] ?? '');
    $body = trim($data['body'] ?? '');

    if ($title === '' || $body === '') {
        throw new Exception('Vui lòng nhập đầy đủ tiêu đề và nội dung');
    }

    $stmt = $pdo->prepare("INSERT INTO announcements (title, body, created_by) VALUES (?, ?, ?)");
    $stmt->execute([$title, $body, $admin['id']]);
    logAdminAction($admin['id'], 'create_announcement', null, $title);

    echo json_encode(['success' => true, 'message' => 'Đã đăng thông báo']);
}

function handleAdminListAnnouncements() {
    global $pdo;
    $stmt = $pdo->query("SELECT a.id, a.title, a.body, a.created_at, u.full_name as author_name
        FROM announcements a JOIN users u ON u.id = a.created_by
        ORDER BY a.created_at DESC");
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
}

function handleAdminDeleteAnnouncement() {
    global $pdo;
    $admin = currentUser();
    $data = jsonInput();
    $id = (int)($data['id'] ?? 0);
    if (!$id) throw new Exception('ID không hợp lệ');

    $stmt = $pdo->prepare("SELECT title FROM announcements WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) throw new Exception('Không tìm thấy thông báo');

    $stmt = $pdo->prepare("DELETE FROM announcements WHERE id = ?");
    $stmt->execute([$id]);
    logAdminAction($admin['id'], 'delete_announcement', null, $row['title']);

    echo json_encode(['success' => true, 'message' => 'Đã xóa thông báo']);
}

// ---- Hòm thư người dùng (admin gửi) ----

function handleAdminSendNotification() {
    global $pdo;
    $admin = currentUser();
    $data = jsonInput();
    $title = trim($data['title'] ?? '');
    $body = trim($data['body'] ?? '');
    $target = $data['target'] ?? '';

    if ($title === '' || $body === '') {
        throw new Exception('Vui lòng nhập đầy đủ tiêu đề và nội dung');
    }
    if ($target === '') {
        throw new Exception('Vui lòng chọn người nhận');
    }

    if ($target === 'all') {
        $ids = $pdo->query("SELECT id FROM users WHERE status = 'approved'")->fetchAll(PDO::FETCH_COLUMN);
        if (!$ids) throw new Exception('Chưa có người dùng nào để gửi');

        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, body, created_by) VALUES (?, ?, ?, ?)");
        $pdo->beginTransaction();
        foreach ($ids as $uid) {
            $stmt->execute([$uid, $title, $body, $admin['id']]);
        }
        $pdo->commit();

        logAdminAction($admin['id'], 'send_notification', null, "Gửi tất cả (" . count($ids) . " người): $title");
        echo json_encode(['success' => true, 'message' => 'Đã gửi tới ' . count($ids) . ' người dùng']);
        return;
    }

    $userId = (int)$target;
    $target_user = targetUserOrFail($pdo, $userId);

    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, body, created_by) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $title, $body, $admin['id']]);
    logAdminAction($admin['id'], 'send_notification', $userId, $title);

    echo json_encode(['success' => true, 'message' => 'Đã gửi tới ' . $target_user['username']]);
}
