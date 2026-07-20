<?php

namespace App\Http\Livewire\Admin;

use App\Models\User;
use App\Models\VendorApprovalLog;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;
use Livewire\WithPagination;

class VendorApprovalDashboard extends Component
{
    use WithPagination;

    public $filter = 'pending';
    public $search = '';
    public $selectedVendors = [];
    public $selectAll = false;
    public $bulkAction = '';
    public $bulkReason = '';
    public $bulkNotes = '';
    public $showBulkModal = false;
    public $showDetailModal = false;
    public $selectedVendor = null;
    public $approvalReason = '';
    public $approvalNotes = '';

    protected $paginationTheme = 'tailwind';

    public function updatedSelectAll($value)
    {
        if ($value) {
            $this->selectedVendors = $this->getVendors()->pluck('id')->map(fn($id) => (string) $id)->toArray();
        } else {
            $this->selectedVendors = [];
        }
    }

    public function getVendors()
    {
        return User::where('role', 'Vendor')
            ->when($this->filter === 'pending', fn($q) => $q->where('approval_status', 'pending'))
            ->when($this->filter === 'approved', fn($q) => $q->where('approval_status', 'approved'))
            ->when($this->filter === 'rejected', fn($q) => $q->where('approval_status', 'rejected'))
            ->when($this->filter === 'appealed', fn($q) => $q->where('approval_status', 'rejected')->whereNotNull('appeal_message'))
            ->when($this->search, fn($q) => $q->where('name', 'like', '%' . $this->search . '%')
                ->orWhere('email', 'like', '%' . $this->search . '%')
                ->orWhere('business_name', 'like', '%' . $this->search . '%'))
            ->with('media')
            ->latest();
    }

