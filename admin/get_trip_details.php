<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "logistics2";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

if (isset($_GET['trip_id'])) {
  $trip_id = intval($_GET['trip_id']);
  $sql = "
    SELECT t.*, d.driver_name, v.vehicle_name
    FROM trips t
    LEFT JOIN drivers d ON t.driver_id = d.driver_id
    LEFT JOIN vehicles v ON t.vehicle_id = v.vehicle_id
    WHERE t.trip_id = $trip_id
  ";
  $result = $conn->query($sql);
  echo $result->num_rows > 0 ? json_encode($result->fetch_assoc()) : json_encode(['error' => 'Trip not found']);
}
$conn->close();
?>
