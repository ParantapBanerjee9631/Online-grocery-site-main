<?php
session_start();

$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "EGrocery";

$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    if (empty($username) || empty($password)) {
        echo "All fields are required!";
        exit;
    }

    $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            $_SESSION["userid"] = $user["id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role"] = $user["role"];

            if ($user["role"] === "admin") {
                $_SESSION['admin_logged_in'] = true;
                header("Location: admin.php");
            } else {
                $_SESSION['user_logged_in'] = true;
                header("Location: dashboard.php");
            }
            exit;
        } else {
            echo "Invalid password!";
        }
    } else {
        echo "User not found!";
    }

    $stmt->close();
    $conn->close();
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login/Register - EGrocery</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        body {
            background-image: linear-gradient(rgba(0,0,0,0.4), rgba(0,0,0,0.6)), url('img/loginBackground.webp');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            min-height: 100vh;
        }
        .auth-card {
            background-color: rgba(255, 255, 255, 0.95);
            border-radius: 0.5rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
        .auth-btn {
            transition: all 0.2s ease-in-out;
        }
        .auth-btn:hover {
            transform: translateY(-2px);
        }
        .form-container {
            transition: all 0.3s ease-in-out;
            position: relative;
            width: 100%;
        }
        .slide-out {
            transform: translateX(-100%);
            opacity: 0;
        }
        .slide-in {
            transform: translateX(0);
            opacity: 1;
        }
    </style>
</head>

<body class="flex items-center justify-center">
    <div class="auth-card p-8 sm:p-10 w-full max-w-md mx-4 relative">
        <div class="mb-8 text-center">
            <h1 class="text-3xl font-bold text-green-600 mb-1">EGrocery</h1>
            <p class="text-gray-600" id="formTitle">Sign in to your account</p>
        </div>
        
        <div class="form-wrapper relative overflow-hidden">
            <div id="loginForm" class="form-container">
                <form method="POST" action="login.php" class="space-y-5">
                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                        <div class="relative">
                            <input type="text" name="username" id="username" required 
                                class="w-full px-3 py-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500">
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                        <div class="relative">
                            <input type="password" name="password" id="password" required
                                class="w-full px-3 py-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500">
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" 
                                class="auth-btn w-full bg-green-600 text-white py-3 px-4 rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition duration-200 font-medium">
                            Login
                        </button>
                    </div>
                </form>
            </div>

            <div id="registerForm" class="form-container absolute top-0 left-0 w-full slide-out hidden">
                <form method="POST" action="register.php" class="space-y-5">
                    <div>
                        <label for="reg_username" class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                        <input type="text" id="reg_username" name="username" required
                            class="w-full px-3 py-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                            pattern="[A-Za-z0-9_]{3,20}"
                            title="Username must be between 3 and 20 characters and can only contain letters, numbers, and underscores">
                    </div>

                    <div>
                        <label for="reg_email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" id="reg_email" name="email" required
                            class="w-full px-3 py-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500">
                    </div>

                    <div>
                        <label for="reg_password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                        <input type="password" id="reg_password" name="password" required minlength="8"
                            class="w-full px-3 py-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                            pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}"
                            title="Must contain at least one number and one uppercase and lowercase letter, and at least 8 characters">
                    </div>

                    <div>
                        <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="8"
                            class="w-full px-3 py-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500">
                    </div>

                    <div class="pt-2">
                        <button type="submit" 
                                class="auth-btn w-full bg-green-600 text-white py-3 px-4 rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition duration-200 font-medium">
                            Register
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="mt-6 text-center text-sm">
            <button onclick="toggleForms()" id="toggleButton" 
                    class="text-green-600 hover:text-green-800 font-medium transition duration-200">
                New User? Register Here
            </button>
        </div>
        
        <div class="mt-8 pt-6 border-t border-gray-200 text-center text-xs text-gray-500">
            &copy; 2025 EGrocery. All rights reserved.
        </div>
    </div>

    <script>
        function toggleForms() {
            const loginForm = document.getElementById('loginForm');
            const registerForm = document.getElementById('registerForm');
            const toggleButton = document.getElementById('toggleButton');
            const formTitle = document.getElementById('formTitle');

            if (registerForm.classList.contains('hidden')) {
                loginForm.classList.add('slide-out');
                setTimeout(() => {
                    loginForm.classList.add('hidden');
                    registerForm.classList.remove('hidden');
                    setTimeout(() => {
                        registerForm.classList.remove('slide-out');
                    }, 50);
                }, 300);
                toggleButton.textContent = 'Already have an account? Login Here';
                formTitle.textContent = 'Create your account';
            } else {
                registerForm.classList.add('slide-out');
                setTimeout(() => {
                    registerForm.classList.add('hidden');
                    loginForm.classList.remove('hidden');
                    setTimeout(() => {
                        loginForm.classList.remove('slide-out');
                    }, 50);
                }, 300);
                toggleButton.textContent = 'New User? Register Here';
                formTitle.textContent = 'Sign in to your account';
            }
        }

        document.getElementById('reg_password').addEventListener('input', function() {
            document.getElementById('confirm_password').pattern = this.value;
        });
    </script>
</body>
</html>