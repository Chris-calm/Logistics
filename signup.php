<?php
    session_start();
    include 'config.php';
    
    $email_error = "";
    $confirm_error = "";
    
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $create_password = $_POST['create_password'];
        $confirm_password = $_POST['confirm_password'];
    
        // Check confirm password
        if ($create_password !== $confirm_password) {
            $confirm_error = "Passwords do not match!";
        }
    
        // Check if email already exists
        $sql = "SELECT * FROM users WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
    
        if ($result->num_rows > 0) {
            $email_error = "Email already taken!";
        }
    
        // If no errors → insert
        if (empty($email_error) && empty($confirm_error)) {
            $hashedPassword = password_hash($create_password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sss", $username, $email, $hashedPassword);
    
            if ($stmt->execute()) {
                $_SESSION['username'] = $username;
                header("Location: dashboard.php");
                exit();
            }
        }
    }
    ?>
     
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
    <style>
    .input-icon p {
        position: absolute;
        bottom: -10px;      /* place just below input */
        left: 0;
        font-size: 13px;
        margin: 0;
        color: red;
        font-weight: bold;
        }
    </style>
    <section id="header">
        <div class="logo">
            <a href="signup.php">
                <img src="img/logo.png" alt="">
            </a>
        </div>
        <div class="navbar">
        <nav>
            <ul>
                <li><a href="">About Us</a></li>
                <li><a href="">Contact</a></li>
            </ul>
        </nav>
        </div>
    </section>

    <section id="humburger">
        <div class="form SignUp">
            <h1>Sign Up</h1>
            <form action="signup.php" method="post">
            <div class="input-icon">
                <i class="fa fa-user" aria-hidden="true"></i>
                <input type="text" id="username" name="username" placeholder="Username" required>
                    <!-- Error message -->
                    <p class="error">
                    <?php if(!empty($email_error)) echo $email_error; ?>
                </p>
            </div>

            <div class="input-icon">
                <i class="fa fa-envelope" aria-hidden="true"></i>
                <input type="email" id="email" name="email" placeholder="Email" required>
               
            </div>
            
            <div class="input-icon">
                <i class="fa fa-lock" aria-hidden="true"></i>
                <input type="password" id="createPassword" name="create_password" placeholder="Create Password" required>
                 <!-- Error message -->
                 <p style="color: red; font-weight: bold;">
                    <?php if(!empty($confirm_error)) echo $confirm_error; ?>
                </p>
                <img src="img/eye-close.png" id="eyeicon1">  
            </div>

            <div class="input-icon">
               
                <i class="fa fa-lock" aria-hidden="true"></i>
                <input type="password" id="confirmPassword" name="confirm_password" placeholder="Confirm Password" required>
                <img src="img/eye-close.png" id="eyeicon2">  
            </div>

                <button type="submit" class="normal">Sign Up</button>
                <p class="section-1">You have already an account? &nbsp;<a href="login.php"> Sign In</a></p>
            </form>
        </div>

        <div class="vehicle">
            <img src="img/vehicle.png" alt="">
        </div>
  
    <script>
        let eyeicon = document.getElementById("eyeicon");
        let createPassword = document.getElementById("createPassword");
        let confirmPassword = document.getElementById("confirmPassword");

    eyeicon1.onclick = function (){
        if(createPassword.type == "password"){
            createPassword.type = "text";
            eyeicon1.src = "eye-open.png"
        }else {
            createPassword.type = "password"
            eyeicon1.src = "eye-close.png"   
        }
    };

    eyeicon2.onclick = function (){
        if(confirmPassword.type == "password"){
            confirmPassword.type = "text";
            eyeicon2.src = "eye-open.png"
        }else {
            confirmPassword.type = "password"
            eyeicon2.src = "eye-close.png"   
        }
    };
</script>
    </section>
</body>
</html>