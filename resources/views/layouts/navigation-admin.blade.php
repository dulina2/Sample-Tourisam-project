<nav class="bg-purple-600 text-white shadow-lg">
    <div class="container mx-auto px-4">
        <div class="flex justify-between items-center py-4">
            <div class="flex items-center space-x-4">
                <a href="{{ route('home') }}" class="text-xl font-bold">Smart Tourism</a>
                <span class="text-sm bg-purple-700 px-2 py-1 rounded">Admin</span>
            </div>
            
            <div class="hidden md:flex space-x-6">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-purple-200">Dashboard</a>
                <a href="{{ route('admin.users.index') }}" class="hover:text-purple-200">Users</a>
                <a href="{{ route('admin.packages') }}" class="hover:text-purple-200">Packages</a>
                <a href="{{ route('admin.bookings') }}" class="hover:text-purple-200">Bookings</a>
                <a href="{{ route('admin.destinations') }}" class="hover:text-purple-200">Destinations</a>
                <a href="{{ route('admin.settings') }}" class="hover:text-purple-200">Settings</a>
            </div>

            <div class="flex items-center space-x-4">
                <span class="text-sm">{{ auth()->user()->name }}</span>
                <a href="{{ route('2fa.setup') }}" class="text-sm bg-purple-700 hover:bg-purple-800 px-3 py-1 rounded">
                    2FA
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="bg-purple-700 hover:bg-purple-800 px-4 py-2 rounded text-sm">
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>
