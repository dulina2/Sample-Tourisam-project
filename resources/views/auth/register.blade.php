<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Smart Tourism Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-screen bg-gradient-to-br from-indigo-600 via-purple-600 to-indigo-800 flex items-center justify-center p-4">
    <div class="w-full max-w-lg">
        <div class="bg-white rounded-2xl shadow-xl p-8">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-indigo-100 text-indigo-600 mb-4">
                    <i class="fas fa-user-plus text-2xl"></i>
                </div>
                <h1 class="text-2xl font-bold text-gray-900">Create account</h1>
                <p class="text-gray-500 mt-1">Join as a customer or vendor</p>
            </div>

            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" x-data="{ role: '{{ old('role', 'Customer') }}' }" class="space-y-5">
                @csrf

                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Full name</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                           class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required
                           class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                        <input id="password" type="password" name="password" required minlength="8"
                               class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Confirm</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8"
                               class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                    </div>
                </div>

                <div>
                    <label for="role" class="block text-sm font-medium text-gray-700 mb-1">Account type</label>
                    <select id="role" name="role" required x-model="role"
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                        <option value="Customer">Customer (Tourist)</option>
                        <option value="Vendor">Vendor (Service Provider)</option>
                    </select>
                </div>

                <div x-show="role === 'Vendor'" x-cloak class="space-y-4 rounded-lg border border-indigo-100 bg-indigo-50 p-4">
                    <p class="text-sm font-medium text-indigo-800">Vendor details</p>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                        <input id="phone" type="text" name="phone" value="{{ old('phone') }}" :required="role === 'Vendor'"
                               class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                    </div>

                    <div>
                        <label for="business_name" class="block text-sm font-medium text-gray-700 mb-1">Business name</label>
                        <input id="business_name" type="text" name="business_name" value="{{ old('business_name') }}" :required="role === 'Vendor'"
                               class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                    </div>

                    <div>
                        <label for="business_description" class="block text-sm font-medium text-gray-700 mb-1">Business description</label>
                        <textarea id="business_description" name="business_description" rows="3" :required="role === 'Vendor'"
                                  class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">{{ old('business_description') }}</textarea>
                    </div>

                    <p class="text-xs text-indigo-700">Vendor accounts require admin approval before you can publish packages.</p>
                </div>

                <button type="submit" class="w-full rounded-lg bg-indigo-600 py-2.5 font-semibold text-white hover:bg-indigo-700 transition">
                    Create account
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-gray-600">
                Already registered?
                <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">Sign in</a>
            </p>
        </div>
    </div>
</body>
</html>