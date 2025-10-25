<?php
session_start();
include 'config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user info
$sql = "SELECT full_name, contact, profile_pic FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Upload new profile picture
if (isset($_POST['upload'])) {
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === 0) {
        $targetDir = "img/";
        $fileName = uniqid() . "_" . basename($_FILES["profile_pic"]["name"]);
        $targetFile = $targetDir . $fileName;
        $imageFileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($imageFileType, $allowed)) {
            if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $targetFile)) {
                $update = $conn->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
                $update->bind_param("si", $fileName, $user_id);
                $update->execute();
                $_SESSION['profile_pic'] = $fileName;
                header("Location: profile.php?upload=success");
                exit();
            } else {
                $error = "Error uploading the file.";
            }
        } else {
            $error = "Only JPG, JPEG, PNG & GIF files are allowed.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>

    <!-- Header -->
    <section id="header">
        <div class="logo">
            <a href="dashboard.php"><img src="img/logo.png" alt=""></a>
        </div>
        <li><a href="logout.php"><button class="btn">Logout</button></a></li>
    </section>

    <!-- Sidebar -->
    <section id="sidebar">
        <div class="nav-wrapper">
            <a href="dashboard.php"><div class="navbar"><i class="fa-solid fa-house"></i><h6>Dashboard</h6></div></a>
            <a href="fleet&Dispatch.php"><div class="navbar"><i class="fa-solid fa-truck-monster"></i><h6>Fleet & Dispatch</h6></div></a>
            <a href="transportation.php"><div class="navbar"><i class="fa-solid fa-truck-front"></i><h6>Transportation</h6></div></a>
            <a href="reports.php"><div class="navbar"><i class="fa-solid fa-chart-column"></i><h6>Reports</h6></div></a>
            <a href="profile.php"><div class="navbar active"><i class="fa-solid fa-user"></i><h6>Profile</h6></div></a>
        </div>
    </section>

    <!-- Main Content -->
    <main class="main-content">
      <div class="profile-container">
        <div class="profile-card">
          <h2>Profile / Settings</h2>
          <p>Update your personal and vehicle information below.</p>

          <!-- Profile Picture Section -->
          <div class="profile-img">
              <img src="img/<?php echo htmlspecialchars($user['profile_pic'] ?? 'default.png'); ?>" alt="Profile Picture">
          </div>

          <form method="post" enctype="multipart/form-data">
              <input type="file" name="profile_pic" accept="image/*">
              <button type="submit" name="upload" class="save-btn">Upload Picture</button>
          </form>
          <?php if (isset($_GET['upload'])) echo "<p style='color:green;'>Profile picture updated!</p>"; ?>
          <?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>
        </div>

        <!-- Personal Info Form -->
        <form class="profile-form">
          <div class="form-section">
            <h3><i class="fas fa-id-card"></i> Personal Information</h3>
            <label for="name">Full Name:</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['full_name']); ?>">

            <label for="contact">Contact Number:</label>
            <input type="text" id="contact" name="contact" value="<?php echo htmlspecialchars($user['contact']); ?>">
          </div>

          <div class="form-section">
            <h3><i class="fas fa-lock"></i> Change Password</h3>
            <label for="currentPassword">Current Password:</label>
            <input type="password" id="currentPassword" name="currentPassword">

            <label for="newPassword">New Password:</label>
            <input type="password" id="newPassword" name="newPassword">

            <label for="confirmPassword">Confirm Password:</label>
            <input type="password" id="confirmPassword" name="confirmPassword">
          </div>

          <div class="form-buttons">
            <button type="submit" class="save-btn">Save Changes</button>
            <button type="reset" class="cancel-btn">Cancel</button>
          </div>
        </form>
      </div>
    </main>

</body>
</html>
