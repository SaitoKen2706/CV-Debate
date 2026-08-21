<?php
require_once 'config.php';
$user = currentUser();
if (!$user) {
    header('Location: login.html');
    exit;
}
$unread = unreadNotificationCount($user['id']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Bảng điều khiển - Debate Achievements VN</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,wght@0,500;0,600;1,500&family=Space+Grotesk:wght@500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<div class="container">
    <div class="navbar">
        <a href="/" class="brand">Debate Achievements</a>
        <div class="nav-links">
            <a href="dashboard.php#inbox" class="mail-link" title="Hòm thư"><i class="fas fa-envelope"></i><?php if ($unread > 0): ?><span class="mail-badge"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?></a>
            <?php if ($user['status'] === 'approved' && $user['namepath']): ?>
                <a href="/<?= htmlspecialchars($user['namepath']) ?>" target="_blank">Xem trang công khai</a>
            <?php endif; ?>
            <?php if ($user['role'] === 'admin'): ?>
                <a href="admin.php">Quản trị</a>
            <?php endif; ?>
            <button id="logoutBtn">Đăng xuất</button>
        </div>
    </div>

    <?php if ($user['status'] === 'pending'): ?>
        <div class="status-banner">
            <i class="fas fa-hourglass-half"></i>
            Tài khoản của bạn đang chờ quản trị viên duyệt. Vui lòng quay lại sau.
        </div>
    <?php elseif ($user['status'] === 'rejected'): ?>
        <div class="status-banner danger">
            <i class="fas fa-times-circle"></i>
            Đăng ký của bạn đã bị từ chối<?= !empty($user['reject_reason']) ? ': ' . htmlspecialchars($user['reject_reason']) : '' ?>.
        </div>
    <?php elseif ($user['status'] === 'banned'): ?>
        <div class="status-banner danger">
            <i class="fas fa-ban"></i> Tài khoản của bạn đã bị khóa.
        </div>
    <?php elseif (!$user['namepath']): ?>
        <div class="namepath-setup">
            <h2>Chọn đường dẫn trang của bạn</h2>
            <p style="color:#6b7280; font-size:14px; margin:10px 0;">
                Đây sẽ là địa chỉ công khai để chia sẻ thành tích tranh biện của bạn.
            </p>
            <div class="form-group">
                <label>Namepath</label>
                <input type="text" id="namepathInput" placeholder="vd: nguyenvana">
                <div class="preview" id="namepathPreview"></div>
            </div>
            <button class="btn-primary" id="saveNamepathBtn"><i class="fas fa-check"></i> Xác nhận</button>
        </div>
    <?php else: ?>
        <div class="tabs">
            <button class="tab-btn active" data-tab="myAchievements"><i class="fas fa-trophy"></i> Thành tích của tôi</button>
            <button class="tab-btn" data-tab="myInbox"><i class="fas fa-envelope"></i> Hòm thư<?php if ($unread > 0): ?> <span class="tab-count"><?= $unread ?></span><?php endif; ?></button>
            <button class="tab-btn" data-tab="myProfile"><i class="fas fa-id-card"></i> Hồ sơ</button>
            <button class="tab-btn" data-tab="mySecurity"><i class="fas fa-lock"></i> Bảo mật</button>
        </div>

        <div class="content">
            <!-- TAB: Thành tích -->
            <div id="myAchievementsContent" class="tab-content active">
                <div class="admin-panel">
                    <h2>Quản lý thành tích</h2>
                    <div class="form-box">
                        <input type="hidden" id="achId">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Loại</label>
                                <select id="type">
                                    <option value="debater">Debater</option>
                                    <option value="adjudicator">Adjudicator</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Format</label>
                                <select id="format">
                                    <option value="WSDC">WSDC</option>
                                    <option value="BP">BP</option>
                                    <option value="AP">AP</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Tên giải đấu</label>
                                <input type="text" id="tournamentName">
                            </div>
                            <div class="form-group">
                                <label>Năm</label>
                                <input type="text" id="year">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Số đội/người tham gia</label>
                                <input type="text" id="teams">
                            </div>
                            <div class="form-group">
                                <label>Vòng sâu nhất</label>
                                <input type="text" id="deepestRound" placeholder="quarter / semi / final / champion">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Xếp hạng breaking</label>
                                <input type="text" id="breakRank" placeholder="vd: 2">
                            </div>
                            <div class="form-group">
                                <label>Giải Speaker</label>
                                <input type="text" id="speakerAward">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Số vòng làm Chair</label>
                                <input type="text" id="chairRounds">
                            </div>
                            <div class="form-group">
                                <label>Số vòng làm Adjudicator</label>
                                <input type="text" id="adjuRounds">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Giải Adjudicator</label>
                            <input type="text" id="topAdjuAward">
                        </div>
                        <div class="form-group">
                            <label>Link Tab</label>
                            <input type="text" id="tabLink" placeholder="https://...">
                        </div>
                        <div class="form-actions">
                            <button class="btn-primary" id="saveAchBtn"><i class="fas fa-save"></i> Lưu</button>
                            <button class="btn-secondary" id="cancelAchBtn" style="display:none;">Hủy</button>
                        </div>
                    </div>

                    <h3 style="margin-top:24px;">Debater</h3>
                    <div id="myDebaterDetailList" class="detail-list admin-list"></div>
                    <h3 style="margin-top:24px;">Adjudicator</h3>
                    <div id="myAdjuDetailList" class="detail-list admin-list"></div>
                </div>
            </div>

            <!-- TAB: Hòm thư -->
            <div id="myInboxContent" class="tab-content">
                <div class="section-head"><h2>Hòm thư</h2></div>
                <div id="inboxList" class="inbox-list"><p class="empty">Đang tải...</p></div>
            </div>

            <!-- TAB: Hồ sơ -->
            <div id="myProfileContent" class="tab-content">
                <div class="login-box" style="max-width:520px;">
                    <h2>Hồ sơ công khai</h2>
                    <p style="font-size:13px;color:#6b7280;margin-bottom:10px;">
                        Trang công khai: <a href="/<?= htmlspecialchars($user['namepath']) ?>" target="_blank">/<?= htmlspecialchars($user['namepath']) ?></a>
                    </p>
                    <div class="form-group"><label>Họ và tên</label><input type="text" id="pFullName"></div>
                    <div class="form-group"><label>Giới thiệu ngắn</label><input type="text" id="pBio"></div>
                    <div class="form-group"><label>Link ảnh đại diện (URL)</label><input type="text" id="pAvatar" placeholder="https://..."></div>
                    <div class="form-group"><label>Facebook</label><input type="text" id="pFacebook" placeholder="https://facebook.com/..."></div>
                    <div class="form-group"><label>Instagram</label><input type="text" id="pInstagram" placeholder="https://instagram.com/..."></div>
                    <div class="form-group"><label>Đổi namepath</label>
                        <input type="text" id="pNamepath" value="<?= htmlspecialchars($user['namepath']) ?>">
                        <div class="preview" id="pNamepathPreview"></div>
                    </div>
                    <button class="btn-primary" id="saveProfileBtn"><i class="fas fa-save"></i> Lưu hồ sơ</button>
                </div>
            </div>

            <!-- TAB: Bảo mật -->
            <div id="mySecurityContent" class="tab-content">
                <div class="login-box" style="max-width:420px;">
                    <h2>Đổi mật khẩu</h2>
                    <div class="form-group"><label>Mật khẩu hiện tại</label><input type="password" id="oldPassword"></div>
                    <div class="form-group"><label>Mật khẩu mới</label><input type="password" id="newPassword"></div>
                    <button class="btn-primary" id="changePasswordBtn"><i class="fas fa-key"></i> Đổi mật khẩu</button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="assets/app.js"></script>
<script>
document.getElementById('logoutBtn').onclick = async () => {
    await apiCall('logout', 'POST');
    location.href = '/';
};

// ---- Namepath ban đầu ----
const namepathInput = document.getElementById('namepathInput');
if (namepathInput) {
    let timer;
    namepathInput.addEventListener('input', () => {
        clearTimeout(timer);
        const val = namepathInput.value.trim().toLowerCase();
        timer = setTimeout(async () => {
            if (!val) { document.getElementById('namepathPreview').textContent = ''; return; }
            const res = await apiCall('check_namepath&namepath=' + encodeURIComponent(val));
            const prev = document.getElementById('namepathPreview');
            if (res.available) { prev.textContent = `✓ /${val} khả dụng`; prev.className = 'preview available'; }
            else { prev.textContent = `✗ ${res.reason || 'Namepath đã có người dùng'}`; prev.className = 'preview taken'; }
        }, 350);
    });
    document.getElementById('saveNamepathBtn').onclick = async () => {
        const val = namepathInput.value.trim().toLowerCase();
        const res = await apiCall('set_namepath', 'POST', { namepath: val });
        if (res.success) { toast(res.message); setTimeout(() => location.reload(), 700); }
        else toast(res.message, true);
    };
}

// ---- Tabs ----
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => activateTab(btn.dataset.tab));
});