    public function approveVendor($vendorId)
    {
        $vendor = User::findOrFail($vendorId);
        
        $previousStatus = [
            'approval_status' => $vendor->approval_status,
            'approved_at' => $vendor->approved_at,
        ];

        $vendor->update([
            'approval_status' => 'approved',
            'approved_at' => now(),
            'rejected_at' => null,
            'rejected_reason' => null,
        ]);

        VendorApprovalLog::create([
            'vendor_id' => $vendor->id,
            'admin_id' => auth()->id(),
            'action' => 'approved',
            'reason' => 'Vendor approved by admin',
            'notes' => $this->approvalNotes,
            'previous_status' => $previousStatus,
            'new_status' => [
                'approval_status' => 'approved',
                'approved_at' => $vendor->approved_at->toIso8601String(),
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        Mail::to($vendor->email)->send(new \App\Mail\VendorApproved($vendor, $this->approvalNotes));

        $this->dispatch('vendor-approved', vendorId: $vendorId);
        $this->showDetailModal = false;
        $this->approvalNotes = '';
        $this->selectedVendor = null;
    }

    public function rejectVendor($vendorId)
    {
        $this->validate([
            'approvalReason' => 'required|string|max:1000',
        ]);

        $vendor = User::findOrFail($vendorId);
        
        $previousStatus = [
            'approval_status' => $vendor->approval_status,
            'rejected_at' => $vendor->rejected_at,
        ];

        $vendor->update([
            'approval_status' => 'rejected',
            'rejected_at' => now(),
            'rejected_reason' => $this->approvalReason,
            'approved_at' => null,
        ]);

        VendorApprovalLog::create([
            'vendor_id' => $vendor->id,
            'admin_id' => auth()->id(),
            'action' => 'rejected',
            'reason' => $this->approvalReason,
            'notes' => $this->approvalNotes,
            'previous_status' => $previousStatus,
            'new_status' => [
                'approval_status' => 'rejected',
                'rejected_at' => $vendor->rejected_at->toIso8601String(),
                'rejected_reason' => $this->approvalReason,
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        Mail::to($vendor->email)->send(new \App\Mail\VendorRejected($vendor, $this->approvalReason, $this->approvalNotes));

        $this->dispatch('vendor-rejected', vendorId: $vendorId);
        $this->showDetailModal = false;
        $this->approvalReason = '';
        $this->approvalNotes = '';
        $this->selectedVendor = null;
    }

    public function reconsiderVendor($vendorId)
    {
        $vendor = User::findOrFail($vendorId);
        
        if (!$vendor->hasAppealed()) {
            $this->addError('reconsider', 'This vendor has not submitted an appeal.');
            return;
        }

        $previousStatus = [
            'approval_status' => $vendor->approval_status,
            'rejected_at' => $vendor->rejected_at,
        ];

        $vendor->update([
            'approval_status' => 'approved',
            'approved_at' => now(),
            'rejected_at' => null,
            'rejected_reason' => null,
            'appeal_message' => null,
            'appealed_at' => null,
        ]);

        VendorApprovalLog::create([
            'vendor_id' => $vendor->id,
            'admin_id' => auth()->id(),
            'action' => 'reconsidered',
            'reason' => 'Appeal reconsidered and approved',
            'notes' => $this->approvalNotes,
            'previous_status' => $previousStatus,
            'new_status' => [
                'approval_status' => 'approved',
                'approved_at' => $vendor->approved_at->toIso8601String(),
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        Mail::to($vendor->email)->send(new \App\Mail\VendorApproved($vendor, $this->approvalNotes));

        $this->dispatch('vendor-reconsidered', vendorId: $vendorId);
        $this->showDetailModal = false;
        $this->approvalNotes = '';
        $this->selectedVendor = null;
    }

    public function openBulkModal()
    {
        $this->validate([
            'bulkAction' => 'required|in:approve,reject',
        ]);

        if ($this->bulkAction === 'reject') {
            $this->validate([
                'bulkReason' => 'required|string|max:1000',
            ]);
        }

        $this->showBulkModal = true;
    }

    public function closeBulkModal()
    {
        $this->showBulkModal = false;
        $this->bulkAction = '';
        $this->bulkReason = '';
        $this->bulkNotes = '';
    }

    public function executeBulkAction()
    {
        if ($this->bulkAction === 'approve') {
            $count = 0;
            foreach ($this->selectedVendors as $vendorId) {
                $vendor = User::where('role', 'Vendor')->findOrFail($vendorId);
                
                if ($vendor->approval_status === 'pending') {
                    $previousStatus = [
                        'approval_status' => $vendor->approval_status,
                        'approved_at' => $vendor->approved_at,
                    ];

                    $vendor->update([
                        'approval_status' => 'approved',
                        'approved_at' => now(),
                    ]);

                    VendorApprovalLog::create([
                        'vendor_id' => $vendor->id,
                        'admin_id' => auth()->id(),
                        'action' => 'approved',
                        'reason' => 'Bulk approved by admin',
                        'notes' => $this->bulkNotes,
                        'previous_status' => $previousStatus,
                        'new_status' => [
                            'approval_status' => 'approved',
                            'approved_at' => $vendor->approved_at->toIso8601String(),
                        ],
                        'ip_address' => request()->ip(),
                        'user_agent' => request()->userAgent(),
                    ]);

                    Mail::to($vendor->email)->send(new \App\Mail\VendorApproved($vendor, $this->bulkNotes));
                    $count++;
                }
            }

            $this->dispatch('bulk-approved', count: $count);
        } elseif ($this->bulkAction === 'reject') {
            $count = 0;
            foreach ($this->selectedVendors as $vendorId) {
                $vendor = User::where('role', 'Vendor')->findOrFail($vendorId);
                
                if ($vendor->approval_status !== 'rejected') {
                    $previousStatus = [
                        'approval_status' => $vendor->approval_status,
                        'rejected_at' => $vendor->rejected_at,
                    ];

                    $vendor->update([
                        'approval_status' => 'rejected',
                        'rejected_at' => now(),
                        'rejected_reason' => $this->bulkReason,
                        'approved_at' => null,
                    ]);

                    VendorApprovalLog::create([
                        'vendor_id' => $vendor->id,
                        'admin_id' => auth()->id(),
                        'action' => 'rejected',
                        'reason' => $this->bulkReason,
                        'notes' => $this->bulkNotes,
                        'previous_status' => $previousStatus,
                        'new_status' => [
                            'approval_status' => 'rejected',
                            'rejected_at' => $vendor->rejected_at->toIso8601String(),
                            'rejected_reason' => $this->bulkReason,
                        ],
                        'ip_address' => request()->ip(),
                        'user_agent' => request()->userAgent(),
                    ]);

                    Mail::to($vendor->email)->send(new \App\Mail\VendorRejected($vendor, $this->bulkReason, $this->bulkNotes));
                    $count++;
                }
            }

            $this->dispatch('bulk-rejected', count: $count);
        }

        $this->selectedVendors = [];
        $this->selectAll = false;
        $this->closeBulkModal();
    }

    public function viewVendor($vendorId)
    {
        $this->selectedVendor = User::with(['media', 'approvalLogs.admin'])->findOrFail($vendorId);
        $this->showDetailModal = true;
    }

    public function closeDetailModal()
    {
        $this->showDetailModal = false;
        $this->selectedVendor = null;
        $this->approvalReason = '';
        $this->approvalNotes = '';
    }

    public function render()
    {
        $vendors = $this->getVendors()->paginate(20);
        
        return view('livewire.admin.vendor-approval-dashboard', [
            'vendors' => $vendors,
            'pendingCount' => User::where('role', 'Vendor')->where('approval_status', 'pending')->count(),
            'approvedCount' => User::where('role', 'Vendor')->where('approval_status', 'approved')->count(),
            'rejectedCount' => User::where('role', 'Vendor')->where('approval_status', 'rejected')->count(),
            'appealedCount' => User::where('role', 'Vendor')->where('approval_status', 'rejected')->whereNotNull('appeal_message')->count(),
        ]);
    }
}
