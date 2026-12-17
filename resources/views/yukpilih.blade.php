<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YukPilih - Sistem Pemungutan Suara</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { margin: 0; background-color: #f4f6f9; color: #333; }
        .hidden { display: none !important; }

        /* Navbar */
        header {
            background-color: #1e293b; color: #fff; padding: 14px 24px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1); position: sticky; top: 0; z-index: 10;
        }
        header h1 { margin: 0; font-size: 20px; }
        .user-info { display: flex; align-items: center; gap: 14px; font-size: 14px; }
        .btn-logout {
            background: #ef4444; color: #fff; border: none; padding: 6px 14px;
            border-radius: 4px; cursor: pointer; font-weight: 600;
        }
        .btn-logout:hover { background: #dc2626; }

        /* Container & Cards */
        .container { max-width: 760px; margin: 32px auto; padding: 0 16px; }
        .auth-box {
            max-width: 400px; margin: 80px auto; background: #fff; padding: 28px;
            border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .auth-box h2 { margin-top: 0; text-align: center; color: #1e293b; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 6px; font-size: 14px; font-weight: 600; }
        .form-group input, .form-group textarea {
            width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 5px; font-size: 14px;
        }
        .btn-primary {
            width: 100%; background: #2563eb; color: #fff; border: none; padding: 10px;
            border-radius: 5px; font-size: 15px; font-weight: 600; cursor: pointer;
        }
        .btn-primary:hover { background: #1d4ed8; }
        .error-msg { color: #dc2626; font-size: 13px; margin-bottom: 12px; text-align: center; }

        /* Poll Card */
        .poll-card {
            background: #fff; border-radius: 8px; padding: 20px; margin-bottom: 20px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.06); position: relative;
        }
        .poll-header { display: flex; justify-content: space-between; align-items: flex-start; }
        .poll-title { margin: 0 0 4px 0; font-size: 18px; color: #0f172a; }
        .poll-meta { font-size: 12px; color: #64748b; margin-bottom: 12px; }
        .poll-desc { font-size: 14px; color: #334155; margin-bottom: 16px; white-space: pre-line; }
        .btn-delete {
            background: transparent; border: none; color: #94a3b8; cursor: pointer; font-size: 18px;
        }
        .btn-delete:hover { color: #ef4444; }

        /* Badges & Countdown */
        .poll-badges { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 6px; align-items: center; }
        .badge {
            display: inline-block; padding: 2px 9px; border-radius: 999px;
            font-size: 11px; font-weight: 600; line-height: 1.5;
        }
        .badge-active { background: #dcfce7; color: #166534; }
        .badge-ended { background: #e2e8f0; color: #475569; }
        .badge-voted { background: #dbeafe; color: #1d4ed8; }
        .poll-countdown { font-weight: 600; }
        .poll-countdown.active { color: #0f766e; }
        .poll-countdown.expired { color: #64748b; }

        /* Filter Bar */
        .filter-bar {
            background: #fff; border-radius: 8px; padding: 12px 16px; margin-bottom: 20px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.06);
            display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between;
        }
        .filter-tabs { display: flex; gap: 6px; flex-wrap: wrap; }
        .filter-tab {
            background: #f1f5f9; color: #475569; border: none; padding: 7px 14px;
            border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; transition: 0.15s;
        }
        .filter-tab:hover { background: #e2e8f0; }
        .filter-tab.active { background: #2563eb; color: #fff; }
        .filter-search {
            flex: 1; min-width: 190px; max-width: 280px;
            padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px;
        }
        .filter-search:focus { outline: none; border-color: #2563eb; }

        /* Division Breakdown Accordion & Table */
        .breakdown-details {
            margin-top: 14px; border-top: 1px solid #e2e8f0; padding-top: 10px;
        }
        .breakdown-details summary {
            cursor: pointer; font-size: 13px; font-weight: 600; color: #2563eb;
            user-select: none; padding: 4px 0;
        }
        .breakdown-details summary:hover { color: #1d4ed8; }
        .breakdown-table-wrap { overflow-x: auto; margin-top: 10px; }
        .breakdown-table {
            width: 100%; border-collapse: collapse; font-size: 12px; color: #334155;
        }
        .breakdown-table th, .breakdown-table td {
            border: 1px solid #e2e8f0; padding: 8px 10px; text-align: left; vertical-align: top;
        }
        .breakdown-table th {
            background: #f8fafc; color: #0f172a; font-weight: 600; white-space: nowrap;
        }
        .status-pill {
            display: inline-block; padding: 2px 7px; border-radius: 4px; font-size: 11px; font-weight: 600;
        }
        .status-win { background: #dcfce7; color: #166534; }
        .status-tie { background: #fef3c7; color: #92400e; }
        .status-empty { background: #f1f5f9; color: #64748b; }

        /* Choices & Result Bars */
        .choice-btn {
            display: block; width: 100%; text-align: left; padding: 10px 14px; margin-bottom: 8px;
            background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px;
            cursor: pointer; font-size: 14px; transition: 0.15s;
        }
        .choice-btn:hover { background: #eff6ff; border-color: #3b82f6; }

        .result-item { margin-bottom: 10px; }
        .result-label { display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 4px; }
        .bar-bg { background: #e2e8f0; height: 10px; border-radius: 5px; overflow: hidden; }
        .bar-fill { background: #2563eb; height: 100%; transition: width 0.3s ease; }

        /* FAB (Floating Action Button) */
        .fab {
            position: fixed; bottom: 28px; right: 28px; width: 56px; height: 56px;
            border-radius: 50%; background: #2563eb; color: #fff; border: none;
            font-size: 28px; box-shadow: 0 4px 12px rgba(37,99,235,0.4); cursor: pointer;
            display: flex; align-items: center; justify-content: center;
        }
        .fab:hover { background: #1d4ed8; }

        /* Modal Dialog */
        .modal-overlay {
            position: fixed; inset: 0; background: rgba(15,23,42,0.5);
            display: flex; align-items: center; justify-content: center; z-index: 50;
        }
        .modal-box {
            background: #fff; width: 100%; max-width: 480px; border-radius: 8px;
            padding: 24px; max-height: 90vh; overflow-y: auto;
        }
        .modal-box h3 { margin-top: 0; }
        .choice-input-row { display: flex; gap: 8px; margin-bottom: 8px; }
        .btn-remove-choice {
            background: #fee2e2; color: #dc2626; border: none; border-radius: 4px;
            padding: 0 10px; cursor: pointer; font-weight: bold;
        }
        .modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; }
        .btn-secondary {
            background: #e2e8f0; color: #334155; border: none; padding: 9px 16px;
            border-radius: 5px; cursor: pointer; font-weight: 600;
        }
    </style>
</head>
<body>

    <!-- 1. HALAMAN MASUK (LOGIN) -->
    <div id="login-view" class="auth-box">
        <h2>YukPilih</h2>
        <div id="login-error" class="error-msg hidden"></div>
        <form id="login-form">
            <div class="form-group">
                <label>Nama Pengguna</label>
                <input type="text" id="login-username" required>
            </div>
            <div class="form-group">
                <label>Kata Sandi</label>
                <input type="password" id="login-password" required>
            </div>
            <button type="submit" class="btn-primary">Masuk</button>
        </form>
    </div>

    <!-- 2. HALAMAN GANTI KATA SANDI -->
    <div id="reset-view" class="auth-box hidden">
        <h2>Ganti Kata Sandi Bawaan</h2>
        <div id="reset-error" class="error-msg hidden"></div>
        <form id="reset-form">
            <div class="form-group">
                <label>Kata Sandi Lama</label>
                <input type="password" id="old-password" required>
            </div>
            <div class="form-group">
                <label>Kata Sandi Baru</label>
                <input type="password" id="new-password" required>
            </div>
            <div class="form-group">
                <label>Konfirmasi Kata Sandi Baru</label>
                <input type="password" id="confirm-password" required>
            </div>
            <button type="submit" class="btn-primary">Simpan Kata Sandi</button>
            <button type="button" class="btn-secondary" style="width: 100%; margin-top: 8px;" onclick="logout()">Keluar</button>
        </form>
    </div>

    <!-- 3. HALAMAN UTAMA JAJAK PENDAPAT -->
    <div id="main-view" class="hidden">
        <header>
            <h1>YukPilih</h1>
            <div class="user-info">
                <span id="nav-username"></span>
                <button class="btn-logout" onclick="logout()">Keluar</button>
            </div>
        </header>

        <div class="container">
            <div class="filter-bar">
                <div class="filter-tabs" role="tablist">
                    <button type="button" class="filter-tab active" data-filter="all" onclick="setFilter('all')">Semua</button>
                    <button type="button" class="filter-tab" data-filter="active" onclick="setFilter('active')">Sedang Berjalan</button>
                    <button type="button" class="filter-tab" data-filter="ended" onclick="setFilter('ended')">Selesai</button>
                </div>
                <input type="text" id="poll-search" class="filter-search" placeholder="Cari judul jajak pendapat..." oninput="handleSearchInput(this.value)">
            </div>
            <div id="poll-list"></div>
        </div>

        <!-- FAB Khusus Admin -->
        <button id="fab-create" class="fab hidden" onclick="openCreateModal()" title="Buat Jajak Pendapat">+</button>
    </div>

    <!-- 4. DIALOG PEMBUATAN JAJAK PENDAPAT -->
    <div id="create-modal" class="modal-overlay hidden">
        <div class="modal-box">
            <h3>Buat Jajak Pendapat Baru</h3>
            <div id="create-error" class="error-msg hidden"></div>
            <form id="create-form">
                <div class="form-group">
                    <label>Judul</label>
                    <input type="text" id="poll-title" required>
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea id="poll-desc" rows="3" required></textarea>
                </div>
                <div class="form-group">
                    <label>Tenggat Waktu</label>
                    <input type="datetime-local" id="poll-deadline" required>
                </div>
                <div class="form-group">
                    <label>Pilihan Jawaban</label>
                    <div id="choices-container"></div>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-secondary" onclick="closeCreateModal()">Batal</button>
                    <button type="submit" class="btn-primary" style="width: auto; padding: 9px 18px;">Buat</button>
                </div>
            </form>
        </div>
    </div>

<script>
    let currentUser = null;
    let allPolls = [];
    let currentFilter = 'all';
    let searchQuery = '';
    let serverClockOffsetMs = 0;
    let countdownTimerId = null;
    let isFetchingPolls = false;
    const expiredReloadAttempted = new Set();

    function getToken() {
        return localStorage.getItem('access_token');
    }

    function showView(viewId) {
        ['login-view', 'reset-view', 'main-view'].forEach(id => {
            document.getElementById(id).classList.add('hidden');
        });
        document.getElementById(viewId).classList.remove('hidden');
    }

    function getServerNowMs() {
        return Date.now() + serverClockOffsetMs;
    }

    function getDeadlineMs(poll) {
        if (poll.deadline_iso) {
            const parsedIso = Date.parse(poll.deadline_iso);
            if (!Number.isNaN(parsedIso)) return parsedIso;
        }
        return Date.parse(String(poll.deadline || '').replace(' ', 'T'));
    }

    function getRemainingMs(poll) {
        return getDeadlineMs(poll) - getServerNowMs();
    }

    function isPollExpired(poll) {
        return getRemainingMs(poll) <= 0;
    }

    function formatCountdown(remainingMs) {
        if (remainingMs <= 0) {
            return 'Tenggat telah berakhir';
        }
        const totalSeconds = Math.ceil(remainingMs / 1000);
        const days = Math.floor(totalSeconds / 86400);
        const hours = Math.floor((totalSeconds % 86400) / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const seconds = totalSeconds % 60;

        if (days > 0) {
            return `Berakhir dalam ${days} hari ${hours} jam ${minutes} menit`;
        }
        if (hours > 0) {
            return `Berakhir dalam ${hours} jam ${minutes} menit`;
        }
        if (minutes > 0) {
            return `Berakhir dalam ${minutes} menit ${seconds} detik`;
        }
        return `Berakhir dalam ${seconds} detik`;
    }

    function startCountdownTicker() {
        stopCountdownTicker();
        countdownTimerId = setInterval(() => {
            if (!allPolls.length) return;
            let shouldReload = false;

            allPolls.forEach(poll => {
                const remainingMs = getRemainingMs(poll);
                const expired = remainingMs <= 0;

                const countdownEl = document.querySelector(`[data-countdown-poll-id="${poll.id}"]`);
                if (countdownEl) {
                    countdownEl.textContent = formatCountdown(remainingMs);
                    countdownEl.classList.toggle('active', !expired);
                    countdownEl.classList.toggle('expired', expired);
                }

                const statusEl = document.querySelector(`[data-status-poll-id="${poll.id}"]`);
                if (statusEl) {
                    statusEl.textContent = expired ? 'Selesai' : 'Aktif';
                    statusEl.classList.toggle('badge-active', !expired);
                    statusEl.classList.toggle('badge-ended', expired);
                }

                // Tunggu 1 detik setelah tenggat lewat agar server (strict >) pasti mengembalikan hasil
                if (!poll._wasExpiredOnFetch && remainingMs <= -1000 && !expiredReloadAttempted.has(poll.id)) {
                    expiredReloadAttempted.add(poll.id);
                    shouldReload = true;
                }
            });

            if (shouldReload && !isFetchingPolls) {
                fetchPolls();
            }
        }, 1000);
    }

    function stopCountdownTicker() {
        if (countdownTimerId !== null) {
            clearInterval(countdownTimerId);
            countdownTimerId = null;
        }
    }

    function setFilter(filter) {
        currentFilter = filter;
        document.querySelectorAll('.filter-tab').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.filter === filter);
        });
        renderPolls(allPolls);
    }

    function handleSearchInput(value) {
        searchQuery = value || '';
        renderPolls(allPolls);
    }

    // Inisialisasi saat halaman dimuat
    window.addEventListener('DOMContentLoaded', async () => {
        const token = getToken();
        if (!token) {
            showView('login-view');
            return;
        }
        await loadProfileAndPolls();
    });

    // 1. LOGIN
    document.getElementById('login-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const errBox = document.getElementById('login-error');
        errBox.classList.add('hidden');

        const username = document.getElementById('login-username').value;
        const password = document.getElementById('login-password').value;

        const res = await fetch('/api/auth/login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ username, password })
        });
        const data = await res.json();

        if (!res.ok) {
            errBox.textContent = data.error || 'Nama pengguna atau kata sandi salah.';
            errBox.classList.remove('hidden');
            return;
        }

        localStorage.setItem('access_token', data.access_token);

        // Jika masih memakai kata sandi bawaan, arahkan ke halaman ganti kata sandi
        if (data.is_default_password) {
            showView('reset-view');
        } else {
            await loadProfileAndPolls();
        }
    });

    // 2. GANTI KATA SANDI
    document.getElementById('reset-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const errBox = document.getElementById('reset-error');
        errBox.classList.add('hidden');

        const old_password = document.getElementById('old-password').value;
        const new_password = document.getElementById('new-password').value;
        const confirm_password = document.getElementById('confirm-password').value;

        if (new_password !== confirm_password) {
            errBox.textContent = 'Kata sandi baru dan konfirmasi tidak cocok.';
            errBox.classList.remove('hidden');
            return;
        }

        const res = await fetch('/api/auth/reset_password', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'Authorization': 'Bearer ' + getToken()
            },
            body: JSON.stringify({ old_password, new_password })
        });
        const data = await res.json();

        if (!res.ok) {
            errBox.textContent = data.message || 'Gagal mengatur ulang kata sandi.';
            errBox.classList.remove('hidden');
            return;
        }

        // Setelah berhasil reset, token dinonaktifkan -> arahkan kembali ke halaman masuk
        localStorage.removeItem('access_token');
        document.getElementById('reset-form').reset();
        document.getElementById('login-form').reset();
        alert('Kata sandi berhasil diubah. Silakan masuk kembali.');
        showView('login-view');
    });

    // 3. LOGOUT
    async function logout() {
        stopCountdownTicker();
        try {
            await fetch('/api/auth/logout', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Authorization': 'Bearer ' + getToken()
                }
            });
        } catch (_) {
            // Abaikan kegagalan jaringan saat logout lokal
        }
        localStorage.removeItem('access_token');
        currentUser = null;
        allPolls = [];
        currentFilter = 'all';
        searchQuery = '';
        expiredReloadAttempted.clear();
        const searchInput = document.getElementById('poll-search');
        if (searchInput) searchInput.value = '';
        document.querySelectorAll('.filter-tab').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.filter === 'all');
        });
        document.getElementById('fab-create').classList.add('hidden');
        showView('login-view');
    }

    // 4. AMBIL PROFIL & DAFTAR JAJAK PENDAPAT
    async function loadProfileAndPolls() {
        const meRes = await fetch('/api/auth/me', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Authorization': 'Bearer ' + getToken()
            }
        });

        if (!meRes.ok) {
            stopCountdownTicker();
            localStorage.removeItem('access_token');
            showView('login-view');
            return;
        }

        currentUser = await meRes.json();
        if (currentUser.is_default_password) {
            stopCountdownTicker();
            document.getElementById('fab-create').classList.add('hidden');
            showView('reset-view');
            return;
        }

        const divName = currentUser.division_name || (currentUser.division && currentUser.division.name);
        document.getElementById('nav-username').textContent = divName
            ? `${currentUser.username} (${currentUser.role}) • Divisi ${divName}`
            : `${currentUser.username} (${currentUser.role})`;

        // Tampilkan FAB hanya untuk Admin
        if (currentUser.role === 'admin') {
            document.getElementById('fab-create').classList.remove('hidden');
        } else {
            document.getElementById('fab-create').classList.add('hidden');
        }

        showView('main-view');
        await fetchPolls();
        startCountdownTicker();
    }

    async function fetchPolls() {
        if (isFetchingPolls) return;
        isFetchingPolls = true;
        try {
            const res = await fetch('/v1/api/poll', {
                headers: {
                    'Accept': 'application/json',
                    'Authorization': 'Bearer ' + getToken()
                }
            });
            if (res.status === 401) {
                stopCountdownTicker();
                localStorage.removeItem('access_token');
                showView('login-view');
                return;
            }
            const polls = await res.json();
            if (Array.isArray(polls) && polls.length > 0 && polls[0].server_now) {
                const serverNowMs = Date.parse(polls[0].server_now);
                if (!Number.isNaN(serverNowMs)) {
                    serverClockOffsetMs = serverNowMs - Date.now();
                }
            }
            allPolls = (Array.isArray(polls) ? polls : []).map(poll => ({
                ...poll,
                _wasExpiredOnFetch: isPollExpired(poll),
            }));
            renderPolls(allPolls);
        } finally {
            isFetchingPolls = false;
        }
    }

    function renderBreakdownHtml(poll) {
        if (!Array.isArray(poll.division_breakdown) || !poll.division_breakdown.length) {
            return '';
        }

        const rowsHtml = poll.division_breakdown.map(div => {
            const votesSummary = (div.choices || [])
                .map(c => `${escapeHtml(c.choice)}: <strong>${c.votes}</strong>`)
                .join('<br>');

            let statusHtml = '';
            if (div.status === 'Seri') {
                const tiedCount = (div.choices || []).filter(c => parseFloat(c.point) > 0).length;
                statusHtml = `<span class="status-pill status-tie">Seri ${tiedCount} pilihan</span>`;
            } else if (div.status === 'Menang') {
                statusHtml = `<span class="status-pill status-win">Menang</span>`;
            } else {
                statusHtml = `<span class="status-pill status-empty">Belum Ada Suara</span>`;
            }

            const earnedChoices = (div.choices || []).filter(c => parseFloat(c.point) > 0);
            const pointsSummary = earnedChoices.length
                ? earnedChoices.map(c => `${escapeHtml(c.choice)}: <strong>${c.point}</strong>`).join('<br>')
                : '<span style="color:#94a3b8;">0</span>';

            return `
                <tr>
                    <td><strong>${escapeHtml(div.division_name)}</strong></td>
                    <td>${votesSummary}</td>
                    <td>${statusHtml}</td>
                    <td>${pointsSummary}</td>
                </tr>
            `;
        }).join('');

        return `
            <details class="breakdown-details" data-breakdown-poll-id="${poll.id}">
                <summary>Lihat Rincian Perhitungan per Divisi</summary>
                <div class="breakdown-table-wrap">
                    <table class="breakdown-table">
                        <thead>
                            <tr>
                                <th>Nama Divisi</th>
                                <th>Perolehan Suara per Pilihan</th>
                                <th>Status</th>
                                <th>Poin yang Disumbangkan</th>
                            </tr>
                        </thead>
                        <tbody>${rowsHtml}</tbody>
                    </table>
                </div>
            </details>
        `;
    }

    function renderPolls(polls) {
        const container = document.getElementById('poll-list');

        // Pertahankan status terbuka accordion rincian divisi saat re-render
        const openBreakdownIds = new Set(
            Array.from(container.querySelectorAll('.breakdown-details[open]'))
                .map(el => el.dataset.breakdownPollId)
        );

        if (!polls.length) {
            container.innerHTML = '<p style="text-align:center;color:#64748b;">Belum ada jajak pendapat.</p>';
            return;
        }

        const normalizedQuery = searchQuery.trim().toLowerCase();
        const filteredPolls = polls.filter(poll => {
            const expired = isPollExpired(poll);
            if (currentFilter === 'active' && expired) return false;
            if (currentFilter === 'ended' && !expired) return false;
            if (normalizedQuery && !(poll.title || '').toLowerCase().includes(normalizedQuery)) {
                return false;
            }
            return true;
        });

        if (!filteredPolls.length) {
            container.innerHTML = '<p style="text-align:center;color:#64748b;">Tidak ada jajak pendapat yang sesuai filter.</p>';
            return;
        }

        container.innerHTML = filteredPolls.map(poll => {
            const expired = isPollExpired(poll);
            const remainingMs = getRemainingMs(poll);

            const deleteBtn = currentUser && currentUser.role === 'admin'
                ? `<button class="btn-delete" onclick="deletePoll(${poll.id})" title="Hapus">&#128465;</button>`
                : '';

            const statusBadge = expired
                ? `<span class="badge badge-ended" data-status-poll-id="${poll.id}">Selesai</span>`
                : `<span class="badge badge-active" data-status-poll-id="${poll.id}">Aktif</span>`;

            const votedBadge = poll.has_voted
                ? `<span class="badge badge-voted">Sudah Memilih</span>`
                : '';

            let bodyHtml = '';
            // Jika result tidak null -> tampilkan persentase hasil & rincian per divisi
            if (poll.result !== null) {
                const totalPoints = poll.result.reduce((sum, item) => sum + parseFloat(item.point), 0);
                const resultBarsHtml = poll.result.map(item => {
                    const pct = totalPoints > 0 ? ((parseFloat(item.point) / totalPoints) * 100).toFixed(2) : '0.00';
                    return `
                        <div class="result-item">
                            <div class="result-label">
                                <span>${escapeHtml(item.choice)}</span>
                                <span><strong>${pct}%</strong> (${item.point} poin)</span>
                            </div>
                            <div class="bar-bg">
                                <div class="bar-fill" style="width: ${pct}%"></div>
                            </div>
                        </div>
                    `;
                }).join('');

                bodyHtml = resultBarsHtml + renderBreakdownHtml(poll);
            } else if (currentUser && currentUser.role !== 'admin') {
                // Jika result null & role adalah User -> tampilkan tombol pilihan untuk voting
                bodyHtml = poll.choices.map(c => `
                    <button class="choice-btn" onclick="submitVote(${poll.id}, ${c.id})">
                        ${escapeHtml(c.choice)}
                    </button>
                `).join('');
            }

            return `
                <div class="poll-card">
                    <div class="poll-header">
                        <div>
                            <div class="poll-badges">
                                ${statusBadge}
                                ${votedBadge}
                            </div>
                            <h3 class="poll-title">${escapeHtml(poll.title)}</h3>
                            <div class="poll-meta">
                                created by: ${escapeHtml(poll.creator || '-')} | deadline: ${escapeHtml(poll.deadline)} |
                                <span class="poll-countdown ${expired ? 'expired' : 'active'}" data-countdown-poll-id="${poll.id}">${formatCountdown(remainingMs)}</span>
                            </div>
                        </div>
                        ${deleteBtn}
                    </div>
                    <div class="poll-desc">${escapeHtml(poll.description)}</div>
                    <div>${bodyHtml}</div>
                </div>
            `;
        }).join('');

        openBreakdownIds.forEach(id => {
            const el = container.querySelector(`.breakdown-details[data-breakdown-poll-id="${id}"]`);
            if (el) el.setAttribute('open', '');
        });
    }

    // 5. BERIKAN SUARA (VOTE)
    async function submitVote(pollId, choiceId) {
        const res = await fetch(`/v1/api/poll/${pollId}/vote/${choiceId}`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Authorization': 'Bearer ' + getToken()
            }
        });
        const data = await res.json();

        if (!res.ok) {
            alert(data.message || 'Gagal memberikan suara.');
            return;
        }
        await fetchPolls();
    }

    // 6. HAPUS JAJAK PENDAPAT (ADMIN)
    async function deletePoll(pollId) {
        if (!confirm('Hapus jajak pendapat ini?')) return;
        await fetch(`/v1/api/poll/${pollId}`, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'Authorization': 'Bearer ' + getToken()
            }
        });
        await fetchPolls();
    }

    // 7. DIALOG PEMBUATAN JAJAK PENDAPAT & KOLOM PILIHAN DINAMIS
    function openCreateModal() {
        document.getElementById('create-form').reset();
        document.getElementById('create-error').classList.add('hidden');

        // Set default deadline ke waktu saat ini (format YYYY-MM-DDTHH:MM)
        const now = new Date();
        now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
        document.getElementById('poll-deadline').value = now.toISOString().slice(0, 16);

        // Semula tampilkan satu kolom pilihan kosong
        const container = document.getElementById('choices-container');
        container.innerHTML = '';
        addChoiceRow();

        document.getElementById('create-modal').classList.remove('hidden');
    }

    function closeCreateModal() {
        document.getElementById('create-modal').classList.add('hidden');
    }

    function addChoiceRow() {
        const container = document.getElementById('choices-container');
        const row = document.createElement('div');
        row.className = 'choice-input-row';

        const input = document.createElement('input');
        input.type = 'text';
        input.placeholder = 'Tulis pilihan...';
        input.addEventListener('input', handleChoiceInput);

        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'btn-remove-choice';
        delBtn.textContent = '×';
        delBtn.onclick = () => {
            row.remove();
            ensureTrailingEmptyChoice();
        };

        row.appendChild(input);
        row.appendChild(delBtn);
        container.appendChild(row);
    }

    function handleChoiceInput() {
        ensureTrailingEmptyChoice();
    }

    // Memastikan selalu ada minimal satu kolom kosong tetap tersedia di bagian bawah
    function ensureTrailingEmptyChoice() {
        const container = document.getElementById('choices-container');
        const inputs = container.querySelectorAll('input');
        if (inputs.length === 0 || inputs[inputs.length - 1].value.trim() !== '') {
            addChoiceRow();
        }
    }

    document.getElementById('create-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const errBox = document.getElementById('create-error');
        errBox.classList.add('hidden');

        const title = document.getElementById('poll-title').value;
        const description = document.getElementById('poll-desc').value;
        const deadline = document.getElementById('poll-deadline').value;

        // Ambil semua kolom pilihan yang tidak kosong
        const inputs = document.querySelectorAll('#choices-container input');
        const choices = Array.from(inputs)
            .map(i => i.value.trim())
            .filter(val => val !== '');

        const res = await fetch('/v1/api/poll', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'Authorization': 'Bearer ' + getToken()
            },
            body: JSON.stringify({ title, description, deadline, choices })
        });
        const data = await res.json();

        if (!res.ok) {
            errBox.textContent = data.message || 'Data tidak valid (minimal 2 pilihan unik).';
            errBox.classList.remove('hidden');
            return;
        }

        closeCreateModal();
        await fetchPolls();
    });

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }
</script>
</body>
</html>
