<?php
require_once 'config.php';
$user = currentUser();
if (!$user) { header('Location: login.html'); exit; }
if ($user['role'] !== 'admin') { header('Location: dashboard.php'); exit; }
$unread = unreadNotificationCount($user['id']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Quản trị - Debate Achievements VN</title>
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
            <a href="dashboard.php">Bảng của tôi</a>
            <button id="logoutBtn">Đăng xuất</button>
        </div>
    </div>

    <div class="stats-grid" id="statsGrid"></div>

    <div class="admin-tabs">
        <button class="active" data-tab="pending"><i class="fas fa-hourglass-half"></i> Chờ duyệt</button>
        <button data-tab="all"><i class="fas fa-users"></i> Tất cả người dùng</button>
        <button data-tab="announcements"><i class="fas fa-bullhorn"></i> Thông báo trang chủ</button>
        <button data-tab="mailbox"><i class="fas fa-envelope"></i> Hòm thư người dùng</button>
        <button data-tab="log"><i class="fas fa-list"></i> Nhật ký</button>
    </div>

    <div id="pendingPanel" class="admin-panel-view">
        <div class="admin-table-wrap">
            <table class="admin-table" id="pendingTable">
                <thead><tr><th>Tên</th><th>Username</th><th>Email</th><th>Ngày đăng ký</th><th>Hành động</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <div id="allPanel" class="admin-panel-view" style="display:none;">
        <div class="search-box" style="margin:0 0 16px;max-width:320px;">
            <input type="text" id="userSearch" placeholder="Tìm theo tên/username...">
            <select id="statusFilter" style="padding:10px;border-radius:8px;border:2px solid #e5e7eb;">
                <option value="">Tất cả</option>
                <option value="pending">Chờ duyệt</option>
                <option value="approved">Đã duyệt</option>
                <option value="rejected">Từ chối</option>
                <option value="banned">Bị khóa</option>
            </select>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table" id="allTable">
                <thead><tr><th>Tên</th><th>Namepath</th><th>Vai trò</th><th>Trạng thái</th><th>Thành tích</th><th>Hành động</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <div id="announcementsPanel" class="admin-panel-view" style="display:none;">
        <div class="form-box">
            <h2 style="margin-bottom:14px;">Đăng thông báo mới</h2>
            <div class="form-group"><label>Tiêu đề</label><input type="text" id="annTitle"></div>
            <div class="form-group"><label>Nội dung</label><textarea id="annBody"></textarea></div>
            <button class="btn-primary" id="postAnnBtn" style="width:auto;"><i class="fas fa-bullhorn"></i> Đăng thông báo</button>
        </div>
        <div id="annList"></div>
    </div>

    <div id="mailboxPanel" class="admin-panel-view" style="display:none;">
        <div class="form-box">
            <h2 style="margin-bottom:14px;">Gửi tin nhắn tới người dùng</h2>
            <div class="form-group">
                <label>Người nhận</label>
                <select id="notifTarget">
                    <option value="all">Tất cả người dùng đã duyệt</option>
                </select>
            </div>
            <div class="form-group"><label>Tiêu đề</label><input type="text" id="notifTitle"></div>
            <div class="form-group"><label>Nội dung</label><textarea id="notifBody"></textarea></div>
            <button class="btn-primary" id="sendNotifBtn" style="width:auto;"><i class="fas fa-paper-plane"></i> Gửi</button>
        </div>
        <p class="empty">Xem lịch sử các tin đã gửi ở tab "Nhật ký".</p>
    </div>

    <div id="logPanel" class="admin-panel-view" style="display:none;">
        <div class="admin-table-wrap">
            <table class="admin-table" id="logTable">
                <thead><tr><th>Thời gian</th><th>Admin</th><th>Hành động</th><th>Đối tượng</th><th>Chi tiết</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal sửa người dùng -->
<div id="editUserModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.4); align-items:center; justify-content:center; z-index:998;">
    <div class="login-box" style="max-width:420px; width:90%;">
        <h2>Chỉnh sửa người dùng</h2>
        <input type="hidden" id="editUserId">
        <div class="form-group"><label>Họ tên</label><input type="text" id="editFullName"></div>
        <div class="form-group"><label>Namepath</label><input type="text" id="editNamepath"></div>
        <div class="form-group"><label>Vai trò</label>
            <select id="editRole"><option value="user">Người dùng</option><option value="admin">Quản trị viên</option></select>
        </div>
        <div class="form-actions">
            <button class="btn-primary" id="saveUserBtn">Lưu</button>
            <button class="btn-secondary" id="closeModalBtn">Đóng</button>
        </div>
    </div>
</div>

<script src="assets/app.js"></script>
<script>
document.getElementById('logoutBtn').onclick = async () => { await apiCall('logout', 'POST'); location.href = '/'; };

document.querySelectorAll('.admin-tabs button').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.admin-tabs button').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.admin-panel-view').forEach(p => p.style.display = 'none');
        btn.classList.add('active');
        document.getElementById(btn.dataset.tab + 'Panel').style.display = 'block';
        if (btn.dataset.tab === 'all') loadAllUsers();
        if (btn.dataset.tab === 'log') loadLog();
        if (btn.dataset.tab === 'announcements') loadAnnouncementsAdmin();
        if (btn.dataset.tab === 'mailbox') loadNotifTargets();
    });
});

