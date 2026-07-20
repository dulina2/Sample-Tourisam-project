<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Pending Approval - Smart Tourism Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <div>
                <div class="mx-auto h-24 w-24 bg-yellow-100 rounded-full flex items-center justify-center">
                    <svg class="h-12 w-12 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
                    Account Pending Approval
                </h2>
                <p class="mt-2 text-center text-sm text-gray-600">
                    Your vendor account is currently under review
                </p>
            </div>

            @if($user->isPending())
            <div class="bg-white shadow rounded-lg p-6">
                <div class="mb-4">
                    <h3 class="text-lg font-medium text-gray-900 mb-2">What's happening?</h3>
                    <p class="text-gray-600 text-sm">
                        Your vendor account registration has been submitted and is currently being reviewed by our team. This process typically takes 1-2 business days.
                    </p>
                </div>

                <div class="mb-4">
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Your Information</h3>
                    <div class="bg-gray-50 rounded-lg p-4 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Business Name:</span>
                            <span class="font-medium">{{ $user->business_name ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Email:</span>
                            <span class="font-medium">{{ $user->email }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Phone:</span>
                            <span class="font-medium">{{ $user->phone ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Registered:</span>
                            <span class="font-medium">{{ $user->created_at->format('M d, Y') }}</span>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <h3 class="text-lg font-medium text-gray-900 mb-2">What happens next?</h3>
                    <ul class="text-sm text-gray-600 space-y-2">
                        <li class="flex items-start">
                            <svg class="h-5 w-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                            </svg>
                            <span>Our team will review your business information</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="h-5 w-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                            </svg>
                            <span>You'll receive an email notification once approved</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="h-5 w-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                            </svg>
                            <span>Once approved, you can start creating tourism packages</span>
                        </li>
                    </ul>
                </div>

                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <h4 class="text-sm font-medium text-blue-800 mb-1">Need help?</h4>
                    <p class="text-sm text-blue-600">
                        If you have any questions about your application, please contact our support team.
                    </p>
                </div>
            </div>
            @elseif($user->isRejected())
            <div class="bg-white shadow rounded-lg p-6">
                <div class="mb-4">
                    <h3 class="text-lg font-medium text-red-900 mb-2">Application Not Approved</h3>
                    <p class="text-gray-600 text-sm">
                        Unfortunately, your vendor account application was not approved at this time.
                    </p>
                </div>

                @if($user->rejected_reason)
                <div class="mb-4 bg-red-50 border border-red-200 rounded-lg p-4">
                    <h4 class="text-sm font-medium text-red-800 mb-1">Reason for rejection:</h4>
                    <p class="text-sm text-red-700">{{ $user->rejected_reason }}</p>
                </div>
                @endif

                @if(!$user->hasAppealed())
                <form action="{{ route('vendor.submit-appeal') }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label for="appeal_message" class="block text-sm font-medium text-gray-700 mb-2">
                            Submit an Appeal
                        </label>
                        <textarea id="appeal_message" name="appeal_message" rows="4"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                  placeholder="Please provide additional information or clarification about your business..."></textarea>
                        @error('appeal_message')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit"
                            class="w-full bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition duration-150">
                        Submit Appeal
                    </button>
                </form>
                @else
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                    <h4 class="text-sm font-medium text-yellow-800 mb-1">Appeal Submitted</h4>
                    <p class="text-sm text-yellow-700 mb-2">
                        Your appeal was submitted on {{ $user->appealed_at->format('M d, Y H:i') }}.
                    </p>
                    <p class="text-sm text-yellow-700">
                        Our team is reviewing your appeal and will get back to you soon.
                    </p>
                </div>
                @endif
            </div>
            @endif

            <div class="text-center">
                <a href="{{ route('auth.logout') }}" 
                   class="text-sm text-gray-600 hover:text-gray-900">
                    Sign out
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
    <div class="fixed bottom-4 right-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg shadow-lg">
        {{ session('success') }}
    </div>
    @endif
</body>
</html>