function activateTab(tab) {
    const btn = document.querySelector(`.tab-btn[data-tab="${tab}"]`);
    const content = document.getElementById(tab + 'Content');
    if (!btn || !content) return;
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    btn.classList.add('active');
    content.classList.add('active');
    if (tab === 'myInbox') loadInbox();
}

if (location.hash === '#inbox' && document.getElementById('myInboxContent')) {
    activateTab('myInbox');
}

// ---- Hòm thư ----
async function loadInbox() {
    const res = await apiCall('get_my_notifications');
    const el = document.getElementById('inboxList');
    if (!el) return;
    if (!res.success || !res.data.length) {
        el.innerHTML = '<p class="empty">Hòm thư trống. Thông báo từ quản trị viên sẽ hiện ở đây.</p>';
        return;
    }
    el.innerHTML = res.data.map(n => `
        <div class="inbox-item ${n.is_read == 0 ? 'unread' : ''}" data-id="${n.id}">
            <div class="i-top">
                <div class="i-title">${escapeHtml(n.title)}</div>
                <div class="i-date">${fmtDateVN(n.created_at)}</div>
            </div>
            <div class="i-from">Từ: ${escapeHtml(n.sender_name)}</div>
            <div class="i-preview">${escapeHtml(n.body)}</div>
            <div class="i-body">${escapeHtml(n.body)}</div>
        </div>
    `).join('');
    el.querySelectorAll('.inbox-item').forEach(item => {
        item.addEventListener('click', async () => {
            item.classList.toggle('open');
            if (item.classList.contains('unread')) {
                item.classList.remove('unread');
                await apiCall('mark_notification_read', 'POST', { id: parseInt(item.dataset.id) });
                const tabCount = document.querySelector('.tab-btn[data-tab="myInbox"] .tab-count');
                if (tabCount) {
                    const n = parseInt(tabCount.textContent) - 1;
                    if (n > 0) tabCount.textContent = n; else tabCount.remove();
                }
            }
        });
    });
}

