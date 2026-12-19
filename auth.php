<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../config/roles.php';

function requireLogin(): void {
    if (empty($_SESSION['user'])) {
        header('Location: index.php?page=login');
        exit;
    }
}

function requireStaff(): void {
    requireLogin();
    if (empty($_SESSION['user']['is_staff'])) {
        header('Location: index.php?page=buku');
        exit;
    }
}

function currentUser(): array {
    return $_SESSION['user'] ?? [];
}

function isStaff(): bool {
    return !empty($_SESSION['user']['is_staff']);
}

function authenticateUser(
    mysqli $conn,
    string $name,
    string $password,
    string $role = 'peminjam'
): ?array {
    $table = $role === 'petugas' ? 'users' : 'pengguna';
    $stmt = $conn->prepare(
        "SELECT id, nama, username, password
         FROM {$table}
         WHERE nama=? OR username=?
         LIMIT 1"
    );
    $stmt->bind_param('ss', $name, $name);
    $stmt->execute();
    $account = $stmt->get_result()->fetch_assoc();
    if (!$account) return null;

    $stored = (string)$account['password'];
    if (!password_verify($password, $stored) && !hash_equals($stored, $password)) {
        return null;
    }
    return $account;
}

function createBorrowerAccount(
    mysqli $conn,
    string $name,
    string $password,
    string $address,
    string $phone
): array {
    $name = trim($name);
    $address = trim($address);
    $phone = trim($phone);
    if ($name === '' || $password === '' || $address === '' || $phone === '') {
        throw new InvalidArgumentException('Semua data akun peminjam wajib diisi.');
    }

    $check = $conn->prepare('SELECT id FROM pengguna WHERE nama=? LIMIT 1');
    $check->bind_param('s', $name);
    $check->execute();
    if ($check->get_result()->fetch_assoc()) {
        throw new RuntimeException('Nama akun sudah digunakan.');
    }

    $username = 'peminjam_' . bin2hex(random_bytes(6));
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $conn->prepare(
        'INSERT INTO pengguna (nama, username, password, alamat, no_hp)
         VALUES (?, ?, ?, ?, ?)'
    );
    $insert->bind_param('sssss', $name, $username, $hash, $address, $phone);
    $insert->execute();

    return [
        'id' => $insert->insert_id,
        'nama' => $name,
        'username' => $username,
        'password' => $hash
    ];
}

function loginUser(array $account, string $role = 'peminjam'): void {
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int)$account['id'],
        'nama' => $account['nama'],
        'username' => $account['username'],
        'is_staff' => $role === 'petugas' && isStaffUserId((int)$account['id'])
    ];
}