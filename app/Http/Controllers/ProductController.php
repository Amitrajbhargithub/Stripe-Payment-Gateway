<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index()
    {
        return response()->json(Product::with('vendor:id,name')->get());
    }

    public function store(Request $request)
    {
        $user = auth('api')->user();
        if ($user->role !== 'vendor') {
            return response()->json(['error' => 'Only vendors can create products'], 403);
        }

        $request->validate([
            'name' => 'required|string',
            'price' => 'required|numeric|min:0.50', // Stripe min usually
        ]);

        $product = Product::create([
            'vendor_id' => $user->id,
            'name' => $request->name,
            'price' => $request->price,
        ]);

        return response()->json($product, 201);
    }
}