async function loadStats() {
    const res = await apiCall('admin_stats');
    if (!res.success) return;
    const s = res.data;
    document.getElementById('statsGrid').innerHTML = `
        <div class="stat-card"><div class="num">${s.total_users}</div><div class="label">Tổng người dùng</div></div>
        <div class="stat-card"><div class="num">${s.pending_users}</div><div class="label">Chờ duyệt</div></div>
        <div class="stat-card"><div class="num">${s.approved_users}</div><div class="label">Đã duyệt</div></div>
        <div class="stat-card"><div class="num">${s.banned_users}</div><div class="label">Bị khóa</div></div>
        <div class="stat-card"><div class="num">${s.total_achievements}</div><div class="label">Tổng thành tích</div></div>
    `;
}

function fmtDate(d) {
    if (!d) return '';
    return new Date(d.replace(' ', 'T')).toLocaleDateString('vi-VN');
}

async function loadPending() {
    const res = await apiCall('admin_list_users&status=pending');
    if (!res.success) return;
    const tbody = document.querySelector('#pendingTable tbody');
    if (!res.data.length) { tbody.innerHTML = '<tr><td colspan="5" class="empty">Không có tài khoản nào đang chờ</td></tr>'; return; }
    tbody.innerHTML = res.data.map(u => `
        <tr>
            <td>${escapeHtml(u.full_name)}</td>
            <td>${escapeHtml(u.username)}</td>
            <td>${escapeHtml(u.email)}</td>
            <td>${fmtDate(u.created_at)}</td>
            <td>
                <button class="btn-sm approve" data-id="${u.id}" data-act="approve">Duyệt</button>
                <button class="btn-sm reject" data-id="${u.id}" data-act="reject">Từ chối</button>
            </td>
        </tr>
    `).join('');
    tbody.querySelectorAll('button').forEach(b => b.addEventListener('click', () => handlePendingAction(b.dataset.id, b.dataset.act)));
}

async function handlePendingAction(id, act) {
    if (act === 'reject') {
        const reason = prompt('Lý do từ chối (không bắt buộc):') || '';
        const res = await apiCall('admin_reject', 'POST', { id: parseInt(id), reason });
        if (res.success) { toast(res.message); loadPending(); loadStats(); } else toast(res.message, true);
        return;
    }
    const res = await apiCall('admin_approve', 'POST', { id: parseInt(id) });
    if (res.success) { toast(res.message); loadPending(); loadStats(); } else toast(res.message, true);
}

function statusBadge(s) {
    const labels = { pending: 'Chờ duyệt', approved: 'Đã duyệt', rejected: 'Từ chối', banned: 'Bị khóa' };
    return `<span class="badge ${s}">${labels[s] || s}</span>`;
}

let allUsersCache = [];
async function loadAllUsers() {
    const status = document.getElementById('statusFilter').value;
    const res = await apiCall('admin_list_users' + (status ? `&status=${status}` : ''));
    if (!res.success) return;
    allUsersCache = res.data;
    renderAllUsers();
}

function renderAllUsers() {
    const q = document.getElementById('userSearch').value.trim().toLowerCase();
    const list = allUsersCache.filter(u =>
        !q || u.full_name.toLowerCase().includes(q) || u.username.toLowerCase().includes(q));

    const tbody = document.querySelector('#allTable tbody');
    if (!list.length) { tbody.innerHTML = '<tr><td colspan="6" class="empty">Không có dữ liệu</td></tr>'; return; }

    tbody.innerHTML = list.map(u => `
        <tr>
            <td>${escapeHtml(u.full_name)}<br><small style="color:#9ca3af;">${escapeHtml(u.username)}</small></td>
            <td>${u.namepath ? '/' + escapeHtml(u.namepath) : '<span class="empty">chưa đặt</span>'}</td>
            <td>${u.role === 'admin' ? '<span class="badge admin">Admin</span>' : 'Người dùng'}</td>
            <td>${statusBadge(u.status)}</td>
            <td>${u.achievement_count}</td>
            <td>
                <button class="btn-sm edit" data-id="${u.id}" data-act="edit">Sửa</button>
                ${u.status === 'banned'
                    ? `<button class="btn-sm approve" data-id="${u.id}" data-act="unban">Mở khóa</button>`
                    : `<button class="btn-sm ban" data-id="${u.id}" data-act="ban">Khóa</button>`}
                <button class="btn-sm delete" data-id="${u.id}" data-act="delete">Xóa</button>
            </td>
        </tr>
    `).join('');

    tbody.querySelectorAll('button').forEach(b => b.addEventListener('click', () => handleUserAction(b.dataset.id, b.dataset.act)));
}

document.getElementById('userSearch').addEventListener('input', renderAllUsers);
document.getElementById('statusFilter').addEventListener('change', loadAllUsers);