// ---- Achievements CRUD ----
async function loadMyAchievements() {
    const res = await apiCall('get_my_achievements');
    if (!res.success) return;
    renderAdminList(res.data.debater, 'myDebaterDetailList');
    renderAdminList(res.data.adjudicator, 'myAdjuDetailList');
}

function renderAdminList(items, elId) {
    const el = document.getElementById(elId);
    if (!el) return;
    if (!items.length) { el.innerHTML = '<p class="empty">Chưa có dữ liệu</p>'; return; }
    el.innerHTML = items.map(a => `
        <div class="detail-card">
            <div class="dr"><span>Giải đấu</span><b>${escapeHtml(a.tournament_name)}</b></div>
            <div class="dr"><span>Năm</span><b>${escapeHtml(a.year)}</b></div>
            <div class="dr"><span>Vòng sâu nhất</span><b>${escapeHtml(a.deepest_round)}</b></div>
            <div class="card-actions">
                <button class="btn-sm edit" data-ach='${JSON.stringify(a).replace(/'/g, "&#39;")}'>Sửa</button>
                <button class="btn-sm delete" data-id="${a.id}">Xóa</button>
            </div>
        </div>
    `).join('');
    el.querySelectorAll('.btn-sm.edit').forEach(b => b.addEventListener('click', () => editAch(JSON.parse(b.dataset.ach))));
    el.querySelectorAll('.btn-sm.delete').forEach(b => b.addEventListener('click', () => deleteAch(parseInt(b.dataset.id))));
}

function editAch(a) {
    document.getElementById('achId').value = a.id;
    document.getElementById('type').value = a.type;
    document.getElementById('format').value = a.format;
    document.getElementById('tournamentName').value = a.tournament_name;
    document.getElementById('year').value = a.year;
    document.getElementById('teams').value = a.teams;
    document.getElementById('deepestRound').value = a.deepest_round;
    document.getElementById('breakRank').value = a.break_rank || '';
    document.getElementById('speakerAward').value = a.speaker_award || '';
    document.getElementById('chairRounds').value = a.chair_rounds || '';
    document.getElementById('adjuRounds').value = a.adju_rounds || '';
    document.getElementById('topAdjuAward').value = a.top_adju_award || '';
    document.getElementById('tabLink').value = a.tab_link;
    document.getElementById('cancelAchBtn').style.display = 'inline-block';
    document.querySelector('[data-tab="myAchievements"]').click();
    window.scrollTo({top:0, behavior:'smooth'});
}

