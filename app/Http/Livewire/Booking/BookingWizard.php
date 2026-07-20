<?php

namespace App\Http\Livewire\Booking;

use Livewire\Component;
use App\Models\Package;
use App\Services\AvailabilityService;
use App\Services\PricingService;
use App\Services\BookingService;
use Carbon\Carbon;
use Livewire\WithFileUploads;

class BookingWizard extends Component
{
    use WithFileUploads;

    public $currentStep = 1;
    public $totalSteps = 5;
    
    // Step 1: Package & Date Selection
    public $packageId;
    public $bookingDate;
    public $startTime;
    public $endTime;
    public $travelersCount = 1;
    public $availabilityCheck = null;
    public $pricingPreview = null;
    
    // Step 2: Traveler Details
    public $travelers = [];
    
    // Step 3: Add-ons
    public $selectedAddons = [];
    public $availableAddons = [];
    
    // Step 4: Payment
    public $paymentMethod = 'stripe';
    public $paymentTestMode = true;
    
    // Step 5: Confirmation
    public $booking = null;
    public $bookingReference = null;
    
    protected AvailabilityService $availabilityService;
    protected PricingService $pricingService;
    protected BookingService $bookingService;
    
    protected $listeners = ['dateSelected', 'availabilityChecked', 'paymentCompleted'];
    
    public function boot(AvailabilityService $availabilityService, PricingService $pricingService, BookingService $bookingService)
    {
        $this->availabilityService = $availabilityService;
        $this->pricingService = $pricingService;
        $this->bookingService = $bookingService;
    }
    
    public function mount($packageId = null)
    {
        if ($packageId) {
            $this->packageId = $packageId;
            $this->loadPackageData();
        }
        
        // Initialize first traveler
        $this->travelers = [
            [
                'first_name' => '',
                'last_name' => '',
                'email' => auth()->user()->email ?? '',
                'phone' => '',
                'age' => null,
                'gender' => null,
                'nationality' => null,
                'passport_number' => '',
                'passport_expiry' => '',
                'id_number' => '',
                'type' => 'adult',
                'special_requirements' => '',
            ]
        ];
        
        // Load available add-ons
        $this->loadAvailableAddons();
    }
    
    protected function loadPackageData()
    {
        $package = Package::find($this->packageId);
        if ($package) {
            $this->availableAddons = [
                [
                    'id' => 'insurance',
                    'type' => 'insurance',
                    'name' => 'Travel Insurance',
                    'description' => 'Comprehensive travel insurance coverage',
                    'price' => 50.00,
                ],
                [
                    'id' => 'meals',
                    'type' => 'extra_meals',
                    'name' => 'Extra Meals Package',
                    'description' => 'Additional meal options throughout your trip',
                    'price' => 30.00,
                ],
                [
                    'id' => 'transport',
                    'type' => 'private_transport',
                    'name' => 'Private Transport',
                    'description' => 'Private vehicle with driver for transfers',
                    'price' => 100.00,
                ],
            ];
        }
    }
    
    protected function loadAvailableAddons()
    {
        // This would typically come from the package or database
        $this->availableAddons = [
            [
                'id' => 'insurance',
                'type' => 'insurance',
                'name' => 'Travel Insurance',
                'description' => 'Comprehensive travel insurance coverage',
                'price' => 50.00,
            ],
            [
                'id' => 'meals',
                'type' => 'extra_meals',
                'name' => 'Extra Meals Package',
                'description' => 'Additional meal options throughout your trip',
                'price' => 30.00,
            ],
            [
                'id' => 'transport',
                'type' => 'private_transport',
                'name' => 'Private Transport',
                'description' => 'Private vehicle with driver for transfers',
                'price' => 100.00,
            ],
        ];
    }
    
    public function updatedTravelersCount()
    {
        // Adjust travelers array based on count
        $currentCount = count($this->travelers);
        
        if ($this->travelersCount > $currentCount) {
            for ($i = $currentCount; $i < $this->travelersCount; $i++) {
                $this->travelers[] = [
                    'first_name' => '',
                    'last_name' => '',
                    'email' => '',
                    'phone' => '',
                    'age' => null,
                    'gender' => null,
                    'nationality' => null,
                    'passport_number' => '',
                    'passport_expiry' => '',
                    'id_number' => '',
                    'type' => 'adult',
                    'special_requirements' => '',
                ];
            }
        } elseif ($this->travelersCount < $currentCount) {
            $this->travelers = array_slice($this->travelers, 0, $this->travelersCount);
        }
    }
    
