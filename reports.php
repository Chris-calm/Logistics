<?
session_start();
include 'config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="..." crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>
    <section id="header">
        <div class="logo">
            <a href="dashboard.php">
                <img src="img/logo.png" alt="">
            </a>
        </div>

        <li>
            <a href="logout.php">
                <button class="btn">Logout</button>
            </a>
        </li>
    </section>

    <section id="sidebar">
        <div class="nav-wrapper">
            <a href="dashboard.php">
                <div class="navbar">
                    <i class="fa-solid fa-house"></i>
                    <h6>Dashboard</h6>
                </div>
            </a>

            <a href="fleet&Dispatch.php">
                <div class="navbar">
                    <i class="fa-solid fa-truck-monster"></i>
                    <h6>Fleet & Dispatch</h6>
                </div>
            </a>

            <a href="transportation.php">
                <div class="navbar">
                    <i class="fa-solid fa-truck-front"></i>
                    <h6>Transportation</h6>
                </div>
            </a>

            <a href="reports.php">
                <div class="navbar active">
                    <i class="fa-solid fa-chart-column"></i>
                    <h6>Reports</h6>
                </div>
            </a>

            <a href="profile.php">
                <div class="navbar">
                    <i class="fa-solid fa-user"></i>
                    <h6>Profile</h6>
                </div>
            </a>
        </div>
    </section>
    
    <!-- ===== REPORTS SECTION ===== -->
<section id="reports-section">
    <div class="reports-container">

        <!-- Driver Performance Report -->
        <div class="report-card">
        <h3>Driver Performance Report</h3>
        <table class="report-table">
            <thead>
            <tr>
                <th>Trip ID</th>
                <th>Completed Trips</th>
                <th>On-Time Rate</th>
                <th>Incidents</th>
                <th>Fuel Efficiency (km/L)</th>
                <th>Admin Feedback</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td>#330</td>
                <td>10</td>
                <td>95%</td>
                <td>None</td>
                <td>8.2</td>
                <td>Excellent performance</td>
            </tr>
            <tr>
                <td>#331</td>
                <td>8</td>
                <td>90%</td>
                <td>1 minor delay</td>
                <td>7.8</td>
                <td>Good, maintain punctuality</td>
            </tr>
            </tbody>
        </table>
        </div>

        <!-- Trip Summary Reports -->
        <div class="report-card">
        <h3>Trip Summary Reports</h3>
        <table class="report-table">
            <thead>
            <tr>
                <th>Date</th>
                <th>Origin</th>
                <th>Destination</th>
                <th>Distance (km)</th>
                <th>Trip Cost (₱)</th>
                <th>Delivery Status</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td>October 10, 2025</td>
                <td>Davao City</td>
                <td>Cagayan de Oro</td>
                <td>320</td>
                <td>₱4,800</td>
                <td>Delivered</td>
            </tr>
            <tr>
                <td>October 15, 2025</td>
                <td>Davao City</td>
                <td>Cebu City</td>
                <td>420</td>
                <td>₱6,200</td>
                <td>In Transit</td>
            </tr>
            </tbody>
        </table>
        <div class="report-actions">
            <button class="btn-download" onclick="downloadReport('pdf')">
            <i class="fa-solid fa-file-pdf"></i> Download PDF
            </button>
            <button class="btn-download" onclick="downloadReport('csv')">
            <i class="fa-solid fa-file-csv"></i> Download CSV
            </button>
        </div>
        </div>

        <!-- Cost Analysis Overview -->
        <div class="report-card">
        <h3>Cost Analysis Overview</h3>
        <canvas id="costChart" width="400" height="200"></canvas>
        </div>

    </div>
</section>

    
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
  // Cost Analysis Chart
    const ctx = document.getElementById('costChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
        labels: ['Trip #330', 'Trip #331', 'Trip #332'],
        datasets: [
            {
            label: 'Estimated Cost (₱)',
            data: [5000, 6200, 4500],
            backgroundColor: 'rgba(54, 162, 235, 0.6)'
            },
            {
            label: 'Actual Cost (₱)',
            data: [4800, 6500, 4700],
            backgroundColor: 'rgba(255, 99, 132, 0.6)'
            }
        ]
        },
        options: {
        responsive: true,
        scales: {
            y: { beginAtZero: true }
        }
        }
    });

    // Simulated download function
    function downloadReport(type) {
        alert(`Downloading ${type.toUpperCase()} report...`);
    }
</script>
</body>
</html>       