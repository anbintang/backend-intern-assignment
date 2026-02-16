<?php

namespace App\Http\Controllers\Api;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\OrderStoreRequest;
use App\Http\Resources\OrderResource;

class OrderController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $perPage = (int) $request->query('per_page', 10);

        $orders = Order::query()
            ->with(['user', 'items.product'])
            ->latest()
            ->paginate($perPage);

        return $this->ok([
            'items' => OrderResource::collection($orders),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'last_page' => $orders->lastPage(),
            ],
        ], 'Orders fetched.');
    }

    public function show(Order $order)
    {
        $order->load(['user', 'items.product']);

        return $this->ok(new OrderResource($order), 'Order fetched.');
    }

    public function store(OrderStoreRequest $request)
    {
        $payload = $request->validated();
        $userId = optional($request->user())->id;

        $order = DB::transaction(function () use ($payload, $userId) {
            $itemsInput = $payload['items'];

            $productIds = collect($itemsInput)->pluck('product_id')->unique()->values()->all();

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->get()
                ->keyBy('id');

            $inactiveIds = collect($itemsInput)
                ->filter(function ($it) use ($products) {
                    $p = $products->get($it['product_id']);
                    return !$p || $p->status !== 'active';
                })
                ->pluck('product_id')
                ->unique()
                ->values();

            if ($inactiveIds->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'items' => ['Only active products can be ordered.'],
                ]);
            }

            $order = Order::create([
                'user_id' => $userId,
                'customer_name' => $payload['name'],
                'customer_email' => $payload['email'],
                'status' => 'pending',
                'total_price' => 0,
            ]);

            $total = 0;

            foreach ($itemsInput as $it) {
                $product = $products->get($it['product_id']);

                $qty = (int) $it['qty'];
                $price = (float) $product->price;
                $subtotal = $price * $qty;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'qty' => $qty,
                    'price' => $price,
                    'subtotal' => $subtotal,
                ]);

                $total += $subtotal;
            }

            $order->update(['total_price' => $total]);

            return $order;
        });

        $order->load(['user', 'items.product']);

        return $this->ok(new OrderResource($order), 'Order created.', 201);
    }
}