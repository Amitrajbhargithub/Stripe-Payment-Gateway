<?php

namespace App\Http\Controllers;

use App\Models\AdminSetting;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Stripe\StripeClient;
use App\Models\User;

class PaymentController extends Controller
{
    protected $stripe;

    public function __construct()
    {
        $this->stripe = new StripeClient(env('STRIPE_SECRET'));
    }

    // Vendor Onboarding
    public function createOnboardingLink()
    {
        $user = auth('api')->user();

        if ($user->role !== 'vendor') {
            return response()->json(['error' => 'Only vendors can onboard'], 403);
        }

        if (!$user->stripe_account_id) {
             // Create if missing (sanity check, usually created at register)
             $account = $this->stripe->accounts->create(['type' => 'express', 'email' => $user->email]);
             $user->update(['stripe_account_id' => $account->id]);
        }

        $accountLink = $this->stripe->accountLinks->create([
            'account' => $user->stripe_account_id,
            'refresh_url' => env('APP_URL') . '/api/vendor/onboarding/refresh',
            'return_url' => env('APP_URL') . '/api/vendor/onboarding/return',
            'type' => 'account_onboarding',
        ]);

        return response()->json(['url' => $accountLink->url]);
    }

    public function onboardingReturn()
    {
        // Ideally verify capability here
         return response()->json(['message' => 'Onboarding returned. Please check status.']);
    }
    
    // Check Vendor Status (KYC)
    public function checkVendorStatus()
    {
        $user = auth('api')->user();
        if ($user->role !== 'vendor') return response()->json(['error' => 'Not a vendor'], 403);

        $account = $this->stripe->accounts->retrieve($user->stripe_account_id);
        
        $isEnabled = $account->charges_enabled && $account->payouts_enabled;
        if($isEnabled) {
            $user->update(['stripe_account_enabled' => true]);
        }

        return response()->json(['account' => $account]);
    }

    // Checkout / Pay
    public function checkout(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        $user = auth('api')->user();
        $product = Product::with('vendor')->findOrFail($request->product_id);

        // Check if vendor can accept payments
        // if (!$product->vendor->stripe_account_enabled) {
        //    return response()->json(['error' => 'Vendor not ready to accept payments'], 400);
        // } 
        // Note: Stripe will error if we try to transfer to restricted account, so we can let Stripe handle or check manually.

        // Calculate Fee
        $commissionPercent = AdminSetting::where('key', 'commission_percent')->value('value') ?? 2;
        $amountCents = (int) ($product->price * 100);
        $adminFeeCents = (int) ($amountCents * ($commissionPercent / 100));
        $vendorAmountCents = $amountCents - $adminFeeCents;

        try {
            $paymentIntent = $this->stripe->paymentIntents->create([
                'amount' => $amountCents,
                'currency' => 'usd',
                'payment_method_types' => ['card'],
                'application_fee_amount' => $adminFeeCents,
                'transfer_data' => [
                    'destination' => $product->vendor->stripe_account_id,
                ],
            ]);

            // Save Order
            $order = Order::create([
                'customer_id' => $user->id,
                'product_id' => $product->id,
                'total_amount' => $product->price,
                'admin_fee' => $adminFeeCents / 100,
                'vendor_amount' => $vendorAmountCents / 100,
                'stripe_payment_intent_id' => $paymentIntent->id,
                'status' => 'pending',
            ]);

            return response()->json([
                'client_secret' => $paymentIntent->client_secret,
                'order_id' => $order->id
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    
    // Simulate webhook or confirm for generic testing (User didn't ask for full webhook implementation but mentioned "accepted" status)
    public function confirmPayment(Request $request) {
        // In real app, listen to webhook. Here we just update order for demo if needed.
        // Or user just pays on frontend with client_secret.
        // We will expose an endpoint to mark as paid if we want manual testing without real stripe hooks
        
         $request->validate(['order_id' => 'required']);
         $order = Order::findOrFail($request->order_id);
         $order->update(['status' => 'paid']);
         return response()->json(['status' => 'paid']);
    }
}