async function deleteAch(id) {
    if (!confirm('Xóa thành tích này?')) return;
    const res = await apiCall('delete', 'POST', { id });
    if (res.success) { toast(res.message); loadMyAchievements(); } else toast(res.message, true);
}

const saveAchBtn = document.getElementById('saveAchBtn');
if (saveAchBtn) saveAchBtn.onclick = async () => {
    const id = document.getElementById('achId').value;
    const payload = {
        type: document.getElementById('type').value,
        format: document.getElementById('format').value,
        tournamentName: document.getElementById('tournamentName').value,
        year: document.getElementById('year').value,
        teams: document.getElementById('teams').value,
        deepestRound: document.getElementById('deepestRound').value,
        breakRank: document.getElementById('breakRank').value,
        speakerAward: document.getElementById('speakerAward').value,
        chairRounds: document.getElementById('chairRounds').value,
        adjuRounds: document.getElementById('adjuRounds').value,
        topAdjuAward: document.getElementById('topAdjuAward').value,
        tabLink: document.getElementById('tabLink').value,
    };
    const res = id
        ? await apiCall('update', 'POST', { id, ...payload })
        : await apiCall('create', 'POST', payload);
    if (res.success) {
        toast(res.message);
        resetAchForm();
        loadMyAchievements();
    } else toast(res.message, true);
};

function resetAchForm() {
    document.getElementById('achId').value = '';
    ['tournamentName','year','teams','deepestRound','breakRank','speakerAward','chairRounds','adjuRounds','topAdjuAward','tabLink']
        .forEach(id => document.getElementById(id).value = '');
    document.getElementById('cancelAchBtn').style.display = 'none';
}
const cancelBtn = document.getElementById('cancelAchBtn');
if (cancelBtn) cancelBtn.onclick = resetAchForm;

// ---- Profile ----
async function loadProfileForm() {
    const res = await apiCall('check_auth');
    if (!res.success || !res.isLoggedIn) return;
    const u = res.user;
    if (document.getElementById('pFullName')) {
        document.getElementById('pFullName').value = u.full_name || '';
        document.getElementById('pBio').value = u.bio || '';
        document.getElementById('pAvatar').value = u.avatar_url || '';
        document.getElementById('pFacebook').value = u.facebook_url || '';
        document.getElementById('pInstagram').value = u.instagram_url || '';
    }
}

const saveProfileBtn = document.getElementById('saveProfileBtn');
if (saveProfileBtn) saveProfileBtn.onclick = async () => {
    const res = await apiCall('update_profile', 'POST', {
        fullName: document.getElementById('pFullName').value,
        bio: document.getElementById('pBio').value,
        avatarUrl: document.getElementById('pAvatar').value,
        facebookUrl: document.getElementById('pFacebook').value,
        instagramUrl: document.getElementById('pInstagram').value,
    });
    if (res.success) toast(res.message); else toast(res.message, true);
};

const pNamepath = document.getElementById('pNamepath');
if (pNamepath) {
    let t2;
    const originalNamepath = pNamepath.value;
    pNamepath.addEventListener('input', () => {
        clearTimeout(t2);
        t2 = setTimeout(async () => {
            const val = pNamepath.value.trim().toLowerCase();
            const res = await apiCall('check_namepath&namepath=' + encodeURIComponent(val));
            const prev = document.getElementById('pNamepathPreview');
            if (res.available) { prev.textContent = `✓ /${val} khả dụng`; prev.className='preview available'; }
            else { prev.textContent = `✗ ${res.reason || 'Đã có người dùng'}`; prev.className='preview taken'; }
        }, 350);
    });
    pNamepath.addEventListener('change', async () => {
        const val = pNamepath.value.trim().toLowerCase();
        if (val === originalNamepath) return;
        const res = await apiCall('set_namepath', 'POST', { namepath: val });
        if (res.success) toast('Đã đổi namepath — hãy cập nhật lại link đã chia sẻ trước đó!');
        else toast(res.message, true);
    });
}

// ---- Security ----
const changePasswordBtn = document.getElementById('changePasswordBtn');
if (changePasswordBtn) changePasswordBtn.onclick = async () => {
    const res = await apiCall('change_password', 'POST', {
        oldPassword: document.getElementById('oldPassword').value,
        newPassword: document.getElementById('newPassword').value,
    });
    if (res.success) { toast(res.message); document.getElementById('oldPassword').value=''; document.getElementById('newPassword').value=''; }
    else toast(res.message, true);
};

if (document.getElementById('myDebaterDetailList')) {
    loadMyAchievements();
    loadProfileForm();
}
</script>
</body>
</html>
