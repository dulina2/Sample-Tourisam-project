<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Two-Factor Authentication - Smart Tourism Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-lg">
        <h1 class="text-2xl font-bold text-center mb-6">
            {{ $alreadyEnabled ? 'Two-Factor Authentication' : 'Setup Two-Factor Authentication' }}
        </h1>
        
        @if (session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if (session('warning'))
            <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-4">
                {{ session('warning') }}
            </div>
        @endif

        @if (session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                {{ session('error') }}
            </div>
        @endif

        @if (session('recovery_codes'))
            <div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded mb-4">
                <p class="font-bold mb-2">Your Recovery Codes:</p>
                <p class="text-sm">Save these codes in a safe place. You can use them to access your account if you lose your authentication device.</p>
                <div class="mt-2 grid grid-cols-2 gap-2">
                    @foreach (session('recovery_codes') as $code)
                        <code class="bg-white px-2 py-1 rounded text-xs">{{ $code }}</code>
                    @endforeach
                </div>
            </div>
        @endif

        @if (!$alreadyEnabled)
            <div class="mb-6">
                <p class="text-gray-600 mb-4">
                    Scan the QR code below with your authenticator app (Google Authenticator, Authy, etc.) to enable two-factor authentication.
                </p>
                <div class="flex justify-center mb-4">
                    <img src="{{ $qrCodeUrl }}" alt="QR Code" class="border rounded">
                </div>
                <p class="text-sm text-gray-500 text-center mb-4">
                    Or enter this code manually: <code class="bg-gray-100 px-2 py-1 rounded">{{ $secret }}</code>
                </p>
            </div>

            <form method="POST" action="{{ route('2fa.enable') }}">
                @csrf
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="code">
                        Enter the 6-digit code from your authenticator app
                    </label>
                    <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                           id="code"
                           type="text"
                           name="code"
                           pattern="[0-9]{6}"
                           maxlength="6"
                           required
                           autofocus>
                    @error('code')
                        <p class="text-red-500 text-xs italic mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <button class="w-full bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline"
                        type="submit">
                    Enable Two-Factor Authentication
                </button>
            </form>
        @else
            <div class="mb-6">
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    <p class="font-bold">Two-factor authentication is enabled</p>
                </div>
            </div>

            <form method="POST" action="{{ route('2fa.disable') }}">
                @csrf
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="password">
                        Enter your password to disable 2FA
                    </label>
                    <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                           id="password"
                           type="password"
                           name="password"
                           required>
                    @error('password')
                        <p class="text-red-500 text-xs italic mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <button class="w-full bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline"
                        type="submit">
                    Disable Two-Factor Authentication
                </button>
            </form>
        @endif

        <div class="mt-6 text-center">
            <a href="{{ route('admin.dashboard') }}" class="text-blue-500 hover:text-blue-700">
                Back to Dashboard
            </a>
        </div>
    </div>
</body>
</html>
