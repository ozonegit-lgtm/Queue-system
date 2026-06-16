<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Security กลางของระบบ
|--------------------------------------------------------------------------
| ใช้ได้ทั้ง localhost / LAN / host จริง
| ตอนนี้ยังไม่บังคับ HTTPS
*/

$isLocalhost =
    ($_SERVER['HTTP_HOST'] ?? '') === 'localhost'
    || ($_SERVER['HTTP_HOST'] ?? '') === '127.0.0.1'
    || str_starts_with($_SERVER['HTTP_HOST'] ?? '', 'localhost:')
    || str_starts_with($_SERVER['HTTP_HOST'] ?? '', '192.168.')
    || str_starts_with($_SERVER['HTTP_HOST'] ?? '', '10.')
    || str_starts_with($_SERVER['HTTP_HOST'] ?? '', '172.');

$isHttps =
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    || (($_SERVER['SERVER_PORT'] ?? '') === '443');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        // สำคัญ: ถ้ายังใช้ HTTP ต้องเป็น false ไม่งั้น session อาจหาย
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

// Header ป้องกันพื้นฐาน ใช้กับ HTTP ได้
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

// ยังไม่เปิด HSTS เพราะยังไม่ได้ใช้ HTTPS
// ห้ามเปิด Strict-Transport-Security ตอนยังไม่มี SSL จริง

if (!function_exists('e')) {
    function e($text): string
    {
        return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_validate')) {
    function csrf_validate(): void
    {
        $token = $_POST['csrf_token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? '';

        if (
            empty($_SESSION['csrf_token'])
            || !is_string($token)
            || !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            http_response_code(419);
            exit('คำขอไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่');
        }
    }
}
if (!function_exists('require_login')) {
    function require_login(): void
    {
        if (
            empty($_SESSION['is_login']) ||
            $_SESSION['is_login'] !== true ||
            empty($_SESSION['staff_id'])
        ) {
            $_SESSION['error'] = 'กรุณาเข้าสู่ระบบก่อน';
            header('Location: ../index.php');
            exit;
        }
    }
}

if (!function_exists('require_admin')) {
    function require_admin(): void
    {
        require_login();

        if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            $_SESSION['error'] = 'คุณไม่มีสิทธิ์เข้าหน้านี้';
            header('Location: ../index.php');
            exit;
        }
    }
}

if (!function_exists('require_admin_json')) {
    function require_admin_json(): void
    {
        if (
            empty($_SESSION['is_login']) ||
            $_SESSION['is_login'] !== true ||
            empty($_SESSION['staff_id'])
        ) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'กรุณาเข้าสู่ระบบก่อน',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'คุณไม่มีสิทธิ์ทำรายการนี้',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
}