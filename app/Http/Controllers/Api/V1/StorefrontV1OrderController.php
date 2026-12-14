<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\OnlineOrder;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StorefrontV1OrderController extends Controller
{
    private const DIVISIONS = [
        ['id' => 1, 'name' => 'Dhaka'],
        ['id' => 2, 'name' => 'Chattogram'],
        ['id' => 3, 'name' => 'Rajshahi'],
        ['id' => 4, 'name' => 'Khulna'],
        ['id' => 5, 'name' => 'Barishal'],
        ['id' => 6, 'name' => 'Sylhet'],
        ['id' => 7, 'name' => 'Rangpur'],
        ['id' => 8, 'name' => 'Mymensingh'],
    ];

    private const DISTRICTS = [
        ['id' => 1, 'division_id' => 1, 'name' => 'Dhaka'],
        ['id' => 2, 'division_id' => 1, 'name' => 'Gazipur'],
        ['id' => 3, 'division_id' => 1, 'name' => 'Narayanganj'],
        ['id' => 4, 'division_id' => 2, 'name' => 'Chattogram'],
        ['id' => 5, 'division_id' => 2, 'name' => 'Cumilla'],
        ['id' => 6, 'division_id' => 3, 'name' => 'Rajshahi'],
        ['id' => 7, 'division_id' => 4, 'name' => 'Khulna'],
        ['id' => 8, 'division_id' => 5, 'name' => 'Barishal'],
        ['id' => 9, 'division_id' => 6, 'name' => 'Sylhet'],
        ['id' => 10, 'division_id' => 7, 'name' => 'Rangpur'],
        ['id' => 11, 'division_id' => 8, 'name' => 'Mymensingh'],
    ];

    public function checkout(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.variation_id' => ['nullable', 'integer'],
            'items.*.product_variant_id' => ['nullable', 'integer'],
            'items.*.qty' => ['nullable', 'numeric', 'min:1'],
            'items.*.quantity' => ['nullable', 'numeric', 'min:1'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'name' => ['nullable', 'string', 'max:190'],
            'customer_name' => ['nullable', 'string', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'mobile' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:500'],
            'shipping_address' => ['nullable', 'string', 'max:500'],
        ]);

        $warehouseId = (int) DB::table('store_settings')->value('default_warehouse_id');
        if (! $warehouseId || ! Warehouse::whereKey($warehouseId)->exists()) {
            $warehouseId = (int) Warehouse::value('id');
        }
        if (! $warehouseId) {
            return response()->json(['message' => 'No warehouse configured.'], 422);
        }

        $ids = collect($data['items'])->pluck('product_id')->unique()->values();
        $products = Product::whereIn('id', $ids)->get()->keyBy('id');
        if ($products->count() !== $ids->count()) {
            return response()->json(['message' => 'Some products were not found.'], 422);
        }

        $subtotal = 0;
        $normalizedItems = [];
        foreach ($data['items'] as $row) {
            $product = $products->get((int) $row['product_id']);
            $qty = (float) ($row['qty'] ?? $row['quantity'] ?? 1);
            $variantId = $row['product_variant_id'] ?? $row['variation_id'] ?? null;
            if ($variantId && (int) $variantId === (int) $product->id) {
                $variantId = null;
            }
            $variant = $variantId ? ProductVariant::find($variantId) : null;

            $unitPrice = $variant ? (float) $variant->price : (float) ($product->computeFinalPrice()['final'] ?? $product->price);
            $lineTotal = round($unitPrice * $qty, 2);
            $subtotal += $lineTotal;

            $normalizedItems[] = [
                'product_id' => $product->id,
                'product_variant_id' => $variant ? $variant->id : null,
                'qty' => $qty,
                'price' => $unitPrice,
                'line_total' => $lineTotal,
                'TaxNet' => (float) ($product->TaxNet ?? 0),
                'discount' => (float) ($product->discount ?? 0),
                'discount_method' => (string) ($product->discount_method ?? '1'),
                'tax_method' => (string) ($product->tax_method ?? '1'),
                'is_preorder' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        $clientId = $this->resolveClientId($request, $data);
        $paymentMethod = $data['payment_method'] ?? 'cod';
        $mappedMethod = in_array($paymentMethod, ['cash_on_delivery', 'cod'], true) ? 'cod' : 'mobile_money';
        $ref = method_exists(OnlineOrder::class, 'generateRef')
            ? OnlineOrder::generateRef()
            : ('SO-' . now()->format('Ymd') . '-' . str_pad((string) ((OnlineOrder::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT));

        $order = DB::transaction(function () use ($clientId, $warehouseId, $subtotal, $normalizedItems, $ref, $mappedMethod) {
            $order = OnlineOrder::create([
                'date' => now()->toDateString(),
                'time' => now()->format('H:i:s'),
                'ref' => $ref,
                'status' => 'pending',
                'has_preorder_items' => false,
                'client_id' => $clientId,
                'warehouse_id' => $warehouseId,
                'total' => round($subtotal, 2),
                'payment_method' => $mappedMethod,
                'payment_status' => 'pending',
            ]);
            $order->items()->createMany($normalizedItems);

            return $order;
        });

        return response()->json([
            'data' => [
                'id' => $order->id,
                'order_number' => $order->ref,
                'ref' => $order->ref,
                'status' => $order->status,
                'total' => (float) $order->total,
                'payment_method' => $order->payment_method,
                'payment_status' => $order->payment_status,
            ],
        ], 201);
    }

    public function getDivisions(): JsonResponse
    {
        return response()->json(['data' => self::DIVISIONS]);
    }

    public function getDistrictsByDivision(int $divisionId): JsonResponse
    {
        $list = array_values(array_filter(self::DISTRICTS, fn ($d) => $d['division_id'] === $divisionId));

        return response()->json(['data' => $list]);
    }

    public function getDistricts(): JsonResponse
    {
        return response()->json(['data' => self::DISTRICTS]);
    }

    public function getUpazilasByDistrict(int $districtId): JsonResponse
    {
        return response()->json(['data' => []]);
    }

    public function listOrders(Request $request): JsonResponse
    {
        $user = Auth::guard('store')->user() ?: $request->user();
        if (! $user) {
            return response()->json(['data' => []]);
        }

        $clientId = $user->client_id ?? $user->id;
        $orders = OnlineOrder::where('client_id', $clientId)->orderByDesc('id')->take(25)->get();

        return response()->json([
            'data' => $orders->map(fn ($o) => [
                'id' => $o->id,
                'order_number' => $o->ref,
                'date' => (string) $o->date,
                'status' => $o->status,
                'total' => (float) $o->total,
                'payment_method' => $o->payment_method,
                'payment_status' => $o->payment_status,
            ])->values()->all(),
        ]);
    }

    public function getOrder(Request $request, int $orderId): JsonResponse
    {
        $order = OnlineOrder::with('items')->findOrFail($orderId);

        return response()->json([
            'data' => [
                'id' => $order->id,
                'order_number' => $order->ref,
                'date' => (string) $order->date,
                'status' => $order->status,
                'total' => (float) $order->total,
                'payment_method' => $order->payment_method,
                'payment_status' => $order->payment_status,
                'items' => $order->items,
            ],
        ]);
    }

    protected function resolveClientId(Request $request, array $data): ?int
    {
        $storeUser = Auth::guard('store')->user();
        if ($storeUser && ! empty($storeUser->client_id)) {
            return (int) $storeUser->client_id;
        }

        $phone = trim((string) ($data['phone'] ?? $data['mobile'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $name = trim((string) ($data['name'] ?? $data['customer_name'] ?? 'Guest Customer'));
        $address = trim((string) ($data['address'] ?? $data['shipping_address'] ?? 'N/A'));

        if ($phone !== '') {
            $existing = Client::where('phone', $phone)->whereNull('deleted_at')->first();
            if ($existing) {
                return (int) $existing->id;
            }
        }

        $nextCode = ((int) Client::max('code')) + 1;
        $client = Client::create([
            'name' => $name ?: 'Guest Customer',
            'code' => $nextCode,
            'email' => $email !== '' ? $email : ('guest_' . uniqid() . '@store.local'),
            'phone' => $phone !== '' ? $phone : '0000000000',
            'country' => 'Bangladesh',
            'city' => 'Dhaka',
            'adresse' => $address ?: 'N/A',
        ]);

        return (int) $client->id;
    }
}
