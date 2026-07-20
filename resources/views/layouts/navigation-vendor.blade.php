<nav class="bg-green-600 text-white shadow-lg">
    <div class="container mx-auto px-4">
        <div class="flex justify-between items-center py-4">
            <div class="flex items-center space-x-4">
                <a href="{{ route('home') }}" class="text-xl font-bold">Smart Tourism</a>
                <span class="text-sm bg-green-700 px-2 py-1 rounded">Vendor</span>
            </div>
            
            <div class="hidden md:flex space-x-6">
                <a href="{{ route('vendor.dashboard') }}" class="hover:text-green-200">Dashboard</a>
                <a href="{{ route('vendor.packages') }}" class="hover:text-green-200">Packages</a>
                <a href="{{ route('vendor.bookings') }}" class="hover:text-green-200">Bookings</a>
                <a href="{{ route('vendor.analytics') }}" class="hover:text-green-200">Analytics</a>
                <a href="{{ route('vendor.profile') }}" class="hover:text-green-200">Profile</a>
            </div>

            <div class="flex items-center space-x-4">
                <span class="text-sm">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="bg-green-700 hover:bg-green-800 px-4 py-2 rounded text-sm">
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>
