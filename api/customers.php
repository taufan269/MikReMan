<?php
header('Content-Type: application/json');
session_start();

require_once '../includes/auth.php';
require_once '../includes/config.php';
require_once '../includes/mikrotik.php';

requireAdmin();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

$input = [];
if ($method === 'POST') {
    $raw_input = file_get_contents('php://input');
    $input = json_decode($raw_input, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON: ' . json_last_error_msg()]);
        exit;
    }
    $action = $input['action'] ?? $action;
}

try {
    switch ($method) {
        case 'GET':
            if ($action === 'list') {
                listCustomers();
            } elseif ($action === 'list_tunnels') {
                listTunnels();
            } else {
                throw new Exception('Invalid action');
            }
            break;

        case 'POST':
            if ($action === 'create') {
                createCustomerHandler($input);
            } elseif ($action === 'update') {
                updateCustomerHandler($input);
            } elseif ($action === 'delete') {
                deleteCustomerHandler($input);
            } elseif ($action === 'assign_tunnel') {
                assignTunnelHandler($input);
            } else {
                throw new Exception('Invalid action');
            }
            break;

        default:
            throw new Exception('Method not allowed');
    }
} catch (Exception $e) {
    if (ob_get_level() > 0) ob_clean();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function listCustomers() {
    $store = getCustomerStore();
    $customers = [];
    foreach ($store->getCustomers() as $username => $customer) {
        $public = $store->publicCustomer($customer);
        $public['used_tunnels'] = $store->countTunnelsByOwner($username);
        $customers[] = $public;
    }

    echo json_encode(['success' => true, 'data' => $customers]);
}

function listTunnels() {
    $store = getCustomerStore();
    $mikrotik = new MikroTikAPI();
    $secrets = $mikrotik->getPPPSecrets();
    if (!is_array($secrets)) $secrets = [];

    $owners = $store->getTunnelOwners();
    $existing = [];
    $tunnels = [];

    foreach ($secrets as $secret) {
        $name = $secret['name'] ?? '';
        if ($name === '') continue;
        $existing[$name] = true;
        $tunnels[] = [
            'name' => $name,
            'service' => $secret['service'] ?? '',
            'remote_address' => $secret['remote-address'] ?? '',
            'disabled' => ($secret['disabled'] ?? 'false') === 'true' || ($secret['disabled'] ?? false) === true,
            'owner' => $owners[$name] ?? '',
        ];
    }

    // Registry untuk tunnel yang sudah tidak ada di router dibersihkan.
    foreach ($owners as $name => $owner) {
        if (!isset($existing[$name])) {
            $store->removeTunnel($name);
        }
    }

    echo json_encode(['success' => true, 'data' => $tunnels]);
}

function createCustomerHandler($input) {
    $store = getCustomerStore();
    $customer = $store->createCustomer(
        $input['username'] ?? '',
        $input['password'] ?? '',
        $input['name'] ?? '',
        $input['max_tunnels'] ?? 1
    );

    echo json_encode(['success' => true, 'message' => 'Pelanggan berhasil dibuat', 'data' => $customer]);
}

function updateCustomerHandler($input) {
    if (empty($input['username'])) {
        throw new Exception('Username wajib diisi');
    }

    $data = [];
    foreach (['name', 'max_tunnels', 'active', 'password'] as $field) {
        if (array_key_exists($field, $input)) {
            $data[$field] = $input[$field];
        }
    }

    $customer = getCustomerStore()->updateCustomer($input['username'], $data);
    echo json_encode(['success' => true, 'message' => 'Data pelanggan diperbarui', 'data' => $customer]);
}

function deleteCustomerHandler($input) {
    if (empty($input['username'])) {
        throw new Exception('Username wajib diisi');
    }

    getCustomerStore()->deleteCustomer($input['username']);
    echo json_encode(['success' => true, 'message' => 'Pelanggan dihapus. Tunnel miliknya menjadi milik admin.']);
}

function assignTunnelHandler($input) {
    $tunnelName = trim($input['tunnel_name'] ?? '');
    $owner = trim($input['owner'] ?? '');

    if ($tunnelName === '') {
        throw new Exception('Nama tunnel wajib diisi');
    }

    $store = getCustomerStore();
    if ($owner !== '' && !$store->getCustomer($owner)) {
        throw new Exception('Pelanggan tujuan tidak ditemukan');
    }

    $mikrotik = new MikroTikAPI();
    $secrets = $mikrotik->getPPPSecrets();
    $exists = false;
    foreach ((array)$secrets as $secret) {
        if (($secret['name'] ?? '') === $tunnelName) {
            $exists = true;
            break;
        }
    }
    if (!$exists) {
        throw new Exception('Tunnel tidak ditemukan di MikroTik');
    }

    $store->setTunnelOwner($tunnelName, $owner);
    echo json_encode(['success' => true, 'message' => $owner === '' ? 'Tunnel dikembalikan ke admin' : 'Tunnel diberikan ke ' . $owner]);
}
?>
