<?php

namespace App\Http\Controllers;

use App\Models\AdminSetting;
use App\Models\Order;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function setCommission(Request $request)
    {
        $request->validate([
            'percent' => 'required|numeric|min:0|max:100',
        ]);

        AdminSetting::updateOrCreate(
            ['key' => 'commission_percent'],
            ['value' => $request->percent]
        );

        return response()->json(['message' => 'Commission updated successfully', 'percent' => $request->percent]);
    }

    public function stats()
    {
        // Admin total earnings
        $totalAdminEarnings = Order::where('status', 'paid')->sum('admin_fee');

        // Vendor earnings
        $vendorEarnings = Order::where('status', 'paid')
            ->selectRaw('vendor_amount, product_id') // simple aggregation, ideally group by vendor
            ->get();

        // Detailed Transaction Stats
        $transactions = Order::with(['customer', 'product.vendor'])->get();

        return response()->json([
            'total_admin_earnings' => $totalAdminEarnings,
            'transactions' => $transactions,
        ]);
    }
}
