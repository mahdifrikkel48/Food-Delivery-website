<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request)
    {
        $data = $request->validated();

        $qtyByName = [];
        foreach ($data['items'] as $line) {
            $qtyByName[$line['name']] = ($qtyByName[$line['name']] ?? 0) + $line['qty'];
        }

        $products = Product::whereIn('name', array_keys($qtyByName))
            ->where('available', true)
            ->get()
            ->keyBy('name');

        if ($products->count() !== count($qtyByName)) {
            return response()->json(['message' => 'Some products are not available.'], 422);
        }

        $order = DB::transaction(function () use ($data, $qtyByName, $products) {
            $total = 0;
            foreach ($qtyByName as $name => $qty) {
                $total += $products[$name]->price * $qty;
            }

            $order = Order::create([
                'reference'      => 'FD-' . strtoupper(Str::random(6)),
                'customer_name'  => $data['name'],
                'phone'          => $data['phone'],
                'address'        => $data['address'],
                'delivery_date'  => $data['date'],
                'delivery_time'  => $data['time'],
                'notes'          => $data['notes'] ?? null,
                'payment_method' => $data['payment_method'],
                'payment_status' => 'pending',
                'card_last4'     => $data['payment_method'] === 'card' ? $data['card_last4'] : null,
                'status'         => 'pending',
                'total'          => round($total, 2),
            ]);

            foreach ($qtyByName as $name => $qty) {
                $order->items()->create([
                    'product_id' => $products[$name]->id,
                    'name'       => $name,
                    'price'      => $products[$name]->price,
                    'quantity'   => $qty,
                ]);
            }

            return $order;
        });

        return response()->json([
            'message' => 'Order created',
            'order'   => $order->load('items'),
        ], 201);
    }
}