// assets/app.js - Hàm dùng chung cho toàn bộ nền tảng

async function apiCall(action, method = 'GET', body = null) {
    const opts = {
        method,
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin'
    };
    if (body) opts.body = JSON.stringify(body);

    const res = await fetch(`/api.php?action=${action}`, opts);
    let data;
    try {
        data = await res.json();
    } catch (e) {
        data = { success: false, message: 'Lỗi không xác định từ máy chủ' };
    }
    return data;
}

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function toast(msg, isError = false) {
    let el = document.getElementById('appToast');
    if (!el) {
        el = document.createElement('div');
        el.id = 'appToast';
        document.body.appendChild(el);
    }
    el.textContent = msg;
    el.className = 'app-toast' + (isError ? ' error' : '') + ' show';
    clearTimeout(el._timer);
    el._timer = setTimeout(() => el.classList.remove('show'), 3500);
}

function ordinal(rank) {
    if (!rank) return '';
    const n = parseInt(rank, 10);
    if (isNaN(n)) return rank;
    const s = ['th', 'st', 'nd', 'rd'];
    const v = n % 100;
    return n + (s[(v - 20) % 10] || s[v] || s[0]);
}

function translateRound(round) {
    if (!round) return '';
    const map = {
        'quarter': 'Quarterfinal', 'semi': 'Semifinal', 'final': 'Final',
        'champion': 'Champion', 'runner up': 'Runner-up', 'pre semi': 'Pre-Semifinal'
    };
    const key = round.trim().toLowerCase();
    return map[key] || round;
}

// Render 2 khối: "Bảng trình bày" (formatted) và "Bảng chi tiết" cho 1 bộ dữ liệu debater/adjudicator
function renderAchievements(data, prefix) {
    const debaterFormatted = document.getElementById(prefix + 'DebaterFormattedList');
    const adjuFormatted = document.getElementById(prefix + 'AdjuFormattedList');
    const debaterDetail = document.getElementById(prefix + 'DebaterDetailList');
    const adjuDetail = document.getElementById(prefix + 'AdjuDetailList');

    if (debaterFormatted) debaterFormatted.innerHTML = data.debater.map(formatLine).join('') || emptyLine();
    if (adjuFormatted) adjuFormatted.innerHTML = data.adjudicator.map(formatLine).join('') || emptyLine();
    if (debaterDetail) debaterDetail.innerHTML = data.debater.map(a => detailCard(a)).join('') || emptyCard();
    if (adjuDetail) adjuDetail.innerHTML = data.adjudicator.map(a => detailCard(a)).join('') || emptyCard();
}

function emptyLine() { return '<li class="empty">Chưa có dữ liệu</li>'; }
function emptyCard() { return '<p class="empty">Chưa có dữ liệu</p>'; }

function formatLine(a) {
    const round = translateRound(a.deepest_round);
    const rank = a.break_rank ? `, breaking ${ordinal(a.break_rank)}` : '';
    const award = a.speaker_award || a.top_adju_award;
    const awardTxt = award ? ` — ${escapeHtml(award)}` : '';
    return `<li><a href="${escapeHtml(a.tab_link)}" target="_blank" rel="noopener">
        ${escapeHtml(a.tournament_name)} ${escapeHtml(a.year)} (${escapeHtml(a.format)})</a>:
        ${escapeHtml(a.teams)} teams, ${escapeHtml(round)}${rank}${awardTxt}</li>`;
}

function detailCard(a) {
    const rows = [];
    rows.push(['Giải đấu', a.tournament_name]);
    rows.push(['Năm', a.year]);
    rows.push(['Format', a.format]);
    rows.push(['Số đội/số người', a.teams]);
    rows.push(['Vòng sâu nhất', translateRound(a.deepest_round)]);
    if (a.break_rank) rows.push(['Xếp hạng breaking', ordinal(a.break_rank)]);
    if (a.speaker_award) rows.push(['Giải speaker', a.speaker_award]);
    if (a.chair_rounds) rows.push(['Số vòng làm Chair', a.chair_rounds]);
    if (a.adju_rounds) rows.push(['Số vòng làm Adjudicator', a.adju_rounds]);
    if (a.top_adju_award) rows.push(['Giải Adjudicator', a.top_adju_award]);

    const rowsHtml = rows.map(([k, v]) => `<div class="dr"><span>${escapeHtml(k)}</span><b>${escapeHtml(v)}</b></div>`).join('');
    return `<div class="detail-card" data-id="${a.id}">
        ${rowsHtml}
        <a class="tab-link" href="${escapeHtml(a.tab_link)}" target="_blank" rel="noopener"><i class="fas fa-link"></i> Xem Tab</a>
    </div>`;
}

// ---- Nav dùng chung: gọi trên mọi trang có #navLinks (index.html, profile.php) ----
async function renderSharedNav(elId) {
    const el = document.getElementById(elId);
    if (!el) return;
    const res = await apiCall('check_auth');
    if (res.isLoggedIn) {
        const u = res.user;
        const unread = res.unreadCount || 0;
        let html = `<a href="/dashboard.php#inbox" class="mail-link" title="Hòm thư"><i class="fas fa-envelope"></i>${unread > 0 ? `<span class="mail-badge">${unread > 9 ? '9+' : unread}</span>` : ''}</a>`;
        html += `<a href="/dashboard.php">Bảng điều khiển</a>`;
        if (u.role === 'admin') html += `<a href="/admin.php">Quản trị</a>`;
        html += `<button id="navLogoutBtn">Đăng xuất</button>`;
        el.innerHTML = html;
        document.getElementById('navLogoutBtn').onclick = async () => {
            await apiCall('logout', 'POST');
            location.reload();
        };
    } else {
        el.innerHTML = `<a href="/login.html">Đăng nhập</a><a href="/register.html" class="primary">Đăng ký</a>`;
    }
    return res;
}

function fmtDateVN(d) {
    if (!d) return '';
    return new Date(d.replace(' ', 'T')).toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}
