<header class="fixed inset-x-0 top-0 z-20 flex items-center justify-between bg-gray-900 px-8 py-5 shadow-lg border-b border-gray-800">
    <div class="flex items-center gap-4">
        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-teal-600 text-white text-2xl font-bold shadow-md">
            🍽️
        </div>
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-teal-400">Admin Portal</p>
            <h1 class="text-xl font-bold text-white">Restaurant Hub</h1>
        </div>
    </div>

    <div class="flex flex-1 items-center justify-end gap-5 pl-6">
        <div class="flex items-center gap-4">
            <div class="hidden items-center gap-3 rounded-lg bg-gray-800 px-5 py-2.5 text-sm font-semibold text-gray-100 md:flex border border-gray-700">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
            </div>

            <a href="../handlers/logout_handler.php" class="inline-flex items-center gap-2 rounded-lg bg-red-600 hover:bg-red-700 px-5 py-2.5 text-sm font-bold text-white shadow-md transition-all duration-200 transform hover:scale-105">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span>Logout</span>
            </a>

            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-teal-600 text-white text-lg font-bold shadow-md border-2 border-teal-500">
                <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
            </div>
        </div>
    </div>
</header>
