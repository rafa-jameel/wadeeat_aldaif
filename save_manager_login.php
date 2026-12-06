<?php

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

$allowedOrigins = [
    "http://127.0.0.1:5500",
    "http://127.0.0.1:2222"
];

$origin = $_SERVER["HTTP_ORIGIN"] ?? "";

if (in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: " . $origin);
    header("Access-Control-Allow-Credentials: true");
    header("Access-Control-Allow-Methods: POST, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type");
}

header("Vary: Origin");

function respond($status, $success, $message) {
    http_response_code($status);
    echo json_encode([
        "success" => $success,
        "message" => $message
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!in_array($origin, $allowedOrigins, true)) {
    respond(403, false, "المصدر غير مسموح");
}

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(405, false, "طريقة الطلب غير مسموحة");
}

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "secure" => true,
    "httponly" => true,
    "samesite" => "None"
]);

session_start();

$enteredPassword = $_POST["password"] ?? "";
$managerPassword = "Admin@2026";

$isCorrect = (
    $enteredPassword !== "" &&
    hash_equals($managerPassword, $enteredPassword)
);

// بيانات قاعدة البيانات
$host = "mysql-rafajmeel.alwaysdata.net";
$username = "rafajmeel";
$password = "raFA1426@";
$dbname = "rafajmeel_wadeeat_aldaif";

try {

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $conn = new mysqli(
        $host,
        $username,
        $password,
        $dbname
    );

    $conn->set_charset("utf8mb4");

    $managerName = "الإدارة العليا";

    $loginStatus = $isCorrect
        ? "success"
        : "failed";

    $ipAddress = $_SERVER["REMOTE_ADDR"] ?? null;

    $userAgent = substr(
        $_SERVER["HTTP_USER_AGENT"] ?? "",
        0,
        255
    );

    // تسجيل جميع المحاولات، سواء نجحت أو فشلت
    $stmt = $conn->prepare("
        INSERT INTO manager_login_logs
        (
            manager_name,
            login_at,
            ip_address,
            user_agent,
            login_status
        )
        VALUES (?, NOW(), ?, ?, ?)
    ");

    $stmt->bind_param(
        "ssss",
        $managerName,
        $ipAddress,
        $userAgent,
        $loginStatus
    );

    $stmt->execute();
    $stmt->close();
    $conn->close();

    if (!$isCorrect) {
        unset($_SESSION["manager_authenticated"]);
        respond(401, false, "كلمة المرور غير صحيحة");
    }

    session_regenerate_id(true);

    $_SESSION["manager_authenticated"] = true;
    $_SESSION["manager_name"] = $managerName;

    respond(
        200,
        true,
        "تم تسجيل دخول الإدارة العليا بنجاح"
    );

} catch (Throwable $e) {

    error_log("Manager login error: " . $e->getMessage());

    respond(
        500,
        false,
        "تعذر تسجيل المحاولة في قاعدة البيانات"
    );
}