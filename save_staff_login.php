<?php
require_once __DIR__ . "/api_common.php";
app_cors();

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    app_json(405, ["success" => false, "message" => "طريقة الطلب غير مسموحة"]);
}

$name = trim($_POST["staff_name"] ?? "");
$number = trim($_POST["employee_number"] ?? "");
$loginPassword = (string)($_POST["password"] ?? "");

if ($name === "" || mb_strlen($name) > 150 || !preg_match('/^[0-9]{6}$/', $number) || $loginPassword === "") {
    app_json(400, ["success" => false, "message" => "تأكدي من الاسم والرقم الوظيفي وكلمة المرور"]);
}

// كلمة مرور دخول المسؤولين المعتمدة في المشروع.
if (!hash_equals("Test@123456", $loginPassword)) {
    app_json(401, ["success" => false, "message" => "كلمة المرور غير صحيحة"]);
}

try {
    $conn = app_db();

    $stmt = $conn->prepare("INSERT INTO staff_logins (staff_name, employee_number) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $number);
    $stmt->execute();
    $stmt->close();
    $conn->close();

    app_session();
    session_regenerate_id(true);
    $_SESSION["staff_name"] = $name;
    $_SESSION["employee_number"] = $number;
    $_SESSION["staff_authenticated"] = true;

    app_json(200, [
        "success" => true,
        "message" => "تم تسجيل الدخول بنجاح",
        "staff_name" => $name,
        "employee_number" => $number
    ]);
} catch (Throwable $e) {
    error_log("save_staff_login: " . $e->getMessage());
    app_json(500, ["success" => false, "message" => "تعذر تسجيل دخول المسؤول أو حفظ سجله"]);
}
?>