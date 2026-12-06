<?php
require_once __DIR__ . "/api_common.php";
app_cors();

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "GET") {
    app_json(405, ["success" => false, "message" => "طريقة الطلب غير مسموحة"]);
}

try {
    $conn = app_db();
    $sql = "
        SELECT
            d.id,
            d.ticket_code AS code,
            d.guest_name AS guestName,
            d.guest_phone AS guestPhone,
            d.guest_id_number AS guestIdNumber,
            d.deposit_location AS location,
            d.service_type AS serviceType,
            d.baggage_count AS baggageCount,
            d.status_text AS status,
            COALESCE(su.staff_name, 'النظام (إنشاء الحجز)') AS updatedBy,
            su.employee_number AS employeeNumber,
            su.updated_at AS updateTimestamp,
            d.created_at AS createdAt
        FROM deposits d
        LEFT JOIN staff_updates su
          ON su.id = (
            SELECT MAX(su2.id)
            FROM staff_updates su2
            WHERE su2.deposit_id = d.id
          )
        ORDER BY d.id DESC
    ";
    $result = $conn->query($sql);
    $rows = [];
    while ($row = $result->fetch_assoc()) $rows[] = $row;
    $conn->close();
    app_json(200, ["success" => true, "count" => count($rows), "data" => $rows]);
} catch (Throwable $e) {
    error_log("get_deposits: " . $e->getMessage());
    app_json(500, ["success" => false, "message" => "تعذر تحميل الحجوزات: " . $e->getMessage()]);
}
?>