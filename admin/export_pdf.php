<?php
require('fpdf/fpdf.php');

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
    t.trip_date, 
    t.destination, 
    v.vehicle_name, 
    d.driver_name, 
    t.distance_km, 
    t.fuel_used, 
    t.status
  FROM trips t
  LEFT JOIN drivers d ON t.driver_id = d.driver_id
  LEFT JOIN vehicles v ON t.vehicle_id = v.vehicle_id
  $whereSQL
  ORDER BY t.trip_date DESC
";

$result = $conn->query($sql);

// --- CREATE PDF ---
$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial','B',16);
$pdf->Cell(0,10,'Trip Records Report',0,1,'C');
$pdf->Ln(5);

$pdf->SetFont('Arial','B',12);
$pdf->Cell(25,10,'Date',1);
$pdf->Cell(45,10,'Destination',1);
$pdf->Cell(30,10,'Vehicle',1);
$pdf->Cell(30,10,'Driver',1);
$pdf->Cell(25,10,'Distance',1);
$pdf->Cell(25,10,'Fuel',1);
$pdf->Cell(20,10,'Status',1);
$pdf->Ln();

$pdf->SetFont('Arial','',11);
if ($result && $result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $pdf->Cell(25,10,$row['trip_date'],1);
    $pdf->Cell(45,10,$row['destination'],1);
    $pdf->Cell(30,10,$row['vehicle_name'],1);
    $pdf->Cell(30,10,$row['driver_name'],1);
    $pdf->Cell(25,10,$row['distance_km'],1);
    $pdf->Cell(25,10,$row['fuel_used'],1);
    $pdf->Cell(20,10,$row['status'],1);
    $pdf->Ln();
  }
} else {
  $pdf->Cell(0,10,'No records found.',1,1,'C');
}

$pdf->Output('D', 'trip_records.pdf');
$conn->close();
exit;
?>
