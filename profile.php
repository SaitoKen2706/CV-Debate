<?php
require_once 'config.php';
$namepath = strtolower(trim($_GET['namepath'] ?? ''));

$stmt = $pdo->prepare("SELECT id, full_name, namepath, bio, avatar_url, facebook_url, instagram_url
    FROM users WHERE namepath = ? AND status = 'approved'");
$stmt->execute([$namepath]);
$profile = $stmt->fetch();

if (!$profile) {
    http_response_code(404);
    ?>
    <!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8">
    <title>Không tìm thấy - Debate Achievements VN</title>
    <link rel="stylesheet" href="/style.css"></head>
    <body><div class="container"><div class="hero">
        <h1>404 — Không tìm thấy trang này</h1>
        <p><a href="/">Quay về trang chủ</a></p>
    </div></div></body></html>
    <?php
    exit;
}

$viewer = currentUser();
$isOwner = $viewer && $viewer['id'] == $profile['id'];
$initial = function_exists('mb_strtoupper')
    ? mb_strtoupper(mb_substr($profile['full_name'], 0, 1))
    : strtoupper(substr($profile['full_name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($profile['full_name']) ?> — Debate Achievements VN</title>
<meta name="description" content="Thành tích tranh biện của <?= htmlspecialchars($profile['full_name']) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,wght@0,500;0,600;1,500&family=Space+Grotesk:wght@500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<div class="container">
    <div class="navbar">
        <a href="/" class="brand">Debate Achievements</a>
        <div class="nav-links" id="navLinks"></div>
    </div>

    <div class="profile-header">
        <?php if ($profile['avatar_url']): ?>
            <img class="avatar" src="<?= htmlspecialchars($profile['avatar_url']) ?>" alt="">
        <?php else: ?>
            <div class="avatar"><?= htmlspecialchars($initial) ?></div>
        <?php endif; ?>
        <div>
            <h1><?= htmlspecialchars($profile['full_name']) ?></h1>
            <div class="path">/<?= htmlspecialchars($profile['namepath']) ?></div>
            <?php if ($profile['bio']): ?><div class="bio"><?= htmlspecialchars($profile['bio']) ?></div><?php endif; ?>
            <div class="socials">
                <?php if ($profile['facebook_url']): ?><a href="<?= htmlspecialchars($profile['facebook_url']) ?>" target="_blank"><i class="fab fa-facebook"></i></a><?php endif; ?>
                <?php if ($profile['instagram_url']): ?><a href="<?= htmlspecialchars($profile['instagram_url']) ?>" target="_blank"><i class="fab fa-instagram"></i></a><?php endif; ?>
            </div>
        </div>
        <?php if ($isOwner): ?>
            <a class="btn-primary edit-link" href="/dashboard.php" style="text-decoration:none; display:inline-block; width:auto;">
                <i class="fas fa-pen"></i> Chỉnh sửa hồ sơ
            </a>
        <?php endif; ?>
    </div>

    <div class="section">
        <h2>Bảng trình bày</h2>
        <div class="achievements-display">
            <div class="achievement-section">
                <h3>Adjudicator:</h3>
                <ul id="pubAdjuFormattedList" class="achievement-list"></ul>
            </div>
            <div class="achievement-section">
                <h3>Debater:</h3>
                <ul id="pubDebaterFormattedList" class="achievement-list"></ul>
            </div>
        </div>
    </div>

    <div class="section">
        <h2>Bảng chi tiết thành tích</h2>
        <div class="achievements-display">
            <div class="achievement-section">
                <h3>Adjudicator:</h3>
                <div id="pubAdjuDetailList" class="detail-list"></div>
            </div>
            <div class="achievement-section">
                <h3>Debater:</h3>
                <div id="pubDebaterDetailList" class="detail-list"></div>
            </div>
        </div>
    </div>
</div>

<script src="/assets/app.js"></script>
<script>
async function loadProfileAchievements() {
    const res = await apiCall('get_public&namepath=<?= urlencode($profile['namepath']) ?>');
    if (res.success) renderAchievements(res.data, 'pub');
}

renderSharedNav('navLinks');
loadProfileAchievements();
</script>
</body>
</html>
