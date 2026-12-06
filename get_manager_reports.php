<?php
require_once __DIR__ . "/api_common.php";
app_cors();

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "GET") {
    app_json(405, ["success" => false, "message" => "طريقة الطلب غير مسموحة"]);
}

app_session();
if (empty($_SESSION["manager_authenticated"]) || $_SESSION["manager_authenticated"] !== true) {
    app_json(401, ["success" => false, "message" => "يجب تسجيل دخول الإدارة العليا أولاً"]);
}

try {
    $conn = app_db();
    $sql = "
        SELECT
            depositId, code, guestName, guestPhone, guestIdNumber, docType,
            location, serviceType, baggageCount, status, updatedBy,
            employeeNumber, updateTimestamp, createdAt
        FROM manager_reports_view
        ORDER BY depositId DESC
    ";
    $result = $conn->query($sql);
    $rows = [];
    while ($row = $result->fetch_assoc()) $rows[] = $row;
    $conn->close();
    app_json(200, ["success" => true, "count" => count($rows), "data" => $rows]);
} catch (Throwable $e) {
    error_log("get_manager_reports: " . $e->getMessage());
    app_json(500, ["success" => false, "message" => "تعذر تحميل التقارير. تأكدي من أن manager_reports_view موجود ويحتوي الأعمدة المطلوبة."]);
}
?>
