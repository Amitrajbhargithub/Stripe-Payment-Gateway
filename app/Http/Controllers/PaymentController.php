<?php

namespace App\Http\Controllers;

use App\Models\AdminSetting;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Stripe\StripeClient;
use App\Models\User;
use App\Models\Card;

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
            'card_id' => 'nullable|exists:cards,id', // Optional: use saved card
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
            $paymentIntentData = [
                'amount' => $amountCents,
                'currency' => 'usd',
                'payment_method_types' => ['card'],
                'application_fee_amount' => $adminFeeCents,
                'transfer_data' => [
                    'destination' => $product->vendor->stripe_account_id,
                ],
            ];

            // If using saved card, attach customer and payment method
            if ($request->card_id) {
                $card = $user->cards()->findOrFail($request->card_id);
                $customerId = $this->ensureStripeCustomer($user);

                $paymentIntentData['customer'] = $customerId;
                $paymentIntentData['payment_method'] = $card->stripe_payment_method_id;
                $paymentIntentData['confirm'] = true; // Auto-confirm with saved card
                $paymentIntentData['off_session'] = true; // For saved cards
            }

            $paymentIntent = $this->stripe->paymentIntents->create($paymentIntentData);

            // Save Order
            $order = Order::create([
                'customer_id' => $user->id,
                'product_id' => $product->id,
                'total_amount' => $product->price,
                'admin_fee' => $adminFeeCents / 100,
                'vendor_amount' => $vendorAmountCents / 100,
                'stripe_payment_intent_id' => $paymentIntent->id,
                'status' => $request->card_id ? 'paid' : 'pending', // Auto-paid if using saved card
            ]);

            $response = [
                'order_id' => $order->id
            ];

            if (!$request->card_id) {
                $response['client_secret'] = $paymentIntent->client_secret;
            }

            return response()->json($response);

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

    // Card Management Methods

    // Ensure user has a Stripe customer
    private function ensureStripeCustomer(User $user)
    {
        if (!$user->stripe_customer_id) {
            $customer = $this->stripe->customers->create([
                'email' => $user->email,
                'name' => $user->name,
            ]);
            $user->update(['stripe_customer_id' => $customer->id]);
        }
        return $user->stripe_customer_id;
    }

    // Add a card using Stripe token
    public function addCard(Request $request)
    {
        $request->validate([
            'token' => 'required|string', // Stripe token from frontend
        ]);

        $user = auth('api')->user();

        try {
            // Ensure user has Stripe customer
            $customerId = $this->ensureStripeCustomer($user);

            // Create payment method from token
            $paymentMethod = $this->stripe->paymentMethods->create([
                'type' => 'card',
                'card' => ['token' => $request->token],
            ]);

            // Attach payment method to customer
            $this->stripe->paymentMethods->attach($paymentMethod->id, [
                'customer' => $customerId,
            ]);

            // Save card details locally
            $card = Card::create([
                'user_id' => $user->id,
                'stripe_payment_method_id' => $paymentMethod->id,
                'last4' => $paymentMethod->card->last4,
                'brand' => $paymentMethod->card->brand,
                'exp_month' => $paymentMethod->card->exp_month,
                'exp_year' => $paymentMethod->card->exp_year,
                'is_default' => $user->cards()->count() === 0, // First card is default
            ]);

            return response()->json([
                'message' => 'Card added successfully',
                'card' => $card
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // List user's saved cards
    public function listCards()
    {
        $user = auth('api')->user();
        $cards = $user->cards()->orderBy('is_default', 'desc')->get();

        return response()->json(['cards' => $cards]);
    }

    // Set default card
    public function setDefaultCard(Request $request)
    {
        $request->validate([
            'card_id' => 'required|exists:cards,id',
        ]);

        $user = auth('api')->user();
        $card = $user->cards()->findOrFail($request->card_id);

        // Remove default from all cards
        $user->cards()->update(['is_default' => false]);

        // Set this card as default
        $card->update(['is_default' => true]);

        return response()->json(['message' => 'Default card updated']);
    }

    // Delete a card
    public function deleteCard(Request $request)
    {
        $request->validate([
            'card_id' => 'required|exists:cards,id',
        ]);

        $user = auth('api')->user();
        $card = $user->cards()->findOrFail($request->card_id);

        try {
            // Detach from Stripe
            $this->stripe->paymentMethods->detach($card->stripe_payment_method_id);

            // Delete from database
            $card->delete();

            return response()->json(['message' => 'Card deleted successfully']);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
