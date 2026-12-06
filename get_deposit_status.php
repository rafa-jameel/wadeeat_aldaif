<?php
require_once __DIR__ . "/api_common.php";
app_cors();

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "GET") {
    app_json(405, ["success" => false, "message" => "طريقة الطلب غير مسموحة"]);
}

$ticket = trim($_GET["ticket_code"] ?? "");
if ($ticket === "") app_json(400, ["success" => false, "message" => "رمز التذكرة مطلوب"]);

try {
    $conn = app_db();
    $stmt = $conn->prepare("
        SELECT ticket_code, status_text, created_at
        FROM deposits
        WHERE ticket_code = ?
        LIMIT 1
    ");
    $stmt->bind_param("s", $ticket);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $conn->close();

    if (!$row) app_json(404, ["success" => false, "message" => "الوديعة غير موجودة"]);
    app_json(200, ["success" => true, "data" => $row]);
} catch (Throwable $e) {
    error_log("get_deposit_status: " . $e->getMessage());
    app_json(500, ["success" => false, "message" => "تعذر جلب حالة الوديعة"]);
}
?>
