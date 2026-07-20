<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Personalized Travel Recommendations</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f4f4f4;
        }
        .container {
            background-color: #ffffff;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
        }
        .header p {
            margin: 10px 0 0;
            opacity: 0.9;
        }
        .content {
            padding: 30px;
        }
        .greeting {
            font-size: 18px;
            margin-bottom: 20px;
            color: #555;
        }
        .recommendation {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            margin-bottom: 20px;
            overflow: hidden;
            transition: box-shadow 0.3s;
        }
        .recommendation:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .recommendation-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        .recommendation-details {
            padding: 20px;
        }
        .recommendation-title {
            font-size: 18px;
            font-weight: bold;
            margin: 0 0 10px;
            color: #333;
        }
        .recommendation-meta {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        .recommendation-reason {
            background-color: #f0f7ff;
            border-left: 4px solid #667eea;
            padding: 10px;
            margin: 10px 0;
            font-size: 14px;
            color: #555;
            font-style: italic;
        }
        .recommendation-price {
            font-size: 20px;
            font-weight: bold;
            color: #667eea;
            margin: 10px 0;
        }
        .cta-button {
            display: inline-block;
            background-color: #667eea;
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            margin-top: 10px;
        }
        .cta-button:hover {
            background-color: #5568d3;
        }
        .footer {
            background-color: #f8f9fa;
            padding: 20px;
            text-align: center;
            font-size: 12px;
            color: #666;
        }
        .footer a {
            color: #667eea;
            text-decoration: none;
        }
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            margin-right: 5px;
        }
        .badge-match {
            background-color: #10b981;
            color: white;
        }
        .badge-discount {
            background-color: #ef4444;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>✈️ Your Travel Recommendations</h1>
            <p>{{ ucfirst($digestType) }} digest curated just for you</p>
        </div>
        
        <div class="content">
            <p class="greeting">
                Hi {{ $user->name ?? 'Traveler' }}, 
            </p>
            
            <p>
                Based on your travel history and preferences, we've curated these amazing destinations 
                just for you. Here are our top picks for your next adventure:
            </p>
            
            @foreach($recommendations as $rec)
            <div class="recommendation">
                @if($rec['primary_image'])
                <img src="{{ $rec['primary_image'] }}" 
                     alt="{{ $rec['title'] }}" 
                     class="recommendation-image">
                @endif
                
                <div class="recommendation-details">
                    <h3 class="recommendation-title">{{ $rec['title'] }}</h3>
                    
                    <div class="recommendation-meta">
                        @if($rec['destination_name'])
                        <i class="fas fa-map-marker-alt"></i> {{ $rec['destination_name'] }} • 
                        @endif
                        <i class="fas fa-clock"></i> {{ $rec['duration_days'] }}d {{ $rec['duration_nights'] }}n
                    </div>
                    
                    @if($rec['score'] > 0.7)
                    <span class="badge badge-match">{{ round($rec['score'] * 100) }}% Match</span>
                    @endif
                    
                    @if($rec['discount_percentage'])
                    <span class="badge badge-discount">{{ $rec['discount_percentage'] }}% OFF</span>
                    @endif
                    
                    @if($rec['reason'])
                    <div class="recommendation-reason">
                        "{{ $rec['reason'] }}"
                    </div>
                    @endif
                    
                    <div class="recommendation-price">
                        @if($rec['original_price'] && $rec['original_price'] > $rec['price'])
                            <span style="text-decoration: line-through; color: #999; font-size: 16px; margin-right: 10px;">
                                ${{ number_format($rec['original_price'], 2) }}
                            </span>
                        @endif
                        ${{ number_format($rec['price'], 2) }}
                    </div>
                    
                    <a href="{{ route('packages.show', $rec['slug']) }}" class="cta-button">
                        View Details →
                    </a>
                </div>
            </div>
            @endforeach
            
            <p style="margin-top: 30px; text-align: center;">
                <a href="{{ route('home') }}" style="color: #667eea; text-decoration: none; font-weight: bold;">
                    Explore more recommendations on our website →
                </a>
            </p>
            
            <p style="margin-top: 20px; font-size: 14px; color: #666;">
                Want to update your preferences? 
                <a href="{{ route('profile.preferences') }}" style="color: #667eea;">Customize your recommendations</a>
            </p>
        </div>
        
        <div class="footer">
            <p>
                You received this email because you subscribed to personalized recommendations.
            </p>
            <p>
                <a href="{{ route('unsubscribe', ['email' => $user->email]) }}">Unsubscribe</a> • 
                <a href="{{ route('home') }}">Visit our website</a>
            </p>
            <p style="margin-top: 10px;">
                © {{ date('Y') }} Tourism System. All rights reserved.
            </p>
        </div>
    </div>
</body>
</html>
