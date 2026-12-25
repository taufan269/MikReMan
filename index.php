<?php
// Security configurations
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.use_strict_mode', 1);

session_start();

// Constants
define('SESSION_TIMEOUT', 3600); // 60 minutes
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes
define('MAX_USERNAME_LENGTH', 50);
define('MAX_PASSWORD_LENGTH', 255);

// Check if user is already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    // Check session timeout
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        header('Location: index.php?timeout=1');
        exit;
    }
    
    // Regenerate session ID periodically for security
    if (!isset($_SESSION['created']) || (time() - $_SESSION['created']) > 1800) {
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
    
    // Update last activity
    $_SESSION['last_activity'] = time();
    
    // Redirect to panel based on role
    require_once 'includes/users.php';
    $role = $_SESSION['role'] ?? 'admin';
    header('Location: pages/' . ($role === 'customer' ? 'client.php' : 'admin.php'));
    exit;
}

require_once 'includes/config.php';
require_once 'includes/auth.php';

// Initialize variables
$error = '';
$timeout_msg = '';
$client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

// Rate limiting functions
function getRateLimitKey($ip) {
    return 'login_attempts_' . md5($ip);
}

function isRateLimited($ip) {
    $key = getRateLimitKey($ip);
    $attempts = $_SESSION[$key] ?? ['count' => 0, 'last_attempt' => 0];
    
    // Reset counter if lockout time has passed
    if (time() - $attempts['last_attempt'] > LOGIN_LOCKOUT_TIME) {
        unset($_SESSION[$key]);
        return false;
    }
    
    return $attempts['count'] >= MAX_LOGIN_ATTEMPTS;
}

function recordFailedAttempt($ip) {
    $key = getRateLimitKey($ip);
    $attempts = $_SESSION[$key] ?? ['count' => 0, 'last_attempt' => 0];
    
    $attempts['count']++;
    $attempts['last_attempt'] = time();
    $_SESSION[$key] = $attempts;
}

function resetLoginAttempts($ip) {
    $key = getRateLimitKey($ip);
    unset($_SESSION[$key]);
}

