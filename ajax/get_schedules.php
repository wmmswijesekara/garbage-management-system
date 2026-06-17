<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

$area_id = (int)($_GET['area_id'] ?? 0);
if ($area_id <= 0) { echo '[]'; exit; }

$db   = getDB();
$stmt = $db->prepare(
    'SELECT schedule_id, collection_day, TIME_FORMAT(collection_time, "%h:%i %p") AS collection_time, frequency
     FROM collection_schedules WHERE area_id = ?
     ORDER BY FIELD(collection_day,"Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday")'
);
$stmt->bind_param('i', $area_id);
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