    public function checkAvailability()
    {
        $this->validate([
            'packageId' => 'required|exists:packages,id',
            'bookingDate' => 'required|date|after:today',
            'travelersCount' => 'required|integer|min:1|max:50',
        ]);
        
        $package = Package::find($this->packageId);
        $date = Carbon::parse($this->bookingDate);
        
        $this->availabilityCheck = $this->availabilityService->checkAvailability(
            $package,
            $date,
            $this->startTime,
            $this->endTime,
            $this->travelersCount
        );
        
        if ($this->availabilityCheck['available']) {
            $this->pricingPreview = $this->pricingService->calculatePrice(
                $package,
                $date,
                $this->travelersCount
            );
        }
        
        $this->emit('availabilityChecked', $this->availabilityCheck);
    }
    
    public function proceedToStep2()
    {
        if (!$this->availabilityCheck || !$this->availabilityCheck['available']) {
            $this->checkAvailability();
        }
        
        if ($this->availabilityCheck['available']) {
            $this->currentStep = 2;
        }
    }
    
    public function proceedToStep3()
    {
        $this->validateTravelers();
        $this->currentStep = 3;
    }
    
    public function proceedToStep4()
    {
        $this->currentStep = 4;
    }
    
    public function proceedToStep5()
    {
        $this->currentStep = 5;
    }
    
    public function validateTravelers()
    {
        $rules = [];
        foreach ($this->travelers as $index => $traveler) {
            $rules["travelers.{$index}.first_name"] = 'required|string|max:255';
            $rules["travelers.{$index}.last_name"] = 'required|string|max:255';
            $rules["travelers.{$index}.email"] = 'required|email|max:255';
            $rules["travelers.{$index}.phone"] = 'required|string|max:20';
            $rules["travelers.{$index}.age"] = 'nullable|integer|min:0|max:120';
            $rules["travelers.{$index}.passport_number"] = 'required_if:travelers.' . $index . '.nationality,!IN';
        }
        
        $this->validate($rules);
    }
    
    public function toggleAddon($addonId)
    {
        $index = array_search($addonId, array_column($this->selectedAddons, 'id'));
        
        if ($index !== false) {
            unset($this->selectedAddons[$index]);
            $this->selectedAddons = array_values($this->selectedAddons);
        } else {
            $addon = collect($this->availableAddons)->firstWhere('id', $addonId);
            if ($addon) {
                $this->selectedAddons[] = [
                    'id' => $addon['id'],
                    'addon_type' => $addon['type'],
                    'addon_name' => $addon['name'],
                    'description' => $addon['description'],
                    'price' => $addon['price'],
                    'quantity' => 1,
                    'total_price' => $addon['price'],
                ];
            }
        }
    }
    
    public function completeBooking()
    {
        $this->validate([
            'paymentMethod' => 'required|in:stripe,razorpay',
        ]);
        
        try {
            $package = Package::find($this->packageId);
            
            // Prepare booking data
            $bookingData = [
                'package_id' => $this->packageId,
                'booking_date' => $this->bookingDate,
                'start_time' => $this->startTime,
                'end_time' => $this->endTime,
                'travelers_count' => $this->travelersCount,
                'travelers' => $this->travelers,
                'addons' => $this->selectedAddons,
                'special_requests' => null,
            ];
            
            // Create booking
            $this->booking = $this->bookingService->createBooking($bookingData);
            $this->bookingReference = $this->booking->booking_reference;
            
            // Simulate payment (in real implementation, integrate with Stripe/Razorpay)
            if ($this->paymentTestMode) {
                $this->booking = $this->bookingService->confirmBooking($this->booking);
            }
            
            $this->emit('bookingCompleted', $this->booking);
            
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
            return;
        }
    }
    
    public function goToStep($step)
    {
        if ($step < $this->currentStep) {
            $this->currentStep = $step;
        }
    }
    
    public function getTotalAmount()
    {
        if (!$this->pricingPreview) {
            return 0;
        }
        
        $total = $this->pricingPreview['total_amount'];
        
        foreach ($this->selectedAddons as $addon) {
            $total += $addon['total_price'];
        }
        
        return $total;
    }
    
    public function render()
    {
        $package = $this->packageId ? Package::find($this->packageId) : null;
        
        return view('livewire.booking.booking-wizard', [
            'package' => $package,
            'totalAmount' => $this->getTotalAmount(),
        ]);
    }
}