// Handle timeout message
if (isset($_GET['timeout']) && $_GET['timeout'] === '1') {
    $timeout_msg = 'Sesi berakhir karena tidak aktif. Silakan masuk lagi.';
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $error = 'Permintaan tidak valid. Silakan coba lagi.';
    } elseif (isRateLimited($client_ip)) {
        $error = 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . ceil(LOGIN_LOCKOUT_TIME / 60) . ' menit.';
    } else {
        // Input validation
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // Validate input lengths
        if (strlen($username) > MAX_USERNAME_LENGTH || strlen($password) > MAX_PASSWORD_LENGTH) {
            $error = 'Panjang input tidak valid.';
            recordFailedAttempt($client_ip);
        } elseif (empty($username) || empty($password)) {
            $error = 'Masukkan username dan password.';
            recordFailedAttempt($client_ip);
        } elseif (authenticate($username, $password, $role)) {
            // Successful login
            resetLoginAttempts($client_ip);
            
            // Regenerate session ID for security
            session_regenerate_id(true);
            
            $_SESSION['logged_in'] = true;
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $role;
            $_SESSION['last_activity'] = time();
            $_SESSION['login_time'] = time();
            $_SESSION['created'] = time();
            
            header('Location: pages/' . ($role === 'customer' ? 'client.php' : 'admin.php'));
            exit;
        } else {
            $error = 'Username atau password salah.';
            recordFailedAttempt($client_ip);
        }
    }
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="DENY">
    <meta http-equiv="X-XSS-Protection" content="1; mode=block">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <title>Masuk | MikReMan</title>
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/assets/css/style.css'); ?>" rel="stylesheet">
</head>
<body class="login-body">
    <main class="login-shell">
        <section class="login-brand" aria-labelledby="login-headline">
            <div class="login-brand-top">
                <div class="login-wordmark">
                    <span class="login-mark" aria-hidden="true">
                        <i class="bi bi-hdd-network"></i>
                    </span>
                    <span class="login-wordmark-text">
                        <span class="login-wordmark-name">MikReMan</span>
                        <span class="login-wordmark-sub">MikroTik VPN Remote</span>
                    </span>
                </div>
                <span class="login-version">v1.69</span>
            </div>

            <div class="login-brand-body">
                <p class="login-eyebrow">Remote VPN panel</p>
                <h1 class="login-headline" id="login-headline">
                    Kendalikan VPN MikroTik <span class="login-headline-accent">tanpa buka Winbox.</span>
                </h1>
                <p class="login-lead">
                    Buat user L2TP, PPTP, dan SSTP, atur port, lalu pantau koneksi dari satu panel. Akses admin dan pelanggan dipisah dengan jelas.
                </p>
                <div class="login-topology" aria-hidden="true">
                    <div class="topo-node">
                        <span class="topo-icon"><i class="bi bi-laptop"></i></span>
                        <span class="topo-label">Klien</span>
                    </div>
                    <div class="topo-link">
                        <span class="topo-link-tag">HTTPS</span>
                    </div>
                    <div class="topo-node topo-node-core">
                        <span class="topo-icon"><i class="bi bi-hdd-network"></i></span>
                        <span class="topo-label">MikReMan</span>
                    </div>
                    <div class="topo-link topo-link-2">
                        <span class="topo-link-tag">API</span>
                    </div>
                    <div class="topo-node">
                        <span class="topo-icon"><i class="bi bi-router"></i></span>
                        <span class="topo-label">MikroTik</span>
                    </div>
                </div>
            </div>

            <dl class="login-specs">
                <div>
                    <dt>RouterOS</dt>
                    <dd>7.5 ke atas</dd>
                </div>
                <div>
                    <dt>Protokol</dt>
                    <dd>L2TP, PPTP, SSTP</dd>
                </div>
                <div>
                    <dt>Akses</dt>
                    <dd>Admin &amp; pelanggan</dd>
                </div>
            </dl>
        </section>

        <section class="login-panel" aria-labelledby="login-title">
            <div class="login-panel-inner">
                <div class="login-container">
                    <div class="login-panel-head">
                        <h2 class="login-title" id="login-title">Masuk ke panel</h2>
                        <p class="login-subtitle">Gunakan akun admin atau akun pelanggan Anda.</p>
                    </div>

                    <?php if ($timeout_msg): ?>
                    <div class="alert alert-warning" role="alert">
                        <i class="bi bi-clock-history" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars($timeout_msg); ?></span>
                    </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                    <?php endif; ?>

                    <form method="POST" action="" class="login-form" autocomplete="on">
                        <!-- CSRF Token -->
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                        <div class="login-field">
                            <label for="username" class="form-label">Username</label>
                            <div class="login-input">
                                <i class="bi bi-person" aria-hidden="true"></i>
                                <input type="text" class="form-control" id="username" name="username"
                                       value="<?php echo htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                       placeholder="Masukkan username" required autofocus autocomplete="username"
                                       maxlength="<?php echo MAX_USERNAME_LENGTH; ?>">
                            </div>
                        </div>

                        <div class="login-field">
                            <label for="password" class="form-label">Password</label>
                            <div class="login-input login-input-password">
                                <i class="bi bi-lock" aria-hidden="true"></i>
                                <input type="password" class="form-control" id="password" name="password"
                                       placeholder="Masukkan password" required autocomplete="current-password"
                                       maxlength="<?php echo MAX_PASSWORD_LENGTH; ?>">
                                <button class="login-toggle" type="button" id="togglePassword" aria-label="Tampilkan password" aria-controls="password">
                                    <i class="bi bi-eye" id="toggleIcon" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 login-btn">
                            <span class="btn-text">
                                Masuk
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </span>
                            <span class="btn-loading d-none">
                                <i class="bi bi-arrow-clockwise spin" aria-hidden="true"></i>
                                Memproses...
                            </span>
                        </button>
                    </form>

                    <p class="login-note">
                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                        <span>Sesi berakhir otomatis setelah 60 menit tidak aktif.</span>
                    </p>
                </div>
            </div>

            <footer class="login-foot">
                <span>Editor by Taufan</span>
                <span>MikReMan v1.69</span>
            </footer>
        </section>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/login.js?v=<?php echo filemtime(__DIR__ . '/assets/js/login.js'); ?>"></script>
</body>
</html>