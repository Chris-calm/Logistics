<?php
session_start();
include 'config.php'; // include the database connection

// Check if login form submitted
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Find user
    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    // If user found
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        // Verify password
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];
            $_SESSION['profile_pic'] = $row['profile_pic'] ?? 'default.png';
        
            // Redirect based on role
            if ($row['role'] === 'admin') {
                header("Location: admin/index.php");
            } elseif ($row['role'] === 'employee') {
                header("Location: employee/index.php");
            } else {
                header("Location: user/index.php");
            }
            exit();
        } else {
            $error = "Incorrect password!";
        }
    } else {
        $error = "No account found with this email!";
    }
}
?>




<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TNVS Logistics - Login</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        @keyframes moveTruck {
            0% {
                transform: translateX(-100%);
            }
            100% {
                transform: translateX(100vw);
            }
        }
        
        @keyframes moveTruckReverse {
            0% {
                transform: translateX(100vw) scaleX(-1);
            }
            100% {
                transform: translateX(-100%) scaleX(-1);
            }
        }
        
        @keyframes float {
            0%, 100% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-20px);
            }
        }
        
        .truck-animation {
            position: absolute;
            font-size: 5rem;
            color: rgba(255, 255, 255, 0.8);
            animation: moveTruck 12s linear infinite;
            filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.3));
        }
        
        .truck-animation:nth-child(2) {
            animation: moveTruckReverse 15s linear infinite;
            animation-delay: 3s;
            top: 50%;
            font-size: 4.5rem;
            color: rgba(255, 255, 255, 0.7);
        }
        
        .truck-animation:nth-child(3) {
            animation: moveTruck 10s linear infinite;
            animation-delay: 6s;
            top: 75%;
            font-size: 4rem;
            color: rgba(255, 255, 255, 0.75);
        }
        
        .login-card {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
        }
        
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .input-focus:focus {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .logo-float {
            animation: float 3s ease-in-out infinite;
        }
        
        .road-line {
            position: absolute;
            width: 100%;
            height: 2px;
            background: repeating-linear-gradient(
                to right,
                rgba(255, 255, 255, 0.3) 0px,
                rgba(255, 255, 255, 0.3) 20px,
                transparent 20px,
                transparent 40px
            );
        }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4 overflow-hidden relative">
    
    <!-- Road Lines -->
    <div class="road-line" style="top: 20%;"></div>
    <div class="road-line" style="top: 50%;"></div>
    <div class="road-line" style="top: 75%;"></div>
    
    <!-- Animated Trucks in Background -->
    <div class="truck-animation" style="top: 20%;">
        <i class="fas fa-truck-moving"></i>
    </div>
    <div class="truck-animation">
        <i class="fas fa-truck"></i>
    </div>
    <div class="truck-animation">
        <i class="fas fa-shipping-fast"></i>
    </div>
    
    <!-- Login Container -->
    <div class="w-full max-w-md relative z-10">
        <!-- Logo Section -->
        <div class="text-center mb-8">
            <div class="inline-block logo-float">
                <div class="w-20 h-20 bg-white rounded-full flex items-center justify-center shadow-2xl mb-4 mx-auto">
                    <i class="fas fa-truck-moving text-4xl text-purple-600"></i>
                </div>
            </div>
            <h1 class="text-4xl font-bold text-white mb-2">TNVS Logistics</h1>
            <p class="text-purple-100">Transportation Management System</p>
        </div>
        
        <!-- Login Card -->
        <div class="login-card rounded-2xl shadow-2xl p-8">
            <div class="text-center mb-6">
                <h2 class="text-3xl font-bold text-gray-800 mb-2">Welcome Back!</h2>
                <p class="text-gray-600">Sign in to continue to your dashboard</p>
            </div>
            
            <!-- Error Message -->
            <?php if (!empty($error)): ?>
                <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg animate-shake">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle text-red-500 text-xl mr-3"></i>
                        <p class="text-red-700 font-medium"><?= htmlspecialchars($error) ?></p>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Login Form -->
            <form action="login.php" method="POST" class="space-y-6">
                <!-- Email Input -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-envelope text-purple-600 mr-2"></i>Email Address
                    </label>
                    <div class="relative">
                        <input type="email" 
                               id="email" 
                               name="email" 
                               required
                               placeholder="Enter your email"
                               class="input-focus w-full px-4 py-3 pl-12 border-2 border-gray-300 rounded-lg focus:border-purple-500 focus:outline-none transition-all duration-300"
                               value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                        <i class="fas fa-envelope absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                    </div>
                </div>
                
                <!-- Password Input -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-lock text-purple-600 mr-2"></i>Password
                    </label>
                    <div class="relative">
                        <input type="password" 
                               id="password" 
                               name="password" 
                               required
                               placeholder="Enter your password"
                               class="input-focus w-full px-4 py-3 pl-12 pr-12 border-2 border-gray-300 rounded-lg focus:border-purple-500 focus:outline-none transition-all duration-300">
                        <i class="fas fa-lock absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <button type="button" 
                                onclick="togglePassword()" 
                                class="absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors">
                            <i id="eyeIcon" class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Remember Me & Forgot Password -->
                <div class="flex items-center justify-between text-sm">
                    <label class="flex items-center cursor-pointer">
                        <input type="checkbox" class="w-4 h-4 text-purple-600 border-gray-300 rounded focus:ring-purple-500">
                        <span class="ml-2 text-gray-700">Remember me</span>
                    </label>
                    <a href="#" class="text-purple-600 hover:text-purple-700 font-medium">Forgot password?</a>
                </div>
                
                <!-- Login Button -->
                <button type="submit" 
                        name="login"
                        class="w-full py-3 px-4 bg-gradient-to-r from-purple-600 to-purple-700 text-white font-bold rounded-lg hover:from-purple-700 hover:to-purple-800 transform hover:scale-105 transition-all duration-300 shadow-lg hover:shadow-xl">
                    <i class="fas fa-sign-in-alt mr-2"></i>Sign In
                </button>
                
                <!-- Sign Up Link -->
                <p class="text-center text-gray-600">
                    Don't have an account? 
                    <a href="SignUp.php" class="text-purple-600 hover:text-purple-700 font-bold">Sign Up</a>
                </p>
            </form>
            
            <!-- Divider -->
            <div class="mt-8 pt-6 border-t border-gray-200">
                <p class="text-center text-sm text-gray-500">
                    <i class="fas fa-shield-alt mr-1"></i>
                    Secure Login • Protected by SSL
                </p>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="text-center mt-6 text-white text-sm">
            <p>© <?= date('Y') ?> TNVS Logistics. All rights reserved.</p>
        </div>
    </div>
    
    <script>
        // Toggle password visibility
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        }
        
        // Add shake animation for errors
        const style = document.createElement('style');
        style.textContent = `
            @keyframes shake {
                0%, 100% { transform: translateX(0); }
                10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
                20%, 40%, 60%, 80% { transform: translateX(5px); }
            }
            .animate-shake {
                animation: shake 0.5s;
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>