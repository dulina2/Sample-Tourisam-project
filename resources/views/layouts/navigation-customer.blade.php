<nav class="bg-blue-600 text-white shadow-lg">
    <div class="container mx-auto px-4">
        <div class="flex justify-between items-center py-4">
            <div class="flex items-center space-x-4">
                <a href="{{ route('home') }}" class="text-xl font-bold">Smart Tourism</a>
                <span class="text-sm bg-blue-700 px-2 py-1 rounded">Customer</span>
            </div>
            
            <div class="hidden md:flex space-x-6">
                <a href="{{ route('customer.dashboard') }}" class="hover:text-blue-200">Dashboard</a>
                <a href="{{ route('customer.bookings') }}" class="hover:text-blue-200">My Bookings</a>
                <a href="{{ route('customer.wishlist') }}" class="hover:text-blue-200">Wishlist</a>
                <a href="{{ route('customer.reviews') }}" class="hover:text-blue-200">My Reviews</a>
                <a href="{{ route('customer.profile') }}" class="hover:text-blue-200">Profile</a>
            </div>

            <div class="flex items-center space-x-4">
                <span class="text-sm">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="bg-blue-700 hover:bg-blue-800 px-4 py-2 rounded text-sm">
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>
