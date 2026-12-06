<?php
declare(strict_types=1);
require_once __DIR__ . "/config.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, no-cache, must-revalidate");

$APP_ALLOWED_ORIGINS = [
    "https://rafajmeel.alwaysdata.net",
    "https://shamsya-alkhaldi.github.io", // <-- أضيفي هذا السطر هنا
    "http://127.0.0.1:5500",
    "http://localhost:5500",
    "http://127.0.0.1:2222"
];

function app_cors(): void {
    global $APP_ALLOWED_ORIGINS;
    $origin = $_SERVER["HTTP_ORIGIN"] ?? "";

    // Same-origin GET requests may omit Origin; allow them.
    if ($origin !== "" && !in_array($origin, $APP_ALLOWED_ORIGINS, true)) {
        app_json(403, ["success" => false, "message" => "المصدر غير مسموح"]);
    }

    if ($origin !== "") {
        header("Access-Control-Allow-Origin: " . $origin);
        header("Access-Control-Allow-Credentials: true");
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
        header("Access-Control-Allow-Headers: Content-Type");
        header("Vary: Origin");
    }

    if (($_SERVER["REQUEST_METHOD"] ?? "") === "OPTIONS") {
        http_response_code(204);
        exit;
    }
}

function app_json(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function app_db(): mysqli {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset("utf8mb4");
    return $conn;
}

function app_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $isHttps = (
        (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ||
        (($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https")
    );
    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "secure" => true,
        "httponly" => true,
        "samesite" => "None"
    ]);
    session_start();
}
