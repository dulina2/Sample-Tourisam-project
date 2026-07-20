<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VendorApprovalLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\VendorApproved;
use App\Mail\VendorRejected;

class VendorApprovalController extends Controller
{
    /**
     * Display a listing of pending vendor approvals.
     */
    public function index()
    {
        $pendingVendors = User::where('role', 'Vendor')
            ->where('approval_status', 'pending')
            ->with('media')
            ->latest()
            ->paginate(20);

        $approvedVendors = User::where('role', 'Vendor')
            ->where('approval_status', 'approved')
            ->with('media')
            ->latest('approved_at')
            ->paginate(20);

        $rejectedVendors = User::where('role', 'Vendor')
            ->where('approval_status', 'rejected')
            ->with('media')
            ->latest('rejected_at')
            ->paginate(20);

        return view('admin.vendor-approvals.index', compact(
            'pendingVendors',
            'approvedVendors',
            'rejectedVendors'
        ));
    }

    /**
     * Display the specified vendor for approval.
     */
    public function show(User $vendor)
    {
        $vendor->load(['media', 'approvalLogs.admin']);
        
        return view('admin.vendor-approvals.show', compact('vendor'));
    }

    /**
     * Approve a vendor.
     */
    public function approve(Request $request, User $vendor)
    {
        $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        $previousStatus = [
            'approval_status' => $vendor->approval_status,
            'approved_at' => $vendor->approved_at,
            'rejected_at' => $vendor->rejected_at,
        ];

        $vendor->update([
            'approval_status' => 'approved',
            'approved_at' => now(),
            'rejected_at' => null,
            'rejected_reason' => null,
        ]);

        // Create approval log
        VendorApprovalLog::create([
            'vendor_id' => $vendor->id,
            'admin_id' => auth()->id(),
            'action' => 'approved',
            'reason' => 'Vendor approved by admin',
            'notes' => $request->notes,
            'previous_status' => $previousStatus,
            'new_status' => [
                'approval_status' => 'approved',
                'approved_at' => $vendor->approved_at->toIso8601String(),
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        // Send approval email
        Mail::to($vendor->email)->send(new VendorApproved($vendor, $request->notes));

        return redirect()->route('admin.vendor-approvals.index')
            ->with('success', "Vendor {$vendor->name} has been approved successfully.");
    }

    /**
     * Reject a vendor.
     */
    public function reject(Request $request, User $vendor)
    {
        $request->validate([
            'reason' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ]);

        $previousStatus = [
            'approval_status' => $vendor->approval_status,
            'approved_at' => $vendor->approved_at,
            'rejected_at' => $vendor->rejected_at,
        ];

        $vendor->update([
            'approval_status' => 'rejected',
            'rejected_at' => now(),
            'rejected_reason' => $request->reason,
            'approved_at' => null,
        ]);

        // Create approval log
        VendorApprovalLog::create([
            'vendor_id' => $vendor->id,
            'admin_id' => auth()->id(),
            'action' => 'rejected',
            'reason' => $request->reason,
            'notes' => $request->notes,
            'previous_status' => $previousStatus,
            'new_status' => [
                'approval_status' => 'rejected',
                'rejected_at' => $vendor->rejected_at->toIso8601String(),
                'rejected_reason' => $request->reason,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        // Send rejection email
        Mail::to($vendor->email)->send(new VendorRejected($vendor, $request->reason, $request->notes));

        return redirect()->route('admin.vendor-approvals.index')
            ->with('success', "Vendor {$vendor->name} has been rejected.");
    }

    /**
     * Bulk approve vendors.
     */
    public function bulkApprove(Request $request)
    {
        $request->validate([
            'vendor_ids' => 'required|array',
            'vendor_ids.*' => 'exists:users,id',
            'notes' => 'nullable|string|max:1000',
        ]);

        $count = 0;
        foreach ($request->vendor_ids as $vendorId) {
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
                    'notes' => $request->notes,
                    'previous_status' => $previousStatus,
                    'new_status' => [
                        'approval_status' => 'approved',
                        'approved_at' => $vendor->approved_at->toIso8601String(),
                    ],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);

                Mail::to($vendor->email)->send(new VendorApproved($vendor, $request->notes));
                $count++;
            }
        }

        return redirect()->route('admin.vendor-approvals.index')
            ->with('success', "{$count} vendors have been approved successfully.");
    }

    /**
     * Bulk reject vendors.
     */
    public function bulkReject(Request $request)
    {
        $request->validate([
            'vendor_ids' => 'required|array',
            'vendor_ids.*' => 'exists:users,id',
            'reason' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ]);

        $count = 0;
        foreach ($request->vendor_ids as $vendorId) {
            $vendor = User::where('role', 'Vendor')->findOrFail($vendorId);
            
            if ($vendor->approval_status !== 'rejected') {
                $previousStatus = [
                    'approval_status' => $vendor->approval_status,
                    'rejected_at' => $vendor->rejected_at,
                ];

                $vendor->update([
                    'approval_status' => 'rejected',
                    'rejected_at' => now(),
                    'rejected_reason' => $request->reason,
                    'approved_at' => null,
                ]);

                VendorApprovalLog::create([
                    'vendor_id' => $vendor->id,
                    'admin_id' => auth()->id(),
                    'action' => 'rejected',
                    'reason' => $request->reason,
                    'notes' => $request->notes,
                    'previous_status' => $previousStatus,
                    'new_status' => [
                        'approval_status' => 'rejected',
                        'rejected_at' => $vendor->rejected_at->toIso8601String(),
                        'rejected_reason' => $request->reason,
                    ],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);

                Mail::to($vendor->email)->send(new VendorRejected($vendor, $request->reason, $request->notes));
                $count++;
            }
        }

        return redirect()->route('admin.vendor-approvals.index')
            ->with('success', "{$count} vendors have been rejected successfully.");
    }

    /**
     * Reconsider a rejected vendor's appeal.
     */
    public function reconsider(Request $request, User $vendor)
    {
        $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        if (!$vendor->hasAppealed()) {
            return back()->with('error', 'This vendor has not submitted an appeal.');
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
            'notes' => $request->notes,
            'previous_status' => $previousStatus,
            'new_status' => [
                'approval_status' => 'approved',
                'approved_at' => $vendor->approved_at->toIso8601String(),
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        Mail::to($vendor->email)->send(new VendorApproved($vendor, $request->notes));

        return redirect()->route('admin.vendor-approvals.index')
            ->with('success', "Vendor {$vendor->name}'s appeal has been approved.");
    }

    /**
     * Display approval logs for a vendor.
     */
    public function logs(User $vendor)
    {
        $logs = $vendor->approvalLogs()->with('admin')->latest()->paginate(20);
        
        return view('admin.vendor-approvals.logs', compact('vendor', 'logs'));
    }
}
