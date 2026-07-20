<div>
    <div class="bg-white rounded-lg shadow">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-2xl font-bold text-gray-800">Vendor Approval Dashboard</h2>
        </div>

        <!-- Filters and Search -->
        <div class="p-6 bg-gray-50 border-b border-gray-200">
            <div class="flex flex-wrap gap-4 items-center">
                <div class="flex gap-2">
                    <button wire:click="$set('filter', 'pending')"
                            class="px-4 py-2 rounded-lg {{ $filter === 'pending' ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-100' }}">
                        Pending ({{ $pendingCount }})
                    </button>
                    <button wire:click="$set('filter', 'approved')"
                            class="px-4 py-2 rounded-lg {{ $filter === 'approved' ? 'bg-green-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-100' }}">
                        Approved ({{ $approvedCount }})
                    </button>
                    <button wire:click="$set('filter', 'rejected')"
                            class="px-4 py-2 rounded-lg {{ $filter === 'rejected' ? 'bg-red-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-100' }}">
                        Rejected ({{ $rejectedCount }})
                    </button>
                    <button wire:click="$set('filter', 'appealed')"
                            class="px-4 py-2 rounded-lg {{ $filter === 'appealed' ? 'bg-yellow-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-100' }}">
                        Appeals ({{ $appealedCount }})
                    </button>
                </div>

                <div class="flex-1 min-w-64">
                    <input type="text" wire:model.debounce.300ms="search"
                           placeholder="Search by name, email, or business name..."
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>

                @if(count($selectedVendors) > 0)
                <div class="flex gap-2">
                    <button wire:click="$set('bulkAction', 'approve'); $wire.openBulkModal()"
                            class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                        Approve Selected
                    </button>
                    <button wire:click="$set('bulkAction', 'reject'); $wire.openBulkModal()"
                            class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                        Reject Selected
                    </button>
                </div>
                @endif
            </div>
        </div>

        <!-- Vendors Table -->
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left">
                            <input type="checkbox" wire:model="selectAll" class="rounded">
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vendor</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Business</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Registered</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($vendors as $vendor)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <input type="checkbox" wire:model="selectedVendors" value="{{ $vendor->id }}" class="rounded">
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 h-10 w-10">
                                    <div class="h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center">
                                        <span class="text-blue-600 font-semibold">{{ substr($vendor->name, 0, 2) }}</span>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-medium text-gray-900">{{ $vendor->name }}</div>
                                    <div class="text-sm text-gray-500">{{ $vendor->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm text-gray-900">{{ $vendor->business_name ?? 'N/A' }}</div>
                            <div class="text-sm text-gray-500">{{ $vendor->phone ?? 'N/A' }}</div>
                        </td>
                        <td class="px-6 py-4">
                            @if($vendor->approval_status === 'approved')
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Approved</span>
                            @elseif($vendor->approval_status === 'rejected')
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Rejected</span>
                            @elseif($vendor->hasAppealed())
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Appealed</span>
                            @else
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            {{ $vendor->created_at->format('M d, Y') }}
                        </td>
                        <td class="px-6 py-4">
                            <button wire:click="viewVendor({{ $vendor->id }})"
                                    class="text-blue-600 hover:text-blue-900 mr-3">
                                View Details
                            </button>
                            @if($vendor->approval_status === 'pending' || $vendor->hasAppealed())
                                <button wire:click="approveVendor({{ $vendor->id }})"
                                        class="text-green-600 hover:text-green-900 mr-3">
                                    Approve
                                </button>
                                <button wire:click="$set('selectedVendor', {{ $vendor->id }}); $set('showDetailModal', true)"
                                        class="text-red-600 hover:text-red-900">
                                    Reject
                                </button>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                            No vendors found matching your criteria.
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="p-6 border-t border-gray-200">
            {{ $vendors->links() }}
        </div>
    </div>

    <!-- Vendor Detail Modal -->
    @if($showDetailModal && $selectedVendor)
    <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="p-6 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-bold text-gray-800">Vendor Details</h3>
                    <button wire:click="closeDetailModal" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="p-6">
                <div class="grid grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                        <p class="text-gray-900">{{ $selectedVendor->name }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <p class="text-gray-900">{{ $selectedVendor->email }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                        <p class="text-gray-900">{{ $selectedVendor->phone ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Business Name</label>
                        <p class="text-gray-900">{{ $selectedVendor->business_name ?? 'N/A' }}</p>
                    </div>
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Business Description</label>
                    <p class="text-gray-900">{{ $selectedVendor->business_description ?? 'N/A' }}</p>
                </div>

                @if($selectedVendor->rejected_reason)
                <div class="mb-6 bg-red-50 p-4 rounded-lg">
                    <label class="block text-sm font-medium text-red-700 mb-1">Rejection Reason</label>
                    <p class="text-red-900">{{ $selectedVendor->rejected_reason }}</p>
                </div>
                @endif

                @if($selectedVendor->appeal_message)
                <div class="mb-6 bg-yellow-50 p-4 rounded-lg">
                    <label class="block text-sm font-medium text-yellow-700 mb-1">Appeal Message</label>
                    <p class="text-yellow-900">{{ $selectedVendor->appeal_message }}</p>
                    <p class="text-sm text-yellow-600 mt-2">Appealed on: {{ $selectedVendor->appealed_at->format('M d, Y H:i') }}</p>
                </div>
                @endif

                <!-- Approval Log -->
                @if($selectedVendor->approvalLogs->count() > 0)
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Approval History</label>
                    <div class="space-y-2">
                        @foreach($selectedVendor->approvalLogs as $log)
                        <div class="bg-gray-50 p-3 rounded-lg">
                            <div class="flex justify-between items-start">
                                <div>
                                    <span class="text-sm font-medium {{ $log->action === 'approved' ? 'text-green-600' : ($log->action === 'rejected' ? 'text-red-600' : 'text-blue-600') }}">
                                        {{ ucfirst($log->action) }}
                                    </span>
                                    <span class="text-sm text-gray-500">by {{ $log->admin->name }}</span>
                                </div>
                                <span class="text-xs text-gray-400">{{ $log->created_at->format('M d, Y H:i') }}</span>
                            </div>
                            @if($log->reason)
                            <p class="text-sm text-gray-600 mt-1">{{ $log->reason }}</p>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Actions -->
                <div class="flex gap-3">
                    @if($selectedVendor->approval_status === 'pending' || $selectedVendor->hasAppealed())
                        <button wire:click="approveVendor({{ $selectedVendor->id }})"
                                class="flex-1 bg-green-600 text-white py-2 px-4 rounded-lg hover:bg-green-700">
                            Approve
                        </button>
                        @if($selectedVendor->hasAppealed())
                        <button wire:click="reconsiderVendor({{ $selectedVendor->id }})"
                                class="flex-1 bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700">
                            Reconsider Appeal
                        </button>
                        @else
                        <div class="flex-1">
                            <input type="text" wire:model="approvalReason" placeholder="Rejection reason (required)"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                        </div>
                        <button wire:click="rejectVendor({{ $selectedVendor->id }})"
                                class="bg-red-600 text-white py-2 px-4 rounded-lg hover:bg-red-700">
                            Reject
                        </button>
                        @endif
                    @endif
                </div>

                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Notes (optional)</label>
                    <textarea wire:model="approvalNotes" rows="2"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Bulk Action Modal -->
    @if($showBulkModal)
    <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4">
            <div class="p-6 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-bold text-gray-800">
                        {{ $bulkAction === 'approve' ? 'Approve' : 'Reject' }} Selected Vendors
                    </h3>
                    <button wire:click="closeBulkModal" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="p-6">
                <p class="text-gray-600 mb-4">
                    You are about to {{ $bulkAction }} {{ count($selectedVendors) }} vendor(s).
                </p>

                @if($bulkAction === 'reject')
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Rejection Reason (required)</label>
                    <textarea wire:model="bulkReason" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500"></textarea>
                    @error('bulkReason')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                @endif

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Notes (optional)</label>
                    <textarea wire:model="bulkNotes" rows="2"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                </div>

                <div class="flex gap-3">
                    <button wire:click="closeBulkModal"
                            class="flex-1 bg-gray-200 text-gray-700 py-2 px-4 rounded-lg hover:bg-gray-300">
                        Cancel
                    </button>
                    <button wire:click="executeBulkAction"
                            class="flex-1 {{ $bulkAction === 'approve' ? 'bg-green-600 hover:bg-green-700' : 'bg-red-600 hover:bg-red-700' }} text-white py-2 px-4 rounded-lg">
                        Confirm {{ ucfirst($bulkAction) }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Flash Messages -->
    @session('success')
    <div class="fixed bottom-4 right-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg shadow-lg">
        {{ session('success') }}
    </div>
    @endsession

    @session('error')
    <div class="fixed bottom-4 right-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg shadow-lg">
        {{ session('error') }}
    </div>
    @endsession
</div>
