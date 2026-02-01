<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Restaurant Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background: #0f172a;
            background-image: 
                radial-gradient(at 0% 0%, rgba(20, 184, 166, 0.15) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(6, 182, 212, 0.15) 0px, transparent 50%);
            min-height: 100vh;
        }
    </style>
</head>
<body class="min-h-screen flex justify-center items-center p-5">
    <div class="bg-white rounded-2xl shadow-2xl p-12 w-full max-w-lg border border-gray-100">
        <div class="text-center mb-10">
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-teal-600 text-white text-3xl font-bold mb-6 shadow-lg">
                🍽️
            </div>
            <h1 class="text-gray-900 mb-3 text-4xl font-extrabold tracking-tight">Create Account</h1>
            <p class="text-gray-500 text-base">Register as Administrator</p>
        </div>

        <?php
        session_start();
        if (isset($_SESSION['error_message'])) {
            echo '<div class="p-4 rounded-xl mb-6 text-center bg-red-50 text-red-700 border-l-4 border-red-500 font-medium">' . htmlspecialchars($_SESSION['error_message']) . '</div>';
            unset($_SESSION['error_message']);
        }
        if (isset($_SESSION['success_message'])) {
            echo '<div class="p-4 rounded-xl mb-6 text-center bg-emerald-50 text-emerald-700 border-l-4 border-emerald-500 font-medium">' . htmlspecialchars($_SESSION['success_message']) . '</div>';
            unset($_SESSION['success_message']);
        }
        ?>

        <form action="register_handler.php" method="POST" id="registerForm" class="space-y-6">
            <div>
                <label for="username" class="block mb-3 text-gray-800 font-semibold text-sm uppercase tracking-wide">Username</label>
                <input type="text" id="username" name="username" required autocomplete="username" 
                    class="w-full px-5 py-4 border-2 border-gray-200 rounded-xl text-base focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50"
                    placeholder="Enter your username"
                    value="<?php echo isset($_SESSION['form_data']['username']) ? htmlspecialchars($_SESSION['form_data']['username']) : ''; ?>">
            </div>

            <div>
                <label for="email" class="block mb-3 text-gray-800 font-semibold text-sm uppercase tracking-wide">Email Address</label>
                <input type="email" id="email" name="email" required autocomplete="email" 
                    class="w-full px-5 py-4 border-2 border-gray-200 rounded-xl text-base focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50"
                    placeholder="your.email@restaurant.com"
                    value="<?php echo isset($_SESSION['form_data']['email']) ? htmlspecialchars($_SESSION['form_data']['email']) : ''; ?>">
            </div>

            <div>
                <label for="password" class="block mb-3 text-gray-800 font-semibold text-sm uppercase tracking-wide">Password</label>
                <input type="password" id="password" name="password" required autocomplete="new-password" 
                    class="w-full px-5 py-4 border-2 border-gray-200 rounded-xl text-base focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50"
                    placeholder="••••••••"
                    minlength="6">
                <p class="text-xs text-gray-500 mt-2 font-medium">Password must be at least 6 characters long</p>
            </div>

            <div>
                <label for="confirm_password" class="block mb-3 text-gray-800 font-semibold text-sm uppercase tracking-wide">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password" 
                    class="w-full px-5 py-4 border-2 border-gray-200 rounded-xl text-base focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50"
                    placeholder="••••••••">
            </div>

            <button type="submit" class="w-full py-4 bg-teal-600 hover:bg-teal-700 text-white rounded-xl text-base font-bold cursor-pointer shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 transition-all duration-200 uppercase tracking-wide">
                Create Account
            </button>
        </form>

        <div class="text-center mt-8 pt-8 border-t border-gray-200">
            <p class="text-gray-600 text-sm mb-3">
                Already have an account? 
                <a href="../public/login.php" class="text-teal-600 hover:text-teal-700 font-bold underline decoration-2">Sign In</a>
            </p>
            <p class="text-gray-400 text-xs">Secure registration for authorized personnel</p>
        </div>
    </div>

    <script>
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }

            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return false;
            }
        });
    </script>
</body>
</html>
