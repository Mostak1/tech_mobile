<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\EcommerceInvoiceLink;
use Illuminate\Http\JsonResponse;

class StorefrontV1InvoiceController extends Controller
{
    public function show(string $slug): JsonResponse
    {
        $link = EcommerceInvoiceLink::with(['order.items.product', 'order.client'])
            ->where('slug', $slug)
            ->firstOrFail();

        $order = $link->order;
        abort_if(! $order, 404);

        return response()->json([
            'data' => [
                'id' => $order->id,
                'order_number' => $order->ref,
                'date' => (string) $order->date,
                'time' => (string) $order->time,
                'status' => $order->status,
                'total' => (float) $order->total,
                'payment_method' => $order->payment_method,
                'payment_status' => $order->payment_status,
                'client' => $order->client ? [
                    'name' => $order->client->name,
                    'phone' => $order->client->phone,
                    'email' => $order->client->email,
                    'address' => $order->client->adresse,
                ] : null,
                'items' => collect($order->items ?? [])->map(fn ($it) => [
                    'product_id' => $it->product_id,
                    'name' => optional($it->product)->name ?? ('Product #' . $it->product_id),
                    'qty' => (float) $it->qty,
                    'price' => (float) $it->price,
                    'line_total' => (float) $it->line_total,
                ])->values()->all(),
            ],
        ]);
    }
}
