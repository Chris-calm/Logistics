<?php
// --- DATABASE CONNECTION ---
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "logistics2";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

// --- FILTER HANDLING ---
$where = [];
if (!empty($_GET['search'])) {
  $search = $conn->real_escape_string($_GET['search']);
  $where[] = "(t.destination LIKE '%$search%' OR v.vehicle_name LIKE '%$search%' OR d.driver_name LIKE '%$search%')";
}
if (!empty($_GET['driver'])) {
  $driver = $conn->real_escape_string($_GET['driver']);
  $where[] = "d.driver_name LIKE '%$driver%'";
}
if (!empty($_GET['vehicle'])) {
  $vehicle = $conn->real_escape_string($_GET['vehicle']);
  $where[] = "v.vehicle_name LIKE '%$vehicle%'";
}
if (!empty($_GET['date'])) {
  $date = $conn->real_escape_string($_GET['date']);
  $where[] = "t.trip_date = '$date'";
}
$whereSQL = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// --- MAIN QUERY ---
$sql = "
  SELECT 
    t.trip_id, 
    d.name AS driver_name,
    v.model AS vehicle_model, 
    t.destination, 
    t.trip_date, 
    t.trip_time,
    t.status, 
    t.distance_km, 
    t.fuel_used
FROM trips t
LEFT JOIN drivers d ON t.driver_id = d.driver_id
LEFT JOIN vehicles v ON t.vehicle_id = v.vehicle_id
ORDER BY t.trip_date DESC
";

$result = $conn->query($sql);

// --- OUTPUT CSV ---
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=trip_records.csv');

$output = fopen('php://output', 'w');
fputcsv($output, ['Date', 'Destination', 'Vehicle', 'Driver', 'Distance (km)', 'Fuel Used (L)', 'Status']);

if ($result && $result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    fputcsv($output, $row);
  }
}

fclose($output);
$conn->close();
exit;
?>
