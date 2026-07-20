# Booking Engine Setup Guide

This document provides instructions for setting up and using the sophisticated booking engine for the tourism system.

## Features Implemented

### 1. Availability Check System
- Real-time slot availability checking
- Block dates (holidays, maintenance, custom)
- Buffer time between bookings (configurable, default 2 hours)
- Available time slots calculation

### 2. Pricing Engine
- Base price + dynamic pricing
- Early bird discount (book 30+ days before = 15% off)
- Last minute discount (within 7 days = 10% off)
- Group discount (5+ travelers = 5%, 10+ = 10%)
- Seasonal pricing (peak season surcharge: Dec, Jan, Jun, Jul, Aug = 20%)
- Tax calculation (10%)
- Service fee calculation (5%)
- Custom pricing rules via database

### 3. Booking Workflow (5-Step Wizard)
- **Step 1**: Select package and date with availability check
- **Step 2**: Enter traveler details (name, age, passport number for foreigners)
- **Step 3**: Add-ons (insurance, extra meals, private transport)
- **Step 4**: Payment (stripe/razorpay placeholder with test mode)
- **Step 5**: Confirmation with unique booking reference

### 4. Booking Management
- User can view/cancel/modify booking (before 48 hours)
- Auto-cancel pending bookings after 15 minutes
- Vendor can confirm/cancel/reject bookings
- Booking history with timeline view
- Generate PDF invoice/itinerary

## Installation Steps

### 1. Run Database Migrations

```bash
php artisan migrate
```

This will create the following tables:
- `availability_blocks` - For blocking dates
- `booking_travelers` - Traveler details
- `booking_addons` - Add-on selections
- `pricing_rules` - Custom pricing rules
- `booking_timelines` - Booking history/timeline
- Updated `bookings` table with new fields

### 2. Install Required Packages

Add to `composer.json` if not already present:

```json
{
    "require": {
        "barryvdh/laravel-dompdf": "^2.0"
    }
}
```

Then run:

```bash
composer require barryvdh/laravel-dompdf
php artisan vendor:publish --provider="Barryvdh\DomPDF\ServiceProvider"
```

### 3. Register Observer

The `BookingObserver` is already registered in `app/Providers/AppServiceProvider.php`.

### 4. Set Up Scheduled Task for Auto-Cancel

Add the following to your `app/Console/Kernel.php` in the `schedule` method:

```php
protected function schedule(Schedule $schedule)
{
    // Auto-cancel expired bookings every 5 minutes
    $schedule->command('bookings:auto-cancel-expired')->everyFiveMinutes();
}
```

Then add the cron job to your server:

```bash
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
```

### 5. Configure PDF Generation

The PDF service uses `barryvdh/laravel-dompdf`. Ensure the configuration is set in `config/dompdf.php` (published in step 2).

## Usage

### Starting a Booking

Navigate to:
```
/booking/{packageId}
```

This will launch the 5-step booking wizard.

### Managing Bookings

Users can access their bookings at:
```
/bookings
```

### API Endpoints

The following API endpoints are available for real-time checks:

- **POST** `/api/bookings/check-availability` - Check availability for a package
- **POST** `/api/bookings/pricing-preview` - Get pricing preview
- **POST** `/api/bookings/time-slots` - Get available time slots

### Console Commands

Run the auto-cancel job manually:
```bash
php artisan bookings:auto-cancel-expired
```

## Configuration

### Buffer Time

Configure buffer time in package metadata:
```php
$package->meta_data = [
    'buffer_minutes' => 120, // 2 hours
];
```

### Custom Pricing Rules

Create pricing rules via the database or seeder:

```php
use App\Models\PricingRule;

PricingRule::create([
    'package_id' => $package->id,
    'rule_type' => 'custom',
    'name' => 'Special Promotion',
    'discount_percentage' => 20,
    'min_days_before' => 14,
    'max_days_before' => 30,
    'is_active' => true,
    'priority' => 10,
]);
```

### Blocking Dates

