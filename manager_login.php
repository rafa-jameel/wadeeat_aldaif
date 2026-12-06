<?php
require_once __DIR__ . "/api_common.php";
app_cors();

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    app_json(405, ["success" => false, "message" => "طريقة الطلب غير مسموحة"]);
}

$enteredPassword = (string)($_POST["password"] ?? "");
$correctPassword = "Admin@2026";
$isCorrect = $enteredPassword !== "" && hash_equals($correctPassword, $enteredPassword);

try {
    $conn = app_db();

    $conn->query("
        CREATE TABLE IF NOT EXISTS manager_login_logs (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            manager_name VARCHAR(150) NOT NULL,
            login_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ip_address VARCHAR(45) NULL,
            user_agent VARCHAR(255) NULL,
            login_status VARCHAR(50) NOT NULL DEFAULT 'success'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $managerName = "الإدارة العليا";
    $ip = $_SERVER["REMOTE_ADDR"] ?? null;
    $agent = substr($_SERVER["HTTP_USER_AGENT"] ?? "", 0, 255);
    $status = $isCorrect ? "success" : "failed";

    $stmt = $conn->prepare("
        INSERT INTO manager_login_logs (manager_name, login_at, ip_address, user_agent, login_status)
        VALUES (?, NOW(), ?, ?, ?)
    ");
    $stmt->bind_param("ssss", $managerName, $ip, $agent, $status);
    $stmt->execute();
    $stmt->close();
    $conn->close();

    if (!$isCorrect) app_json(401, ["success" => false, "message" => "كلمة المرور غير صحيحة"]);

    app_session();
    session_regenerate_id(true);
    $_SESSION["manager_authenticated"] = true;
    $_SESSION["manager_name"] = $managerName;

    app_json(200, ["success" => true, "message" => "تم تسجيل دخول الإدارة العليا بنجاح"]);
} catch (Throwable $e) {
    error_log("manager_login: " . $e->getMessage());
    app_json(500, ["success" => false, "message" => "تعذر تسجيل الدخول أو حفظ سجل المدير"]);
}
?>
