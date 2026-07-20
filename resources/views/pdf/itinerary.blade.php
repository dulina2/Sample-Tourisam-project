<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Itinerary - {{ $booking->booking_reference }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; line-height: 1.6; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { color: #333; margin: 0; }
        .section { margin-bottom: 20px; padding: 15px; background: #f9f9f9; border-radius: 5px; }
        .section h3 { margin-top: 0; color: #667eea; }
        .itinerary-item { margin-bottom: 15px; padding: 10px; border-left: 3px solid #667eea; background: white; }
        .traveler-list { margin-top: 10px; }
        .traveler-item { padding: 5px; border-bottom: 1px solid #eee; }
        .footer { margin-top: 30px; text-align: center; color: #666; font-size: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>TRAVEL ITINERARY</h1>
            <p>Booking Reference: {{ $booking->booking_reference }}</p>
            <p>Date: {{ $booking->booking_date->format('F j, Y') }}</p>
        </div>

        <div class="section">
            <h3>Package Information</h3>
            <p><strong>Package:</strong> {{ $booking->package->title }}</p>
            <p><strong>Destination:</strong> {{ $booking->package->destination->name ?? 'N/A' }}</p>
            <p><strong>Duration:</strong> {{ $booking->package->duration_days }} days / {{ $booking->package->duration_nights }} nights</p>
            @if($booking->start_time)
            <p><strong>Time:</strong> {{ $booking->start_time->format('g:i A') }} - {{ $booking->end_time->format('g:i A') }}</p>
            @endif
        </div>

        <div class="section">
            <h3>Daily Itinerary</h3>
            @if($booking->package->itinerary->count() > 0)
                @foreach($booking->package->itinerary as $item)
                <div class="itinerary-item">
                    <p><strong>Day {{ $item->day_number }}:</strong> {{ $item->title }}</p>
                    <p>{{ $item->description }}</p>
                    @if($item->activities)
                    <p><strong>Activities:</strong> {{ $item->activities }}</p>
                    @endif
                    @if($item->meals)
                    <p><strong>Meals:</strong> {{ $item->meals }}</p>
                    @endif
                </div>
                @endforeach
            @else
                <p>Detailed itinerary will be provided closer to the travel date.</p>
            @endif
        </div>

        <div class="section">
            <h3>Traveler Information</h3>
            <div class="traveler-list">
                @foreach($booking->travelers as $traveler)
                <div class="traveler-item">
                    <p><strong>{{ $traveler->full_name }}</strong> ({{ ucfirst($traveler->type) }})</p>
                    <p>Email: {{ $traveler->email }}</p>
                    <p>Phone: {{ $traveler->phone }}</p>
                    @if($traveler->passport_number)
                    <p>Passport: {{ $traveler->passport_number }}</p>
                    @endif
                </div>
                @endforeach
            </div>
        </div>

        <div class="section">
            <h3>Add-ons</h3>
            @if($booking->addons->count() > 0)
                @foreach($booking->addons as $addon)
                <p>{{ $addon->addon_name }} - ${{ number_format($addon->total_price, 2) }}</p>
                @endforeach
            @else
                <p>No add-ons selected</p>
            @endif
        </div>

        <div class="section">
            <h3>Important Notes</h3>
            <ul>
                <li>Please arrive at the meeting point at least 15 minutes before the scheduled time</li>
                <li>Bring valid ID and booking reference</li>
                <li>Wear comfortable clothing and appropriate footwear</li>
                <li>Check weather conditions before departure</li>
            </ul>
        </div>

        <div class="footer">
            <p>For questions or changes, contact us at {{ $company['email'] }}</p>
            <p>{{ $company['name'] }} | {{ $company['phone'] }}</p>
        </div>
    </div>
</body>
</html>
