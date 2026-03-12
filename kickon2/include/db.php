<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'kickon2');
define('BASE_URL', '/kickon2');         // change if deployed elsewhere
define('UPLOAD_DIR', __DIR__ . '/../uploads/products/');
define('UPLOAD_URL', BASE_URL . '/uploads/products/');

function getDB() {
    static $conn = null;
    if ($conn && $conn->ping()) return $conn;
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) die('DB Error: ' . $conn->connect_error);
    $conn->set_charset('utf8mb4');
    return $conn;
}

function startSession() {
    if (session_status() === PHP_SESSION_NONE) session_start();
}

function isLoggedIn(): bool {
    startSession();
    return !empty($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/pages/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    $db   = getDB();
    $id   = (int)$_SESSION['user_id'];
    $stmt = $db->prepare('SELECT id,first_name,last_name,email,mobile,address FROM users WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function cartCount(): int {
    if (!isLoggedIn()) return 0;
    $db   = getDB();
    $uid  = (int)$_SESSION['user_id'];
    $stmt = $db->prepare('SELECT COALESCE(SUM(quantity),0) FROM cart WHERE user_id=?');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    return (int)$stmt->get_result()->fetch_row()[0];
}
function removeFromCartDB(int $productId): bool {
    startSession();

    if (empty($_SESSION['user_id'])) {
        return false;
    }

    $db  = getDB();
    $uid = (int) $_SESSION['user_id'];
    $pid = (int) $productId;

    $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $uid, $pid);

    return $stmt->execute();
}

function productImageTag(array $p, string $style = 'width:100%;height:100%;object-fit:cover;'): string {
    if (!empty($p['image_path']) && file_exists(UPLOAD_DIR . $p['image_path'])) {
        return '<img src="' . UPLOAD_URL . htmlspecialchars($p['image_path']) . '" alt="' . htmlspecialchars($p['name']) . '" style="' . $style . '">';
    }
    // Fallback placeholder
    return '<img src="' . BASE_URL . '/assets/img/placeholder.svg" alt="' . htmlspecialchars($p['name']) . '" style="' . $style . '">';
}

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function fmt(float $n): string { return '₹' . number_format($n, 0, '.', ','); }
