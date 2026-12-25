<?php
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.use_strict_mode', 1);

session_start();

require_once '../includes/config.php';
require_once '../includes/auth.php';

checkSession('customer');

$customer = getCustomerStore()->getCustomer($_SESSION['username'] ?? '');
$display_name = $customer['name'] ?? ($_SESSION['username'] ?? 'Pelanggan');

function sanitizeOutput($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta name="X-Frame-Options" content="DENY">
    <meta name="robots" content="noindex, nofollow">
    <title>Tunnel Saya - VPN Remote</title>
    <link rel="icon" href="../favicon.ico" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/style.css'); ?>" rel="stylesheet">
    <style>
        .stat-value { font-size: 2rem; font-weight: bold; color: var(--info-color); }
        .stat-label { color: var(--text-muted); font-size: 0.9rem; margin-top: 0.5rem; }
        .tunnel-card { background: var(--dark-surface); border: 1px solid var(--dark-border); border-radius: 12px; }
        .users-table { background: var(--dark-card); border-radius: 12px; overflow: hidden; }
        .table-dark th { background: var(--dark-surface); color: var(--text-light); }
        .port-box { background: var(--dark-card); border: 1px solid var(--dark-border); border-radius: 8px; padding: 0.5rem 0.75rem; font-family: monospace; overflow-wrap: anywhere; word-break: break-word; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 col-lg-2 sidebar" id="sidebar">
                <div class="sidebar-header">
                    <div class="brand-container">
                        <div class="brand-icon">
                            <i class="bi bi-hdd-network" aria-hidden="true"></i>
                        </div>
                        <a href="client.php" class="sidebar-brand">
                            <span class="brand-text">MikReMan</span>
                            <small class="brand-subtitle">MikroTik VPN Remote</small>
                        </a>
                    </div>
                </div>

                <button class="btn btn-outline-secondary d-md-none mb-3" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarNav" aria-expanded="false" aria-controls="sidebarNav">
                    <i class="bi bi-list" aria-hidden="true"></i> Menu
                </button>

                <nav class="sidebar-nav collapse d-md-block" id="sidebarNav">
                    <ul class="nav nav-pills flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="client.php">
                                <i class="bi bi-hdd-network"></i>
                                <span>Tunnel Saya</span>
                            </a>
                        </li>
                        <li class="nav-divider"></li>
                        <li class="nav-item">
                            <a class="nav-link logout-link" href="logout.php">
                                <i class="bi bi-box-arrow-right"></i>
                                <span>Logout</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>

            <div class="col-md-9 col-lg-10 main-content">
                <div class="page-header">
                    <div class="header-content">
                        <div class="header-main">
                            <div class="header-icon">
                                <i class="bi bi-hdd-network"></i>
                            </div>
                            <div class="header-text">
                                <h1 class="page-title">Tunnel Saya</h1>
                                <p class="page-subtitle">Halo, <?php echo sanitizeOutput($display_name); ?>. Kelola akun VPN dan port forwarding Anda</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="alerts-container"></div>

                <div class="row mb-4 stats-row">
                    <div class="col-md-4 mb-3">
                        <div class="card tunnel-card">
                            <div class="card-body text-center">
                                <div class="stat-value" id="quota-used">-</div>
                                <div class="stat-label">Kuota Tunnel Terpakai</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card tunnel-card">
                            <div class="card-body text-center">
                                <div class="stat-value text-info" id="total-tunnels">-</div>
                                <div class="stat-label">Total Tunnel</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card tunnel-card">
                            <div class="card-body text-center">
                                <div class="stat-value text-success" id="online-tunnels">-</div>
                                <div class="stat-label">Online</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card users-table">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">Daftar Tunnel</h5>
                            <small class="text-muted">Akun PPP L2TP / PPTP / SSTP milik Anda</small>
                        </div>
                        <button class="btn btn-primary" id="addTunnelBtn" onclick="openAddModal()">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Tunnel
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive table-cards">
                            <table class="table table-dark table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Service</th>
                                        <th>IP Tunnel</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="tunnels-body">
                                    <tr><td colspan="5" class="text-center py-4"><i class="bi bi-hourglass-split"></i> Memuat tunnel...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tambah Tunnel -->
    <div class="modal fade" id="addTunnelModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content bg-dark">
                <form id="addTunnelForm">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Tambah Tunnel</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="floating-field">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="tunnelName" required>
                                        <label for="tunnelName">Username Tunnel</label>
                                    </div>
                                    <div class="floating-actions">
                                        <button type="button" class="btn btn-outline-info" onclick="generateTunnelName()" title="Acak username" aria-label="Acak username">
                                            <i class="bi bi-shuffle" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="floating-field floating-field-double">
                                    <div class="form-floating">
                                        <input type="password" class="form-control" id="tunnelPassword" required>
                                        <label for="tunnelPassword">Password</label>
                                    </div>
                                    <div class="floating-actions">
                                        <button type="button" class="btn btn-outline-info" onclick="generateTunnelPassword()" title="Acak password" aria-label="Acak password">
                                            <i class="bi bi-shuffle" aria-hidden="true"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('tunnelPassword')" title="Lihat password" aria-label="Tampilkan atau sembunyikan password">
                                            <i class="bi bi-eye" id="tunnelPasswordIcon" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <select class="form-select" id="tunnelService" required>
                                        <option value="">Memuat service...</option>
                                    </select>
                                    <label for="tunnelService">Service</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" class="form-control" id="tunnelPorts" placeholder=" " value="<?php echo sanitizeOutput(implode(',', getDefaultTunnelPorts())); ?>">
                                    <label for="tunnelPorts">Port Internal (pisahkan koma)</label>
                                </div>
                                <small class="text-muted">Kosongkan jika belum ingin membuat port forwarding. Maksimal <?php echo getMaxTunnelPorts(); ?> port per tunnel.</small>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="tunnelCreateNat" checked>
                                    <label class="form-check-label" for="tunnelCreateNat">Buat port forwarding (NAT) untuk port internal di atas</label>
                                </div>
                                <small class="text-muted d-block mt-1">Port publik dialokasikan otomatis dan acak oleh sistem.</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Buat Tunnel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Port Forwarding -->
    <div class="modal fade" id="portsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content bg-dark">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title"><i class="bi bi-diagram-3"></i> Port Forwarding</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body" id="portsContent">
                    <div class="text-center py-4"><div class="spinner-border" role="status"></div></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Ubah Password -->
    <div class="modal fade" id="passwordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content bg-dark">
                <form id="passwordForm">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title"><i class="bi bi-key"></i> Ubah Password Tunnel</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-3">Tunnel: <strong id="passwordTunnelName">-</strong></p>
                        <div class="mb-3">
                            <label for="newTunnelPassword" class="form-label">Password Baru</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="newTunnelPassword" required minlength="1">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('newTunnelPassword')" aria-label="Tampilkan atau sembunyikan password"><i class="bi bi-eye" aria-hidden="true"></i></button>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning"><i class="bi bi-key"></i> Simpan Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Script MikroTik -->
    <div class="modal fade" id="scriptModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content bg-dark">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title"><i class="bi bi-terminal"></i> Script MikroTik</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body" id="scriptContent">
                    <div class="text-center py-4"><div class="spinner-border" role="status"></div></div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const clientState = {
            tunnels: [],
            activeNames: new Set(),
            quota: { used: 0, max: 0 },
            ports: [],
            portsUserId: null,
            passwordUserId: null
        };

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML;
        }

        function showAlert(message, type = 'success') {
            const container = document.getElementById('alerts-container');
            const id = 'alert-' + Date.now();
            container.insertAdjacentHTML('beforeend', `
                <div class="alert alert-${type} alert-dismissible fade show" id="${id}" role="alert">
                    ${escapeHtml(message)}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>`);
            setTimeout(() => {
                const el = document.getElementById(id);
                if (el) el.remove();
            }, 6000);
        }

        async function api(action, data = null, method = 'GET') {
            const url = '../api/mikrotik.php?action=' + encodeURIComponent(action);
            const options = {
                method,
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            };
            if (data && method !== 'GET') {
                options.headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify({ action, ...data });
            }
            const response = await fetch(url, options);
            const text = await response.text();
            let json;
            try {
                json = JSON.parse(text);
            } catch (e) {
                throw new Error('Respon server tidak valid: ' + text.substring(0, 120));
            }
            if (!response.ok || !json.success) {
                throw new Error(json.message || json.error || 'Terjadi kesalahan');
            }
            return json;
        }

        function isDisabled(user) {
            return user.disabled === 'true' || user.disabled === true;
        }

        async function loadServices() {
            try {
                const result = await api('get_available_services');
                const services = result.data || [];
                const select = document.getElementById('tunnelService');
                select.innerHTML = '<option value="">Pilih Service</option>';
                services.forEach(service => {
                    const opt = document.createElement('option');
                    opt.value = service;
                    opt.textContent = service.toUpperCase();
                    select.appendChild(opt);
                });
                if (!services.length) {
                    select.innerHTML = '<option value="">Tidak ada service aktif</option>';
                }
            } catch (error) {
                document.getElementById('tunnelService').innerHTML = '<option value="">Gagal memuat service</option>';
            }
        }

        async function loadTunnels() {
            try {
                const result = await api('get_ppp_users');
                clientState.tunnels = result.data || [];
                if (result.quota) {
                    clientState.quota = result.quota;
                } else {
                    clientState.quota.used = clientState.tunnels.length;
                }
                renderTunnels();
            } catch (error) {
                document.getElementById('tunnels-body').innerHTML =
                    `<tr><td colspan="5" class="text-center py-4 text-danger">${escapeHtml(error.message)}</td></tr>`;
            }
        }

        async function loadActive() {
            try {
                const result = await api('get_ppp_active');
                clientState.activeNames = new Set((result.data || []).map(session => session.name));
                renderTunnels();
            } catch (error) {
                // Status online opsional.
            }
        }

        function renderTunnels() {
            const used = clientState.quota.used ?? clientState.tunnels.length;
            const max = clientState.quota.max ?? 0;
            document.getElementById('quota-used').textContent = `${used} / ${max}`;
            document.getElementById('total-tunnels').textContent = clientState.tunnels.length;
            document.getElementById('online-tunnels').textContent =
                clientState.tunnels.filter(u => clientState.activeNames.has(u.name)).length;

            const addBtn = document.getElementById('addTunnelBtn');
            const quotaFull = used >= max;
            addBtn.disabled = quotaFull;
            addBtn.title = quotaFull ? 'Kuota tunnel habis, hubungi admin' : '';

            const body = document.getElementById('tunnels-body');
            if (!clientState.tunnels.length) {
                body.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted"><i class="bi bi-hdd-network"></i> Belum ada tunnel</td></tr>';
                return;
            }

            body.innerHTML = clientState.tunnels.map(user => {
                const disabled = isDisabled(user);
                const online = clientState.activeNames.has(user.name);
                const tunnelName = escapeHtml(user.name || '-');
                const toggleLabel = disabled ? 'Aktifkan' : 'Nonaktifkan';
                return `
                    <tr>
                        <td data-label="Username"><strong>${tunnelName}</strong></td>
                        <td data-label="Service"><span class="badge bg-secondary">${escapeHtml((user.service || 'any').toUpperCase())}</span></td>
                        <td data-label="IP Tunnel">${escapeHtml(user['remote-address'] || '-')}</td>
                        <td data-label="Status">
                            ${disabled ? '<span class="badge bg-secondary">Disabled</span>' : '<span class="badge bg-success">Enabled</span>'}
                            ${online ? '<span class="badge bg-info text-dark ms-1">Online</span>' : '<span class="badge bg-dark border border-secondary ms-1">Offline</span>'}
                        </td>
                        <td class="cell-actions" data-label="Aksi">
                            <div class="table-actions">
                                <button class="btn btn-sm btn-outline-success" onclick="openScriptModal('${user['.id']}')" title="Script MikroTik" aria-label="Script MikroTik ${tunnelName}">
                                    <i class="bi bi-terminal" aria-hidden="true"></i> Script
                                </button>
                                <button class="btn btn-sm btn-outline-info" onclick="openPortsModal('${user['.id']}')" title="Port Forwarding" aria-label="Port forwarding ${tunnelName}">
                                    <i class="bi bi-diagram-3" aria-hidden="true"></i> Port
                                </button>
                                <button class="btn btn-sm btn-outline-warning" onclick="openPasswordModal('${user['.id']}')" title="Ubah Password" aria-label="Ubah password ${tunnelName}">
                                    <i class="bi bi-key" aria-hidden="true"></i>
                                </button>
                                <button class="btn btn-sm ${disabled ? 'btn-outline-success' : 'btn-outline-warning'}" onclick="toggleTunnel('${user['.id']}')" title="${toggleLabel}" aria-label="${toggleLabel} ${tunnelName}">
                                    <i class="bi bi-${disabled ? 'unlock' : 'lock'}" aria-hidden="true"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger" onclick="deleteTunnel('${user['.id']}')" title="Hapus Tunnel" aria-label="Hapus tunnel ${tunnelName}">
                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                </button>
                            </div>
                        </td>
                    </tr>`;
            }).join('');
        }

        function generateTunnelName() {
            const suffix = Math.floor(1000 + Math.random() * 9000);
            document.getElementById('tunnelName').value = 'vpn' + suffix + Math.floor(Math.random() * 90 + 10);
        }

        function generateTunnelPassword() {
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
            let password = '';
            for (let i = 0; i < 12; i++) password += chars.charAt(Math.floor(Math.random() * chars.length));
            document.getElementById('tunnelPassword').value = password;
        }

        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            input.type = input.type === 'password' ? 'text' : 'password';
        }

        function openAddModal() {
            if ((clientState.quota.used ?? 0) >= (clientState.quota.max ?? 0)) {
                showAlert('Kuota tunnel habis. Hubungi admin untuk menambah kuota.', 'warning');
                return;
            }
            document.getElementById('addTunnelForm').reset();
            document.getElementById('tunnelPorts').value = <?php echo json_encode(implode(',', getDefaultTunnelPorts())) ?>;
            document.getElementById('tunnelCreateNat').checked = true;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('addTunnelModal')).show();
        }

        document.getElementById('addTunnelForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const ports = document.getElementById('tunnelPorts').value.trim();
            if (ports) {
                const list = ports.split(',').map(p => p.trim()).filter(Boolean);
                const invalid = list
                    .filter(p => !/^\d{1,5}$/.test(p) || p < 1 || p > 65535);
                if (invalid.length) {
                    showAlert('Port tidak valid: ' + invalid.join(', '), 'danger');
                    return;
                }
                const maxTunnelPorts = <?php echo getMaxTunnelPorts(); ?>;
                if (list.length > maxTunnelPorts) {
                    showAlert('Maksimal ' + maxTunnelPorts + ' port per tunnel.', 'danger');
                    return;
                }
            }

            const payload = {
                name: document.getElementById('tunnelName').value.trim(),
                password: document.getElementById('tunnelPassword').value,
                service: document.getElementById('tunnelService').value,
                ports,
                createNatRule: document.getElementById('tunnelCreateNat').checked,
                createMultipleNat: false
            };

            try {
                const result = await api('add_ppp_user', payload, 'POST');
                bootstrap.Modal.getInstance(document.getElementById('addTunnelModal')).hide();
                showAlert(result.message || 'Tunnel berhasil dibuat');
                await loadTunnels();
            } catch (error) {
                showAlert(error.message, 'danger');
            }
        });

        async function toggleTunnel(userId) {
            try {
                const result = await api('toggle_ppp_user_status', { user_id: userId }, 'POST');
                showAlert(result.message || 'Status tunnel diubah');
                await loadTunnels();
            } catch (error) {
                showAlert(error.message, 'danger');
            }
        }

        async function deleteTunnel(userId) {
            const tunnel = clientState.tunnels.find(u => u['.id'] === userId);
            if (!confirm(`Hapus tunnel ${tunnel ? tunnel.name : ''}? Semua aturan port tunnel ini juga akan dihapus.`)) return;
            try {
                const result = await api('delete_ppp_user', { user_id: userId }, 'POST');
                showAlert(result.message || 'Tunnel dihapus');
                await loadTunnels();
            } catch (error) {
                showAlert(error.message, 'danger');
            }
        }

        function generateMikroTikConfig(user, password, serverIP = '[ip_mikrotik_server]') {
            const username = user.name || '[username]';
            const service = (user.service || 'l2tp').toLowerCase();
            const userPassword = password && password !== '••••••••' ? password : '[password]';

            const serviceConfig = {
                l2tp: `/interface l2tp-client add connect-to=${serverIP} disabled=no name=l2tp-VPN-Remote profile="VPN-Remote" password=${userPassword} user=${username} ;`,
                pptp: `/interface pptp-client add connect-to=${serverIP} disabled=no name=pptp-VPN-Remote profile="VPN-Remote" password=${userPassword} user=${username} ;`,
                sstp: `/interface sstp-client add connect-to=${serverIP} disabled=no name=sstp-VPN-Remote profile="VPN-Remote" password=${userPassword} user=${username} ;`
            };

            return `/ppp profile add name="VPN-Remote";
${serviceConfig[service] || serviceConfig.l2tp}`;
        }

        async function openScriptModal(userId) {
            document.getElementById('scriptContent').innerHTML =
                '<div class="text-center py-4"><div class="spinner-border" role="status"></div></div>';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('scriptModal')).show();

            try {
                const result = await api('get_user_details', { user_id: userId }, 'POST');
                const data = result.data || {};
                const user = data.user || {};
                const serverIP = data.server_ip || '[ip_mikrotik_server]';
                const password = user.password || '';
                const config = generateMikroTikConfig(user, password, serverIP);

                document.getElementById('scriptContent').innerHTML = `
                    <div class="row g-2 mb-3">
                        <div class="col-md-6"><div class="text-muted small">Username</div><div class="port-box">${escapeHtml(user.name || '-')}</div></div>
                        <div class="col-md-6"><div class="text-muted small">Password</div><div class="port-box">${escapeHtml(password || '-')}</div></div>
                        <div class="col-md-4"><div class="text-muted small">Service</div><div class="port-box">${escapeHtml((user.service || 'any').toUpperCase())}</div></div>
                        <div class="col-md-4"><div class="text-muted small">IP Tunnel</div><div class="port-box">${escapeHtml(user['remote-address'] || '-')}</div></div>
                        <div class="col-md-4"><div class="text-muted small">Server</div><div class="port-box">${escapeHtml(serverIP)}</div></div>
                    </div>
                    <label class="form-label" for="mikrotikConfigText"><strong>Script untuk MikroTik</strong></label>
                    <textarea class="form-control bg-dark text-light" id="mikrotikConfigText" readonly rows="4"
                              style="font-family: monospace; resize: none; overflow-y: auto;">${escapeHtml(config)}</textarea>
                    <div class="table-actions mt-2">
                        <button type="button" class="btn btn-outline-success btn-sm" onclick="copyScript()">
                            <i class="bi bi-clipboard" aria-hidden="true"></i> Copy Script
                        </button>
                    </div>
                    <small class="text-muted d-block mt-2">Copy script ini dan tempel di terminal MikroTik untuk membuat koneksi ke server.</small>`;
            } catch (error) {
                document.getElementById('scriptContent').innerHTML =
                    `<div class="alert alert-danger mb-0">${escapeHtml(error.message)}</div>`;
            }
        }

        function copyScript() {
            const element = document.getElementById('mikrotikConfigText');
            if (!element) return;
            element.select();
            element.setSelectionRange(0, 99999);
            const done = () => showAlert('Script berhasil di-copy!');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(element.value).then(done).catch(() => {
                    try { document.execCommand('copy'); done(); } catch (e) { showAlert('Gagal copy, salin manual.', 'warning'); }
                });
            } else {
                try { document.execCommand('copy'); done(); } catch (e) { showAlert('Gagal copy, salin manual.', 'warning'); }
            }
        }

        function openPasswordModal(userId) {
            const tunnel = clientState.tunnels.find(u => u['.id'] === userId);
            clientState.passwordUserId = userId;
            document.getElementById('passwordForm').reset();
            document.getElementById('passwordTunnelName').textContent = tunnel ? tunnel.name : '-';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('passwordModal')).show();
        }

        document.getElementById('passwordForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const password = document.getElementById('newTunnelPassword').value;
            if (!password) return;
            try {
                const result = await api('edit_ppp_user', { user_id: clientState.passwordUserId, password }, 'POST');
                bootstrap.Modal.getInstance(document.getElementById('passwordModal')).hide();
                showAlert(result.message || 'Password tunnel diubah');
                await loadTunnels();
            } catch (error) {
                showAlert(error.message, 'danger');
            }
        });

        async function openPortsModal(userId) {
            clientState.portsUserId = userId;
            document.getElementById('portsContent').innerHTML =
                '<div class="text-center py-4"><div class="spinner-border" role="status"></div></div>';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('portsModal')).show();
            await loadPorts();
        }

        async function loadPorts() {
            const userId = clientState.portsUserId;
            try {
                const result = await api('get_user_details', { user_id: userId }, 'POST');
                const data = result.data || {};
                const user = data.user || {};
                const natRules = data.nat_rules || [];
                const serverIp = data.server_ip || '';
                clientState.ports = natRules;

                const rows = natRules.length ? natRules.map((nat, index) => `
                    <tr>
                        <td data-label="Port Publik"><span class="port-box">${escapeHtml(serverIp)}:${escapeHtml(nat['dst-port'] || '-')}</span></td>
                        <td data-label="Port Internal">${escapeHtml(nat['to-ports'] || '-')}</td>
                        <td data-label="Protokol">${escapeHtml((nat.protocol || 'tcp').toUpperCase())}</td>
                        <td class="cell-actions text-end" data-label="Aksi">
                            <div class="table-actions">
                                <button class="btn btn-sm btn-outline-danger" onclick="deletePort(${index})" title="Hapus aturan port" aria-label="Hapus aturan port ${escapeHtml(nat['dst-port'] || '')}">
                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                </button>
                            </div>
                        </td>
                    </tr>`).join('') : '<tr><td colspan="4" class="text-center text-muted py-3">Belum ada port forwarding</td></tr>';

                document.getElementById('portsContent').innerHTML = `
                    <div class="mb-3">
                        <div><strong>${escapeHtml(user.name || '-')}</strong>
                            <span class="badge bg-secondary ms-2">${escapeHtml((user.service || 'any').toUpperCase())}</span>
                        </div>
                        <div class="text-muted small">IP Tunnel: ${escapeHtml(user['remote-address'] || '-')} · Server: ${escapeHtml(serverIp || '-')}</div>
                    </div>
                    <div class="table-responsive table-cards mb-3">
                        <table class="table table-dark table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Port Publik</th>
                                    <th>Port Internal</th>
                                    <th>Protokol</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>${rows}</tbody>
                        </table>
                    </div>
                    <form id="addPortForm" class="row g-2 align-items-end">
                        <div class="col-md-7">
                            <label for="internalPorts" class="form-label">Tambah Port Internal</label>
                            <input type="text" class="form-control" id="internalPorts" placeholder="contoh: 80 atau 80,443" required>
                        </div>
                        <div class="col-md-5">
                            <button type="submit" class="btn btn-success w-100"><i class="bi bi-plus-circle"></i> Tambah Port</button>
                        </div>
                        <div class="col-12">
                            <small class="text-muted">Port publik akan dibuat acak otomatis oleh sistem (seperti sebelumnya). Maksimal <?php echo getMaxTunnelPorts(); ?> port per tunnel.</small>
                        </div>
                    </form>`;

                document.getElementById('addPortForm').addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const ports = document.getElementById('internalPorts').value.trim();
                    if (!ports) return;
                    try {
                        const res = await api('add_nat_port', { user_id: userId, ports }, 'POST');
                        showAlert(res.message || 'Port ditambahkan');
                        await loadPorts();
                    } catch (error) {
                        showAlert(error.message, 'danger');
                    }
                });
            } catch (error) {
                document.getElementById('portsContent').innerHTML =
                    `<div class="alert alert-danger mb-0">${escapeHtml(error.message)}</div>`;
            }
        }

        async function deletePort(index) {
            const rule = clientState.ports[index];
            if (!rule || !confirm(`Hapus aturan port publik ${rule['dst-port']}?`)) return;
            try {
                const result = await api('delete_nat_port', { nat_id: rule['.id'] }, 'POST');
                showAlert(result.message || 'Aturan port dihapus');
                await loadPorts();
            } catch (error) {
                showAlert(error.message, 'danger');
            }
        }

        loadServices();
        loadTunnels().then(loadActive);
        setInterval(loadActive, 10000);
    </script>
</body>
</html>
