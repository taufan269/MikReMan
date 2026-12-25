<?php
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.use_strict_mode', 1);

session_start();

require_once '../includes/config.php';
require_once '../includes/auth.php';

checkSession('admin');

$current_page = 'customers';
$page_title = 'Pelanggan';
$page_subtitle = 'Kelola akun pelanggan dan kuota tunnel';

function sanitizeOutput($data, $context = 'html') {
    if (is_array($data)) {
        return array_map(function($item) use ($context) {
            return sanitizeOutput($item, $context);
        }, $data);
    }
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
    <title><?php echo sanitizeOutput($page_title); ?> - Management</title>
    <link rel="icon" href="../favicon.ico" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/style.css'); ?>" rel="stylesheet">
</head>
<body class="admin-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 col-lg-2 sidebar" id="sidebar">
                <div class="sidebar-header">
                    <div class="brand-container">
                        <div class="brand-icon">
                            <i class="bi bi-hdd-network" aria-hidden="true"></i>
                        </div>
                        <a href="admin.php" class="sidebar-brand">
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
                            <a class="nav-link <?php echo $current_page === 'admin' ? 'active' : ''; ?>" href="admin.php">
                                <i class="bi bi-gear-fill"></i>
                                <span>Configuration</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $current_page === 'dashboard' ? 'active' : ''; ?>" href="dashboard.php">
                                <i class="bi bi-speedometer2"></i>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $current_page === 'ppp' ? 'active' : ''; ?>" href="ppp.php">
                                <i class="bi bi-people-fill"></i>
                                <span>PPP Users</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $current_page === 'customers' ? 'active' : ''; ?>" href="customers.php">
                                <i class="bi bi-person-vcard"></i>
                                <span>Pelanggan</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $current_page === 'monitoring' ? 'active' : ''; ?>" href="monitoring.php">
                                <i class="bi bi-activity"></i>
                                <span>Monitoring</span>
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
                                <i class="bi bi-person-vcard"></i>
                            </div>
                            <div class="header-text">
                                <h1 class="page-title"><?php echo sanitizeOutput($page_title); ?></h1>
                                <p class="page-subtitle"><?php echo sanitizeOutput($page_subtitle); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="alerts-container"></div>

                <div class="card enhanced-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0">Daftar Pelanggan</h5>
                            <small class="card-subtitle">Kuota tunnel menentukan jumlah akun VPN yang dapat dibuat pelanggan</small>
                        </div>
                        <button class="btn btn-primary" onclick="openCreateModal()">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Pelanggan
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive table-cards">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Nama</th>
                                        <th>Kuota Tunnel</th>
                                        <th>Status</th>
                                        <th>Dibuat</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="customers-body">
                                    <tr><td colspan="6" class="text-center py-4 text-muted">Memuat data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Pelanggan -->
    <div class="modal fade" id="customerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="customerForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="customerModalTitle">Tambah Pelanggan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="customerMode" value="create">
                        <div class="mb-3">
                            <label for="customerUsername" class="form-label">Username</label>
                            <input type="text" class="form-control" id="customerUsername" required pattern="[a-zA-Z0-9_.-]{3,32}" maxlength="32" autocomplete="off">
                            <small class="text-muted">3-32 karakter: huruf, angka, titik, minus, underscore</small>
                        </div>
                        <div class="mb-3">
                            <label for="customerName" class="form-label">Nama</label>
                            <input type="text" class="form-control" id="customerName" maxlength="100" autocomplete="off">
                        </div>
                        <div class="mb-3">
                            <label for="customerPassword" class="form-label">Password</label>
                            <input type="password" class="form-control" id="customerPassword" minlength="6" autocomplete="new-password">
                            <small class="text-muted" id="customerPasswordHint">Minimal 6 karakter</small>
                        </div>
                        <div class="mb-3">
                            <label for="customerMaxTunnels" class="form-label">Maksimal Akun Tunnel</label>
                            <input type="number" class="form-control" id="customerMaxTunnels" min="0" max="1000" value="1" required>
                        </div>
                        <div class="form-check d-none" id="customerActiveWrapper">
                            <input class="form-check-input" type="checkbox" id="customerActive" checked>
                            <label class="form-check-label" for="customerActive">Akun aktif</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Atur Tunnel -->
    <div class="modal fade" id="tunnelModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Atur Pemilik Tunnel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive table-cards">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Tunnel</th>
                                    <th>Service</th>
                                    <th>IP</th>
                                    <th>Pemilik</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tunnels-body">
                                <tr><td colspan="5" class="text-center py-3 text-muted">Memuat...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let customers = [];

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML;
        }

        function showAlert(message, type = 'success') {
            const container = document.getElementById('alerts-container');
            container.innerHTML = `
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    ${escapeHtml(message)}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>`;
            setTimeout(() => { container.innerHTML = ''; }, 5000);
        }

        async function api(action, payload = null) {
            const url = '../api/customers.php' + (payload ? '' : '?action=' + encodeURIComponent(action));
            const options = { credentials: 'same-origin', headers: { 'Accept': 'application/json' } };
            if (payload) {
                options.method = 'POST';
                options.headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify({ action, ...payload });
            }
            const response = await fetch(url, options);
            const text = await response.text();
            let json;
            try { json = JSON.parse(text); } catch (e) { throw new Error('Respon tidak valid: ' + text.substring(0, 120)); }
            if (!response.ok || !json.success) throw new Error(json.message || 'Terjadi kesalahan');
            return json;
        }

        async function loadCustomers() {
            try {
                const result = await api('list');
                customers = result.data || [];
                renderCustomers();
            } catch (error) {
                showAlert(error.message, 'danger');
            }
        }

        function renderCustomers() {
            const body = document.getElementById('customers-body');
            if (!customers.length) {
                body.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">Belum ada pelanggan</td></tr>';
                return;
            }
            body.innerHTML = customers.map(c => `
                <tr>
                    <td data-label="Username"><strong>${escapeHtml(c.username)}</strong></td>
                    <td data-label="Nama">${escapeHtml(c.name || '-')}</td>
                    <td data-label="Kuota Tunnel">${c.used_tunnels} / ${c.max_tunnels}</td>
                    <td data-label="Status">${c.active ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>'}</td>
                    <td data-label="Dibuat">${escapeHtml(c.created_at || '-')}</td>
                    <td class="cell-actions" data-label="Aksi">
                        <div class="table-actions">
                            <button class="btn btn-sm btn-outline-primary" onclick="openEditModal('${escapeHtml(c.username)}')" aria-label="Edit pelanggan ${escapeHtml(c.username)}"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</button>
                            <button class="btn btn-sm btn-outline-info" onclick="openTunnelModal()" aria-label="Atur tunnel pelanggan ${escapeHtml(c.username)}"><i class="bi bi-hdd-network" aria-hidden="true"></i> Tunnel</button>
                            <button class="btn btn-sm btn-outline-danger" onclick="deleteCustomer('${escapeHtml(c.username)}')" title="Hapus pelanggan" aria-label="Hapus pelanggan ${escapeHtml(c.username)}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                        </div>
                    </td>
                </tr>`).join('');
        }

        function openCreateModal() {
            document.getElementById('customerMode').value = 'create';
            document.getElementById('customerForm').reset();
            document.getElementById('customerModalTitle').textContent = 'Tambah Pelanggan';
            document.getElementById('customerUsername').disabled = false;
            document.getElementById('customerUsername').required = true;
            document.getElementById('customerPassword').required = true;
            document.getElementById('customerPasswordHint').textContent = 'Minimal 6 karakter';
            document.getElementById('customerMaxTunnels').value = 1;
            document.getElementById('customerActive').checked = true;
            document.getElementById('customerActiveWrapper').classList.add('d-none');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('customerModal')).show();
        }

        function openEditModal(username) {
            const customer = customers.find(c => c.username === username);
            if (!customer) return;
            document.getElementById('customerMode').value = 'update';
            document.getElementById('customerForm').reset();
            document.getElementById('customerModalTitle').textContent = 'Edit Pelanggan';
            document.getElementById('customerUsername').value = customer.username;
            document.getElementById('customerUsername').disabled = true;
            document.getElementById('customerUsername').required = false;
            document.getElementById('customerName').value = customer.name || '';
            document.getElementById('customerPassword').required = false;
            document.getElementById('customerPasswordHint').textContent = 'Kosongkan jika tidak ingin mengganti password';
            document.getElementById('customerMaxTunnels').value = customer.max_tunnels;
            document.getElementById('customerActive').checked = !!customer.active;
            document.getElementById('customerActiveWrapper').classList.remove('d-none');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('customerModal')).show();
        }

        document.getElementById('customerForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const mode = document.getElementById('customerMode').value;
            const payload = {
                username: document.getElementById('customerUsername').value.trim(),
                name: document.getElementById('customerName').value.trim(),
                max_tunnels: parseInt(document.getElementById('customerMaxTunnels').value, 10) || 0,
            };
            const password = document.getElementById('customerPassword').value;
            if (password) payload.password = password;
            if (mode === 'update') payload.active = document.getElementById('customerActive').checked;

            try {
                const result = await api(mode, payload);
                bootstrap.Modal.getInstance(document.getElementById('customerModal')).hide();
                showAlert(result.message);
                await loadCustomers();
            } catch (error) {
                showAlert(error.message, 'danger');
            }
        });

        async function deleteCustomer(username) {
            if (!confirm(`Hapus pelanggan ${username}? Tunnel miliknya akan menjadi milik admin.`)) return;
            try {
                const result = await api('delete', { username });
                showAlert(result.message);
                await loadCustomers();
            } catch (error) {
                showAlert(error.message, 'danger');
            }
        }

        let tunnelList = [];

        async function openTunnelModal() {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('tunnelModal')).show();
            const body = document.getElementById('tunnels-body');
            body.innerHTML = '<tr><td colspan="5" class="text-center py-3 text-muted">Memuat...</td></tr>';
            try {
                const result = await api('list_tunnels');
                tunnelList = result.data || [];
                if (!tunnelList.length) {
                    body.innerHTML = '<tr><td colspan="5" class="text-center py-3 text-muted">Tidak ada tunnel di MikroTik</td></tr>';
                    return;
                }
                body.innerHTML = tunnelList.map((t, index) => {
                    const options = ['<option value="">Admin (tanpa pelanggan)</option>'].concat(
                        customers.map(c => `<option value="${escapeHtml(c.username)}" ${c.username === t.owner ? 'selected' : ''}>${escapeHtml((c.name || c.username) + ' (' + c.username + ')')}</option>`)
                    ).join('');
                    return `
                        <tr>
                            <td data-label="Tunnel"><strong>${escapeHtml(t.name)}</strong></td>
                            <td data-label="Service">${escapeHtml((t.service || '').toUpperCase() || '-')}</td>
                            <td data-label="IP">${escapeHtml(t.remote_address || '-')}</td>
                            <td data-label="Pemilik"><select class="form-select form-select-sm" id="owner-${index}" aria-label="Pemilik tunnel ${escapeHtml(t.name)}">${options}</select></td>
                            <td class="cell-actions text-end" data-label="Aksi">
                                <div class="table-actions">
                                    <button class="btn btn-sm btn-primary" onclick="saveTunnelOwner(${index})" aria-label="Simpan pemilik tunnel ${escapeHtml(t.name)}">Simpan</button>
                                </div>
                            </td>
                        </tr>`;
                }).join('');
            } catch (error) {
                body.innerHTML = `<tr><td colspan="5" class="text-center py-3 text-danger">${escapeHtml(error.message)}</td></tr>`;
            }
        }

        async function saveTunnelOwner(index) {
            const tunnel = tunnelList[index];
            if (!tunnel) return;
            const select = document.getElementById('owner-' + index);
            try {
                const result = await api('assign_tunnel', { tunnel_name: tunnel.name, owner: select.value });
                showAlert(result.message);
                await loadCustomers();
            } catch (error) {
                showAlert(error.message, 'danger');
            }
        }

        loadCustomers();
    </script>
</body>
</html>
