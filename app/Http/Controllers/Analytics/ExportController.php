<?php

namespace App\Http\Controllers\Analytics;

use App\Http\Controllers\Controller;
use App\Models\AnalyticsMetric;
use App\Models\Booking;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\AnalyticsExport;
use PDF;
use Carbon\Carbon;

class ExportController extends Controller
{
    /**
     * Export analytics data as Excel
     */
    public function exportExcel(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->subDays(30)->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->toDateString());
        $type = $request->input('type', 'metrics');
        
        $fileName = "analytics_{$type}_{$startDate}_to_{$endDate}.xlsx";
        
        return Excel::download(new AnalyticsExport($startDate, $endDate, $type), $fileName);
    }
    
    /**
     * Export analytics data as CSV
     */
    public function exportCSV(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->subDays(30)->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->toDateString());
        $type = $request->input('type', 'metrics');
        
        $fileName = "analytics_{$type}_{$startDate}_to_{$endDate}.csv";
        
        return Excel::download(new AnalyticsExport($startDate, $endDate, $type), $fileName);
    }
    
    /**
     * Export analytics data as PDF
     */
    public function exportPDF(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->subDays(30)->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->toDateString());
        
        $metrics = AnalyticsMetric::dateRange($startDate, $endDate)
            ->orderBy('date')
            ->get();
        
        $totalBookings = $metrics->sum('total_bookings');
        $totalRevenue = $metrics->sum('total_revenue');
        $avgOrderValue = $totalBookings > 0 ? $totalRevenue / $totalBookings : 0;
        
        $pdf = PDF::loadView('analytics.pdf.report', [
            'metrics' => $metrics,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalBookings' => $totalBookings,
            'totalRevenue' => $totalRevenue,
            'avgOrderValue' => $avgOrderValue,
        ]);
        
        $fileName = "analytics_report_{$startDate}_to_{$endDate}.pdf";
        
        return $pdf->download($fileName);
    }
    
    /**
     * Export booking data
     */
    public function exportBookings(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->subDays(30)->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->toDateString());
        
        $bookings = Booking::with(['user', 'package.destination'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();
        
        $csvData = [];
        $csvData[] = ['Booking Reference', 'Customer Email', 'Package', 'Destination', 'Amount', 'Status', 'Date'];
        
        foreach ($bookings as $booking) {
            $csvData[] = [
                $booking->booking_reference,
                $booking->user->email,
                $booking->package->title,
                $booking->package->destination->name,
                $booking->total_amount,
                $booking->status,
                $booking->created_at->format('Y-m-d')
            ];
        }
        
        $fileName = "bookings_{$startDate}_to_{$endDate}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];
        
        $callback = function() use ($csvData) {
            $file = fopen('php://output', 'w');
            foreach ($csvData as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        };
        
        return Response::stream($callback, 200, $headers);
    }
}