```php
use App\Services\AvailabilityService;

$availabilityService = app(AvailabilityService::class);

// Block a single date
$availabilityService->blockDate($package, Carbon::parse('2024-12-25'), 'holiday', 'Christmas Day');

// Block a date range
$availabilityService->blockDateRange($package, 
    Carbon::parse('2024-12-20'), 
    Carbon::parse('2024-12-31'), 
    'holiday', 
    'Holiday Season'
);
```

## Email Templates

Email templates are located in `resources/views/emails/bookings/`:
- `confirmed.blade.php` - Booking confirmation
- `cancelled.blade.php` - Booking cancellation
- `reminder.blade.php` - Booking reminders (upcoming, payment pending, expiring)

## PDF Templates

PDF templates are located in `resources/views/pdf/`:
- `invoice.blade.php` - Invoice generation
- `itinerary.blade.php` - Itinerary generation

## Booking States

Bookings can be in the following states:
- `pending` - Awaiting payment confirmation
- `confirmed` - Payment received and booking confirmed
- `cancelled` - Booking cancelled by user or system
- `completed` - Booking completed

Payment states:
- `pending` - Payment not yet received
- `partial` - Partial payment received
- `paid` - Full payment received
- `refunded` - Payment refunded
- `failed` - Payment failed

## Cancellation Policy

- Users can cancel bookings up to 48 hours before the booking date
- Pending bookings auto-cancel after 15 minutes if payment not completed
- Refunds are processed automatically upon cancellation

## Testing

To test the booking engine in test mode:

1. Enable test mode in the booking wizard (checkbox in Step 4)
2. This will simulate payment without actual charges
3. Bookings will still be created and confirmed

## Troubleshooting

### PDF Generation Issues

If PDF generation fails, ensure:
- `barryvdh/laravel-dompdf` is installed
- Storage directory is writable
- Font files are available

### Observer Not Firing

If the BookingObserver is not firing:
- Check that it's registered in `AppServiceProvider`
- Clear config cache: `php artisan config:clear`
- Ensure the model is being saved correctly

### Scheduled Task Not Running

If the auto-cancel job is not running:
- Verify the cron job is set up correctly
- Check Laravel scheduler is working: `php artisan schedule:run`
- Review logs in `storage/logs/laravel.log`

## File Structure

```
app/
├── Console/
│   └── Commands/
│       └── AutoCancelExpiredBookingsCommand.php
├── Http/
│   ├── Controllers/
│   │   └── BookingController.php
│   └── Livewire/
│       └── Booking/
│           └── BookingWizard.php
├── Jobs/
│   └── AutoCancelExpiredBookings.php
├── Mail/
│   ├── BookingConfirmed.php
│   ├── BookingCancelled.php
│   └── BookingReminder.php
├── Models/
│   ├── AvailabilityBlock.php
│   ├── Booking.php (updated)
│   ├── BookingAddon.php
│   ├── BookingTimeline.php
│   ├── BookingTraveler.php
│   ├── Package.php (updated)
│   └── PricingRule.php
├── Observers/
│   └── BookingObserver.php
├── Providers/
│   └── AppServiceProvider.php (updated)
└── Services/
    ├── AvailabilityService.php
    ├── BookingService.php
    ├── PdfService.php
    └── PricingService.php

database/migrations/
├── 2026_07_03_100000_create_availability_blocks_table.php
├── 2026_07_03_100001_create_booking_travelers_table.php
├── 2026_07_03_100002_create_booking_addons_table.php
├── 2026_07_03_100003_create_pricing_rules_table.php
├── 2026_07_03_100004_create_booking_timelines_table.php
└── 2026_07_03_100005_update_bookings_table.php

resources/views/
├── bookings/
│   ├── index.blade.php
│   └── show.blade.php
├── emails/bookings/
│   ├── confirmed.blade.php
│   ├── cancelled.blade.php
│   └── reminder.blade.php
├── livewire/booking/
│   └── booking-wizard.blade.php
└── pdf/
    ├── invoice.blade.php
    └── itinerary.blade.php
```

## Support

For issues or questions, refer to the Laravel documentation or contact the development team.
