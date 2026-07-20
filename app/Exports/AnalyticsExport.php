<?php

namespace App\Exports;

use App\Models\AnalyticsMetric;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class AnalyticsExport implements FromCollection, WithHeadings, WithMapping
{
    protected $startDate;
    protected $endDate;
    protected $type;
    
    public function __construct($startDate, $endDate, $type = 'metrics')
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->type = $type;
    }
    
    public function collection()
    {
        if ($this->type === 'metrics') {
            return AnalyticsMetric::dateRange($this->startDate, $this->endDate)
                ->orderBy('date')
                ->get();
        }
        
        return collect();
    }
    
    public function headings(): array
    {
        if ($this->type === 'metrics') {
            return [
                'Date',
                'Total Bookings',
                'Total Revenue',
                'Unique Visitors',
                'Conversion Count',
                'Conversion Rate',
                'Avg Order Value',
                'Confirmed Bookings',
                'Pending Bookings',
                'Cancelled Bookings',
                'Completed Bookings'
            ];
        }
        
        return [];
    }
    
    public function map($metric): array
    {
        if ($this->type === 'metrics') {
            return [
                $metric->date->format('Y-m-d'),
                $metric->total_bookings,
                $metric->total_revenue,
                $metric->unique_visitors,
                $metric->conversion_count,
                $metric->conversion_rate,
                $metric->avg_order_value,
                $metric->confirmed_bookings,
                $metric->pending_bookings,
                $metric->cancelled_bookings,
                $metric->completed_bookings,
            ];
        }
        
        return [];
    }
}
