<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProductRequestController extends Controller
{
    public function index(Request $request)
    {
        $productRequests = ProductRequest::with('customer.tenant')
            ->orderByDesc('created_at')
            ->paginate(15);

        return Inertia::render('Admin/ProductRequests/Index', [
            'productRequests' => $productRequests,
        ]);
    }
}
