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

        <div class="container" id="poll-list"></div>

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

    function getToken() {
        return localStorage.getItem('access_token');
    }

    function showView(viewId) {
        ['login-view', 'reset-view', 'main-view'].forEach(id => {
            document.getElementById(id).classList.add('hidden');
        });
        document.getElementById(viewId).classList.remove('hidden');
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
        await fetch('/api/auth/logout', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Authorization': 'Bearer ' + getToken()
            }
        });
        localStorage.removeItem('access_token');
        currentUser = null;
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
            localStorage.removeItem('access_token');
            showView('login-view');
            return;
        }

        currentUser = await meRes.json();
        document.getElementById('nav-username').textContent = `${currentUser.username} (${currentUser.role})`;

        // Tampilkan FAB hanya untuk Admin
        if (currentUser.role === 'admin') {
            document.getElementById('fab-create').classList.remove('hidden');
        } else {
            document.getElementById('fab-create').classList.add('hidden');
        }

        showView('main-view');
        await fetchPolls();
    }

    async function fetchPolls() {
        const res = await fetch('/v1/api/poll', {
            headers: {
                'Accept': 'application/json',
                'Authorization': 'Bearer ' + getToken()
            }
        });
        const polls = await res.json();
        renderPolls(polls);
    }

    function renderPolls(polls) {
        const container = document.getElementById('poll-list');
        if (!polls.length) {
            container.innerHTML = '<p style="text-align:center;color:#64748b;">Belum ada jajak pendapat.</p>';
            return;
        }

        container.innerHTML = polls.map(poll => {
            const deleteBtn = currentUser.role === 'admin'
                ? `<button class="btn-delete" onclick="deletePoll(${poll.id})" title="Hapus">&#128465;</button>`
                : '';

            let bodyHtml = '';
            // Jika result tidak null -> tampilkan persentase hasil
            if (poll.result !== null) {
                const totalPoints = poll.result.reduce((sum, item) => sum + parseFloat(item.point), 0);
                bodyHtml = poll.result.map(item => {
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
            } else {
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
                            <h3 class="poll-title">${escapeHtml(poll.title)}</h3>
                            <div class="poll-meta">created by: ${escapeHtml(poll.creator || '-')} | deadline: ${poll.deadline}</div>
                        </div>
                        ${deleteBtn}
                    </div>
                    <div class="poll-desc">${escapeHtml(poll.description)}</div>
                    <div>${bodyHtml}</div>
                </div>
            `;
        }).join('');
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
        div.textContent = text;
        return div.innerHTML;
    }
</script>
</body>
</html>