async function handleUserAction(id, act) {
    id = parseInt(id);
    if (act === 'edit') {
        const u = allUsersCache.find(x => x.id === id);
        document.getElementById('editUserId').value = u.id;
        document.getElementById('editFullName').value = u.full_name;
        document.getElementById('editNamepath').value = u.namepath || '';
        document.getElementById('editRole').value = u.role;
        document.getElementById('editUserModal').style.display = 'flex';
        return;
    }
    if (act === 'delete') {
        if (!confirm('Xóa vĩnh viễn tài khoản này (kèm toàn bộ thành tích)?')) return;
        const res = await apiCall('admin_delete_user', 'POST', { id });
        if (res.success) { toast(res.message); loadAllUsers(); loadStats(); } else toast(res.message, true);
        return;
    }
    const actionName = act === 'ban' ? 'admin_ban' : 'admin_unban';
    const res = await apiCall(actionName, 'POST', { id });
    if (res.success) { toast(res.message); loadAllUsers(); loadStats(); } else toast(res.message, true);
}

document.getElementById('closeModalBtn').onclick = () => document.getElementById('editUserModal').style.display = 'none';
document.getElementById('saveUserBtn').onclick = async () => {
    const res = await apiCall('admin_update_user', 'POST', {
        id: parseInt(document.getElementById('editUserId').value),
        fullName: document.getElementById('editFullName').value,
        namepath: document.getElementById('editNamepath').value,
        role: document.getElementById('editRole').value,
    });
    if (res.success) {
        toast(res.message);
        document.getElementById('editUserModal').style.display = 'none';
        loadAllUsers();
    } else toast(res.message, true);
};

async function loadLog() {
    const res = await apiCall('admin_log');
    if (!res.success) return;
    const tbody = document.querySelector('#logTable tbody');
    if (!res.data.length) { tbody.innerHTML = '<tr><td colspan="5" class="empty">Chưa có nhật ký</td></tr>'; return; }
    tbody.innerHTML = res.data.map(l => `
        <tr>
            <td>${fmtDate(l.created_at)}</td>
            <td>${escapeHtml(l.admin_username)}</td>
            <td>${escapeHtml(l.action)}</td>
            <td>${l.target_username ? escapeHtml(l.target_username) : ''}</td>
            <td>${escapeHtml(l.details || '')}</td>
        </tr>
    `).join('');
}

// ---- Thông báo trang chủ ----
async function loadAnnouncementsAdmin() {
    const res = await apiCall('admin_list_announcements');
    const el = document.getElementById('annList');
    if (!res.success || !res.data.length) { el.innerHTML = '<p class="empty">Chưa có thông báo nào.</p>'; return; }
    el.innerHTML = res.data.map(a => `
        <div class="announcement-card">
            <div class="a-title">${escapeHtml(a.title)}</div>
            <div class="a-body">${escapeHtml(a.body)}</div>
            <div class="a-meta">${escapeHtml(a.author_name)} · ${fmtDateVN(a.created_at)}</div>
            <div class="a-actions"><button class="btn-sm delete" data-id="${a.id}">Xóa</button></div>
        </div>
    `).join('');
    el.querySelectorAll('.btn-sm.delete').forEach(b => b.addEventListener('click', async () => {
        if (!confirm('Xóa thông báo này?')) return;
        const res2 = await apiCall('admin_delete_announcement', 'POST', { id: parseInt(b.dataset.id) });
        if (res2.success) { toast(res2.message); loadAnnouncementsAdmin(); } else toast(res2.message, true);
    }));
}

document.getElementById('postAnnBtn').onclick = async () => {
    const title = document.getElementById('annTitle').value.trim();
    const body = document.getElementById('annBody').value.trim();
    const res = await apiCall('admin_create_announcement', 'POST', { title, body });
    if (res.success) {
        toast(res.message);
        document.getElementById('annTitle').value = '';
        document.getElementById('annBody').value = '';
        loadAnnouncementsAdmin();
    } else toast(res.message, true);
};

// ---- Hòm thư người dùng ----
async function loadNotifTargets() {
    const res = await apiCall('admin_list_users&status=approved');
    if (!res.success) return;
    const sel = document.getElementById('notifTarget');
    sel.innerHTML = '<option value="all">Tất cả người dùng đã duyệt</option>' +
        res.data.map(u => `<option value="${u.id}">${escapeHtml(u.full_name)} (${escapeHtml(u.username)})</option>`).join('');
}

document.getElementById('sendNotifBtn').onclick = async () => {
    const target = document.getElementById('notifTarget').value;
    const title = document.getElementById('notifTitle').value.trim();
    const body = document.getElementById('notifBody').value.trim();
    const res = await apiCall('admin_send_notification', 'POST', { target, title, body });
    if (res.success) {
        toast(res.message);
        document.getElementById('notifTitle').value = '';
        document.getElementById('notifBody').value = '';
    } else toast(res.message, true);
};

loadStats();
loadPending();
</script>
</body>
</html>
