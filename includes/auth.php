<?php

require_once __DIR__ . '/users.php';

function authenticate($username, $password, &$role = null) {
    $auth_config = getConfig('auth');

    if (!$auth_config) {
        return false;
    }

    // Admin account from config
    if ($username === $auth_config['username']) {
        $password_to_verify = $auth_config['password_hash'] ?? $auth_config['password'];

        $ok = isset($auth_config['password_hash'])
            ? password_verify($password, $password_to_verify)
            : $password === $password_to_verify;

        if ($ok) {
            $role = 'admin';
            return true;
        }
    }

    // Customer accounts
    $customer = getCustomerStore()->getCustomer($username);
    if ($customer && !empty($customer['active']) && password_verify($password, $customer['password_hash'] ?? '')) {
        $role = 'customer';
        return true;
    }

    return false;
}

function updateAuthCredentials($username, $password) {
    $auth_data = [
        'username' => $username,
        'password' => $password, // Store plaintext for admin retrieval
        'password_hash' => password_hash($password, PASSWORD_DEFAULT) // Store hash for verification
    ];

    return updateConfigSection('auth', $auth_data);
}

function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

function currentRole() {
    if (!isLoggedIn()) return null;
    // Sesi lama sebelum multi-user belum punya role, anggap admin.
    return $_SESSION['role'] ?? 'admin';
}

function isAdmin() {
    return currentRole() === 'admin';
}

function isCustomer() {
    return currentRole() === 'customer';
}

function homePathForRole($role) {
    return $role === 'customer' ? 'client.php' : 'admin.php';
}

function checkSession($allowedRoles = null) {
    if (!isLoggedIn()) {
        header('Location: ../index.php');
        exit;
    }

    if (currentRole() === 'customer') {
        $customer = getCustomerStore()->getCustomer($_SESSION['username'] ?? '');
        if (!$customer || empty($customer['active'])) {
            session_unset();
            session_destroy();
            header('Location: ../index.php');
            exit;
        }
    }

    if ($allowedRoles !== null) {
        $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
        if (!in_array(currentRole(), $roles, true)) {
            header('Location: ' . homePathForRole(currentRole()));
            exit;
        }
    }

    // Check session timeout
    $timeout = getConfig('system', 'session_timeout') ?? 3600;

    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
        session_unset();
        session_destroy();
        header('Location: ../index.php?timeout=1');
        exit;
    }

    // Update last activity
    $_SESSION['last_activity'] = time();
}

function logout() {
    session_unset();
    session_destroy();
    header('Location: ../index.php');
    exit;
}

function requireAuth($allowedRoles = null) {
    if (!isLoggedIn()) {
        if (ob_get_level() > 0) ob_clean();
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Authentication required', 'message' => 'Authentication required']);
        exit;
    }

    // Check session timeout
    $timeout = getConfig('system', 'session_timeout') ?? 3600;

    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
        session_unset();
        session_destroy();
        if (ob_get_level() > 0) ob_clean();
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Session timeout', 'message' => 'Session timeout']);
        exit;
    }

    // Pelanggan nonaktif / dihapus langsung kehilangan akses.
    if (currentRole() === 'customer') {
        $customer = getCustomerStore()->getCustomer($_SESSION['username'] ?? '');
        if (!$customer || empty($customer['active'])) {
            session_unset();
            session_destroy();
            if (ob_get_level() > 0) ob_clean();
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Account disabled', 'message' => 'Akun dinonaktifkan']);
            exit;
        }
    }

    if ($allowedRoles !== null) {
        $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
        if (!in_array(currentRole(), $roles, true)) {
            if (ob_get_level() > 0) ob_clean();
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Forbidden', 'message' => 'Akses ditolak']);
            exit;
        }
    }

    // Update last activity
    $_SESSION['last_activity'] = time();
}

function requireAdmin() {
    requireAuth('admin');
}
?>
