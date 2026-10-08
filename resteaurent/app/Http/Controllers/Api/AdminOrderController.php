<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class AdminOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with('items')->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($term = $request->query('q')) {
            $query->where(function ($w) use ($term) {
                $w->where('reference', 'like', "%{$term}%")
                  ->orWhere('customer_name', 'like', "%{$term}%")
                  ->orWhere('phone', 'like', "%{$term}%");
            });
        }

        return $query->paginate(15);
    }

    public function stats()
    {
        return [
            'total'     => Order::count(),
            'pending'   => Order::where('status', 'pending')->count(),
            'confirmed' => Order::where('status', 'confirmed')->count(),
            'delivered' => Order::where('status', 'delivered')->count(),
            'cancelled' => Order::where('status', 'cancelled')->count(),
            'today'     => Order::whereDate('created_at', today())->count(),
            'revenue'   => (float) Order::where('status', '!=', 'cancelled')->sum('total'),
        ];
    }

    public function show(Order $order)
    {
        return $order->load('items');
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate([
            'status'         => ['sometimes', 'in:pending,confirmed,delivered,cancelled'],
            'payment_status' => ['sometimes', 'in:pending,paid,failed'],
        ]);

        $order->update($data);

        return $order->load('items');
    }

    public function destroy(Order $order)
    {
        $order->delete();

        return response()->json(['message' => 'Deleted']);
    }
}