<?php
// --- Database Connection ---
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "logistics2";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

// --- Get search term ---
$search = $_GET['query'] ?? '';

$results = [];

if (!empty($search)) {
  $searchTerm = "%" . $conn->real_escape_string($search) . "%";

  // Search across multiple tables
  $sql = "
    SELECT 'drivers' AS source, id, name AS title, CONCAT('Driver: ', name) AS description FROM drivers WHERE name LIKE ?
    UNION
    SELECT 'users' AS source, id, username AS title, CONCAT('User: ', username) AS description FROM users WHERE username LIKE ?
    UNION
    SELECT 'reports' AS source, id, report_title AS title, CONCAT('Report: ', report_title) AS description FROM reports_table WHERE report_title LIKE ?
    UNION
    SELECT 'vehicles' AS source, id, plate_number AS title, CONCAT('Vehicle: ', plate_number) AS description FROM vehicles WHERE plate_number LIKE ?
    LIMIT 50;
  ";

  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ssss", $searchTerm, $searchTerm, $searchTerm, $searchTerm);
  $stmt->execute();
  $results = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Search Results</title>
  <link rel="stylesheet" href="css/app.css">
  <style>
    .search-results {
      padding: 30px;
    }
    .search-results h2 {
      margin-bottom: 20px;
      font-size: 22px;
    }
    .search-item {
      background: #fff;
      padding: 15px;
      border-radius: 10px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      margin-bottom: 15px;
      transition: transform 0.1s;
    }
    .search-item:hover {
      transform: scale(1.01);
    }
    .search-item a {
      text-decoration: none;
      color: #333;
      font-weight: bold;
    }
    .search-item small {
      display: block;
      color: #666;
      margin-top: 4px;
    }
  </style>
</head>
<body>

<div class="search-results">
  <h2>Search Results for "<?= htmlspecialchars($search) ?>"</h2>

  <?php if (!empty($search) && $results->num_rows > 0): ?>
    <?php while ($row = $results->fetch_assoc()): ?>
      <div class="search-item">
        <a href="<?= $row['source'] ?>.php?id=<?= $row['id'] ?>">
          <?= htmlspecialchars($row['title']) ?>
        </a>
        <small><?= htmlspecialchars($row['description']) ?></small>
      </div>
    <?php endwhile; ?>
  <?php else: ?>
    <p>No results found.</p>
  <?php endif; ?>
</div>

</body>
</html>
