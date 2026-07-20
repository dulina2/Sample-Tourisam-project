<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice - {{ $booking->booking_reference }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; line-height: 1.6; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { color: #333; margin: 0; }
        .company-info { text-align: right; margin-bottom: 20px; }
        .billing-info { margin-bottom: 20px; }
        .table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .table th { background: #f5f5f5; padding: 10px; text-align: left; border-bottom: 2px solid #333; }
        .table td { padding: 10px; border-bottom: 1px solid #ddd; }
        .total { text-align: right; font-size: 14px; font-weight: bold; }
        .footer { margin-top: 30px; text-align: center; color: #666; font-size: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>INVOICE</h1>
            <p>Invoice #: {{ $booking->booking_reference }}</p>
            <p>Date: {{ $booking->created_at->format('F j, Y') }}</p>
        </div>

        <div class="company-info">
            <p><strong>{{ $company['name'] }}</strong></p>
            <p>{{ $company['address'] }}</p>
            <p>{{ $company['phone'] }}</p>
            <p>{{ $company['email'] }}</p>
        </div>

        <div class="billing-info">
            <h3>Bill To:</h3>
            <p>{{ $booking->user->name }}</p>
            <p>{{ $booking->user->email }}</p>
            @if($booking->user->phone)
            <p>{{ $booking->user->phone }}</p>
            @endif
        </div>

        <table class="table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $booking->package->title }}</td>
                    <td>{{ $booking->travelers_count }}</td>
                    <td>${{ number_format($booking->base_price, 2) }}</td>
                    <td>${{ number_format($booking->base_price * $booking->travelers_count, 2) }}</td>
                </tr>
                @if($booking->discount_amount > 0)
                <tr>
                    <td>Discount</td>
                    <td>1</td>
                    <td>-${{ number_format($booking->discount_amount / $booking->travelers_count, 2) }}</td>
                    <td>-${{ number_format($booking->discount_amount, 2) }}</td>
                </tr>
                @endif
                @foreach($booking->addons as $addon)
                <tr>
                    <td>{{ $addon->addon_name }}</td>
                    <td>{{ $addon->quantity }}</td>
                    <td>${{ number_format($addon->price, 2) }}</td>
                    <td>${{ number_format($addon->total_price, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="total">
            <p>Subtotal: ${{ number_format($booking->base_price * $booking->travelers_count - $booking->discount_amount + $booking->addons->sum('total_price'), 2) }}</p>
            <p>Tax: ${{ number_format($booking->tax_amount, 2) }}</p>
            <p>Service Fee: ${{ number_format($booking->service_fee, 2) }}</p>
            <p style="font-size: 16px; margin-top: 10px;">TOTAL: ${{ number_format($booking->total_amount, 2) }}</p>
        </div>

        <div class="footer">
            <p>Thank you for your business!</p>
            <p>{{ $company['name'] }} | {{ $company['email'] }}</p>
        </div>
    </div>
</body>
</html>
