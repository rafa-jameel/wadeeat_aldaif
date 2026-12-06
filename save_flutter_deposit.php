<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

function respond($status, $success, $message) {
    http_response_code($status);
    echo json_encode([
        "success" => $success,
        "message" => $message
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(405, false, "طريقة الطلب غير مسموحة");
}

$code = trim($_POST["ticket_code"] ?? "");
$name = trim($_POST["guest_name"] ?? "");
$phone = trim($_POST["guest_phone"] ?? "");
$identity = trim($_POST["guest_id_number"] ?? "");
$docType = trim($_POST["doc_type"] ?? "");
$method = trim($_POST["service_type"] ?? "");
$location = trim($_POST["deposit_location"] ?? "");
$bags = trim($_POST["baggage_count"] ?? "");

if (
    $code === "" || $name === "" || $phone === "" ||
    $identity === "" || $method === "" ||
    $location === "" || $bags === ""
) {
    respond(400, false, "يرجى إكمال بيانات الحجز");
}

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

    // التحقق من وجود الحجز مسبقاً
    $check = $conn->prepare(
        "SELECT guest_name, guest_phone, guest_id_number,
                doc_type, service_type, deposit_location,
                baggage_count
         FROM deposits
         WHERE ticket_code = ?
         LIMIT 1"
    );

    $check->bind_param("s", $code);
    $check->execute();

    $existing = $check->get_result()->fetch_assoc();
    $check->close();

    if ($existing) {

        $sameBooking =
            $existing["guest_name"] === $name &&
            $existing["guest_phone"] === $phone &&
            $existing["guest_id_number"] === $identity &&
            ($existing["doc_type"] ?? "") === $docType &&
            $existing["service_type"] === $method &&
            $existing["deposit_location"] === $location &&
            (string)$existing["baggage_count"] === $bags;

        $conn->close();

        if ($sameBooking) {
            respond(200, true, "الحجز محفوظ مسبقاً بنجاح");
        }

        respond(409, false, "رمز الحجز مستخدم مسبقاً");
    }

    // حفظ الحجز الجديد
    $stmt = $conn->prepare(
        "INSERT INTO deposits
        (
            ticket_code,
            guest_name,
            guest_phone,
            guest_id_number,
            doc_type,
            service_type,
            deposit_location,
            baggage_count,
            status_text
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    $status = "طلب مسجل";

    $stmt->bind_param(
        "sssssssss",
        $code,
        $name,
        $phone,
        $identity,
        $docType,
        $method,
        $location,
        $bags,
        $status
    );

    $stmt->execute();

    $stmt->close();
    $conn->close();

    respond(200, true, "تم حفظ الحجز بنجاح");

} catch (Throwable $e) {

    error_log("Flutter deposit error: " . $e->getMessage());

    respond(500, false, "تعذر حفظ الحجز");
}