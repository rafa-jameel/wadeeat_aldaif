<?php
require_once __DIR__ . "/api_common.php";
app_cors();

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    app_json(405, ["success" => false, "message" => "طريقة الطلب غير مسموحة"]);
}

app_session();
if (!empty($_SESSION["staff_authenticated"]) && $_SESSION["staff_authenticated"] === true) {
    $staffName = $_SESSION["staff_name"];
    $employeeNumber = $_SESSION["employee_number"];
} elseif (!empty($_SESSION["manager_authenticated"]) && $_SESSION["manager_authenticated"] === true) {
    $staffName = "مدير النظام (الإدارة العليا)";
    $employeeNumber = "MANAGER";
} else {
    $staffName = trim($_POST["staff_name"] ?? $_POST["updated_by"] ?? "");
    $employeeNumber = trim($_POST["employee_number"] ?? "");
    if ($staffName === "") {
        app_json(401, ["success" => false, "message" => "بيانات المسؤول غير مكتملة"]);
    }
    if ($employeeNumber === "") {
        $employeeNumber = "000000";
    }
}

$ticket = trim($_POST["ticket_code"] ?? "");
$newStatus = trim($_POST["status_update"] ?? "");
if ($ticket === "" || $newStatus === "") {
    app_json(400, ["success" => false, "message" => "رمز الوديعة والحالة مطلوبان"]);
}

$conn = null;
try {
    $conn = app_db();
    $conn->begin_transaction();

    $stmt = $conn->prepare("SELECT id, guest_name FROM deposits WHERE ticket_code = ? LIMIT 1 FOR UPDATE");
    $stmt->bind_param("s", $ticket);
    $stmt->execute();
    $deposit = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$deposit) {
        $conn->rollback();
        $conn->close();
        app_json(404, ["success" => false, "message" => "الوديعة غير موجودة في قاعدة البيانات"]);
    }

    $depositId = (int)$deposit["id"];
    $guestName = $deposit["guest_name"];

    $stmt = $conn->prepare("UPDATE deposits SET status_text = ? WHERE id = ?");
    $stmt->bind_param("si", $newStatus, $depositId);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("
        INSERT INTO staff_updates
        (deposit_id, guest_name, staff_name, employee_number, status_update, updated_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("issss", $depositId, $guestName, $staffName, $employeeNumber, $newStatus);
    $stmt->execute();
    $updateId = $conn->insert_id;
    $stmt->close();

    $stmt = $conn->prepare("SELECT updated_at FROM staff_updates WHERE id = ?");
    $stmt->bind_param("i", $updateId);
    $stmt->execute();
    $update = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $conn->commit();
    $conn->close();

    app_json(200, [
        "success" => true,
        "message" => "تم تحديث حالة الوديعة بنجاح",
        "updated_by" => $staffName,
        "staff_name" => $staffName,
        "employee_number" => $employeeNumber,
        "updated_at" => $update["updated_at"] ?? null
    ]);
} catch (Throwable $e) {
    if ($conn instanceof mysqli) {
        try { $conn->rollback(); $conn->close(); } catch (Throwable $ignored) {}
    }
    error_log("save_staff_update: " . $e->getMessage());
    app_json(500, ["success" => false, "message" => "تعذر تحديث الحالة: " . $e->getMessage()]);
}
?>