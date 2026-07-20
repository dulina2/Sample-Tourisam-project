<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit {{ $user->name }} - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-screen bg-gray-50 p-6">
    <div class="max-w-lg mx-auto">
        <a href="{{ route('admin.users.index') }}" class="text-sm text-gray-500 hover:text-gray-700 mb-4 inline-block">
            <i class="fas fa-arrow-left mr-1"></i> Back to users
        </a>

        <div class="bg-white rounded-xl shadow p-8">
            <h1 class="text-xl font-bold text-gray-900 mb-6">Edit {{ $user->name }}</h1>

            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.users.update', $user) }}"
                  x-data="{ role: '{{ old('role', $user->role) }}' }" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Full name</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                           class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">New password</label>
                        <input type="password" name="password" minlength="8" placeholder="Leave blank to keep current"
                               class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Confirm</label>
                        <input type="password" name="password_confirmation" minlength="8"
                               class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                        <select name="role" x-model="role" required
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 bg-white">
                            <option value="Customer" {{ $user->role === 'Customer' ? 'selected' : '' }}>Customer</option>
                            <option value="Vendor" {{ $user->role === 'Vendor' ? 'selected' : '' }}>Vendor</option>
                            <option value="Admin" {{ $user->role === 'Admin' ? 'selected' : '' }}>Admin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Approval status</label>
                        <select name="approval_status" required
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 bg-white">
                            <option value="approved" {{ $user->approval_status === 'approved' ? 'selected' : '' }}>Approved</option>
                            <option value="pending" {{ $user->approval_status === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="rejected" {{ $user->approval_status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                           class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                </div>

                <div x-show="role === 'Vendor'" x-cloak class="space-y-4 rounded-lg border border-indigo-100 bg-indigo-50 p-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Business name</label>
                        <input type="text" name="business_name" value="{{ old('business_name', $user->business_name) }}"
                               class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Business description</label>
                        <textarea name="business_description" rows="3"
                                  class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">{{ old('business_description', $user->business_description) }}</textarea>
                    </div>
                </div>

                <button type="submit" class="w-full rounded-lg bg-indigo-600 py-2.5 font-semibold text-white hover:bg-indigo-700 transition">
                    Save changes
                </button>
            </form>
        </div>
    </div>
</body>
</html>