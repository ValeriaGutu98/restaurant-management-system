<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Restaurant Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background: #0f172a;
            background-image: 
                radial-gradient(at 0% 0%, rgba(20, 184, 166, 0.15) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(6, 182, 212, 0.15) 0px, transparent 50%);
            min-height: 100vh;
        }
        .glass-effect {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
    </style>
</head>
<body class="min-h-screen flex justify-center items-center p-5">
    <div class="bg-white rounded-2xl shadow-2xl p-12 w-full max-w-lg border border-gray-100">
        <div class="text-center mb-10">
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-teal-600 text-white text-3xl font-bold mb-6 shadow-lg">
                🍽️
            </div>
            <h1 class="text-gray-900 mb-3 text-4xl font-extrabold tracking-tight">Restaurant Hub</h1>
            <p class="text-gray-500 text-base">Sign in to access your control panel</p>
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

        <form action="../handlers/login_handler.php" method="POST" class="space-y-6">
            <div>
                <label for="email" class="block mb-3 text-gray-800 font-semibold text-sm uppercase tracking-wide">Email Address</label>
                <div class="relative">
                    <input type="email" id="email" name="email" required autocomplete="email" 
                        class="w-full px-5 py-4 border-2 border-gray-200 rounded-xl text-base focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50"
                        placeholder="your.email@restaurant.com">
                </div>
            </div>

            <div>
                <label for="password" class="block mb-3 text-gray-800 font-semibold text-sm uppercase tracking-wide">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password" 
                    class="w-full px-5 py-4 border-2 border-gray-200 rounded-xl text-base focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all bg-gray-50"
                    placeholder="••••••••">
            </div>

            <button type="submit" class="w-full py-4 bg-teal-600 hover:bg-teal-700 text-white rounded-xl text-base font-bold cursor-pointer shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 transition-all duration-200 uppercase tracking-wide">
                Sign In
            </button>
        </form>

        <div class="text-center mt-8 pt-8 border-t border-gray-200">
            <p class="text-gray-600 text-sm mb-3">
                New administrator? 
                <a href="../register/register.php" class="text-teal-600 hover:text-teal-700 font-bold underline decoration-2">Create Account</a>
            </p>
            <p class="text-gray-400 text-xs">Secure access for authorized personnel only</p>
        </div>
    </div>
</body>
</html>
