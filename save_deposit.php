<?php
require_once __DIR__ . "/api_common.php";
app_cors();

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    app_json(405, ["success" => false, "message" => "طريقة الطلب غير مسموحة"]);
}

$raw = file_get_contents("php://input");
file_put_contents(
    __DIR__ . "/deposit_debug.log",
    date("c") . " | RAW: " . $raw . " | POST: " . json_encode($_POST, JSON_UNESCAPED_UNICODE) . PHP_EOL,
    FILE_APPEND
);

$json = is_string($raw) && $raw !== "" ? json_decode($raw, true) : null;
$input = is_array($json) ? array_merge($_POST, $json) : $_POST;

$ticket = trim((string)($input["ticket_code"] ?? $input["code"] ?? ""));
if ($ticket === "") {
    $ticket = "WD-" . random_int(100000, 999999);
}

$name = trim((string)($input["guest_name"] ?? $input["guestName"] ?? "ضيف"));
$phone = trim((string)($input["guest_phone"] ?? $input["guestPhone"] ?? "-"));
$idNumber = trim((string)($input["guest_id_number"] ?? $input["guestIdNumber"] ?? "-"));
$docType = trim((string)($input["doc_type"] ?? $input["docType"] ?? ""));
$service = trim((string)($input["service_type"] ?? $input["serviceType"] ?? "إيداع واستلام شخصي"));
$location = trim((string)($input["deposit_location"] ?? $input["location"] ?? "-"));
$baggage = trim((string)($input["baggage_count"] ?? $input["baggageCount"] ?? "1"));
$status = trim((string)($input["status_text"] ?? $input["status"] ?? "تقديم الطلب"));

try {
    $conn = app_db();

    $check = $conn->prepare("SELECT id FROM deposits WHERE ticket_code = ? LIMIT 1");
    $check->bind_param("s", $ticket);
    $check->execute();
    $exists = $check->get_result()->fetch_assoc();
    $check->close();

    if ($exists) {
        $ticket = "WD-" . random_int(100000, 999999);
    }

    $stmt = $conn->prepare("
        INSERT INTO deposits
        (ticket_code, guest_name, guest_phone, guest_id_number, doc_type,
         service_type, deposit_location, baggage_count, status_text)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        "sssssssss",
        $ticket, $name, $phone, $idNumber, $docType,
        $service, $location, $baggage, $status
    );
    $stmt->execute();
    $id = $stmt->insert_id;
    $stmt->close();
    $conn->close();

    app_json(201, [
        "success" => true,
        "message" => "تم حفظ الحجز في قاعدة البيانات",
        "id" => $id,
        "ticket_code" => $ticket
    ]);
} catch (Throwable $e) {
    file_put_contents(
        __DIR__ . "/deposit_debug.log",
        date("c") . " | ERROR: " . $e->getMessage() . PHP_EOL,
        FILE_APPEND
    );
    error_log("save_deposit: " . $e->getMessage());
    app_json(500, ["success" => false, "message" => "تعذر حفظ الحجز: " . $e->getMessage()]);
}
?>