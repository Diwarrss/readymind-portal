<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ProductRequest;
use Illuminate\Http\Request;

class ProductRequestController extends Controller
{
    public function store(Request $request)
    {
        $customer = $request->user('customer');

        $validated = $request->validate([
            'product_description' => ['required', 'string', 'max:2000'],
        ]);

        ProductRequest::create([
            'customer_id' => $customer->id,
            'product_description' => $validated['product_description'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'Solicitud enviada correctamente.');
    }
}
