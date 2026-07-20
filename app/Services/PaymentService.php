<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Stripe\Stripe as StripeClient;
use Stripe\Charge;
use Razorpay\Api\Api as RazorpayClient;
use Razorpay\Api\Order as RazorpayOrder;
use Exception;

class PaymentService
{
    protected $stripeSecret;
    protected $razorpayKeyId;
    protected $razorpayKeySecret;

    public function __construct()
    {
        $this->stripeSecret = config('services.stripe.secret');
        $this->razorpayKeyId = config('services.razorpay.key_id');
        $this->razorpayKeySecret = config('services.razorpay.key_secret');
    }

    /**
     * Create a payment intent using Stripe.
     */
    public function createStripePaymentIntent($amount, $currency = 'usd', $metadata = [])
    {
        try {
            StripeClient::setApiKey($this->stripeSecret);
            
            $paymentIntent = \Stripe\PaymentIntent::create([
                'amount' => $amount * 100, // Stripe uses cents
                'currency' => $currency,
                'metadata' => $metadata,
            ]);

            return [
                'success' => true,
                'client_secret' => $paymentIntent->client_secret,
                'payment_intent_id' => $paymentIntent->id,
            ];
        } catch (Exception $e) {
            Log::error('Stripe payment intent creation failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Create an order using Razorpay.
     */
    public function createRazorpayOrder($amount, $currency = 'INR', $receipt = null)
    {
        try {
            $api = new RazorpayClient($this->razorpayKeyId, $this->razorpayKeySecret);
            
            $orderData = [
                'receipt' => $receipt ?? 'order_' . time(),
                'amount' => $amount * 100, // Razorpay uses paise
                'currency' => $currency,
                'payment_capture' => 1, // Auto capture
            ];

            $razorpayOrder = $api->order->create($orderData);

            return [
                'success' => true,
                'order_id' => $razorpayOrder->id,
                'amount' => $razorpayOrder->amount,
                'currency' => $razorpayOrder->currency,
            ];
        } catch (Exception $e) {
            Log::error('Razorpay order creation failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Verify a Razorpay payment signature.
     */
    public function verifyRazorpayPayment($razorpayOrderId, $razorpayPaymentId, $razorpaySignature)
    {
        try {
            $api = new RazorpayApi($this->razorpayKeyId, $this->razorpayKeySecret);
            
            $attributes = [
                'razorpay_order_id' => $razorpayOrderId,
                'razorpay_payment_id' => $razorpayPaymentId,
                'razorpay_signature' => $razorpaySignature,
            ];

            $api->utility->verifyPaymentSignature($attributes);

            return [
                'success' => true,
            ];
        } catch (Exception $e) {
            Log::error('Razorpay payment verification failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Process a refund using Stripe.
     */
    public function refundStripePayment($paymentIntentId, $amount = null)
    {
        try {
            StripeClient::setApiKey($this->stripeSecret);
            
            $refundParams = [
                'payment_intent' => $paymentIntentId,
            ];

            if ($amount) {
                $refundParams['amount'] = $amount * 100;
            }

            $refund = \Stripe\Refund::create($refundParams);

            return [
                'success' => true,
                'refund_id' => $refund->id,
                'amount' => $refund->amount / 100,
            ];
        } catch (Exception $e) {
            Log::error('Stripe refund failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Process a refund using Razorpay.
     */
    public function refundRazorpayPayment($paymentId, $amount = null)
    {
        try {
            $api = new RazorpayClient($this->razorpayKeyId, $this->razorpayKeySecret);
            
            $refundData = [
                'payment_id' => $paymentId,
            ];

            if ($amount) {
                $refundData['amount'] = $amount * 100;
            }

            $refund = $api->payment->refund($paymentId, $refundData);

            return [
                'success' => true,
                'refund_id' => $refund->id,
                'amount' => $refund->amount / 100,
            ];
        } catch (Exception $e) {
            Log::error('Razorpay refund failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get payment method configuration for frontend.
     */
    public function getPaymentConfig($method)
    {
        return match($method) {
            'stripe' => [
                'publishable_key' => config('services.stripe.publishable_key'),
                'test_mode' => config('services.stripe.test_mode', true),
            ],
            'razorpay' => [
                'key_id' => config('services.razorpay.key_id'),
                'test_mode' => config('services.razorpay.test_mode', true),
            ],
            default => [],
        };
    }
}
