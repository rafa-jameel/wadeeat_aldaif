<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

$servername = "mysql-rafajmeel.alwaysdata.net";
$username = "rafajmeel";
$password = "raFA1426@";
$dbname = "rafajmeel_wadeeat_aldaif";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "فشل الاتصال: " . $conn->connect_error]));
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// 1. حفظ طلب إيداع مستخدم جديد (الجدول الأول: users_deposits)
if ($action == 'save_deposit') {
    $ticket_code     = $_POST['ticket_code'] ?? '';
    $guest_name      = $_POST['guest_name'] ?? '';
    $doc_type        = $_POST['doc_type'] ?? '';
    $doc_number      = $_POST['doc_number'] ?? '';
    $country_code    = $_POST['country_code'] ?? '';
    $guest_phone     = $_POST['guest_phone'] ?? '';
    $delivery_method = $_POST['delivery_method'] ?? '';
    $locker_location = $_POST['locker_location'] ?? '';
    $baggage_count   = $_POST['baggage_count'] ?? '';

    $sql = "INSERT INTO users_deposits 
            (ticket_code, guest_name, doc_type, doc_number, country_code, guest_phone, delivery_method, locker_location, baggage_count) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssssss", $ticket_code, $guest_name, $doc_type, $doc_number, $country_code, $guest_phone, $delivery_method, $locker_location, $baggage_count);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "تم حفظ بيانات الضيف بنجاح", "id" => $stmt->insert_id]);
    } else {
        echo json_encode(["status" => "error", "message" => "خطأ: " . $stmt->error]);
    }
    $stmt->close();
}

// 2. تحديث الحالة من قبل المسؤول (الجدول الثاني: staff_updates)
elseif ($action == 'update_status') {
    $deposit_id      = $_POST['deposit_id'] ?? 0;
    $guest_name      = $_POST['guest_name'] ?? '';
    $staff_name      = $_POST['staff_name'] ?? '';
    $employee_number = $_POST['employee_number'] ?? '';
    $status_update   = $_POST['status_update'] ?? '';

    $sql = "INSERT INTO staff_updates (deposit_id, guest_name, staff_name, employee_number, status_update) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issss", $deposit_id, $guest_name, $staff_name, $employee_number, $status_update);

    if ($stmt->execute()) {
        $updateMain = $conn->prepare("UPDATE users_deposits SET current_status = ? WHERE id = ?");
        $updateMain->bind_param("si", $status_update, $deposit_id);
        $updateMain->execute();
        $updateMain->close();

        echo json_encode(["status" => "success", "message" => "تم تحديث الحالة وتسجيل وقت التحديث"]);
    } else {
        echo json_encode(["status" => "error", "message" => "خطأ في التحديث: " . $stmt->error]);
    }
    $stmt->close();
}

// 3. جلب قائمة الطلبات والتحديثات الزمنية للمدير (الجدول الثالث: manager_monitoring)
elseif ($action == 'get_manager_list') {
    $result = $conn->query("SELECT * FROM manager_monitoring");
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    echo json_encode(["status" => "success", "data" => $rows]);
}

$conn->close();
?>