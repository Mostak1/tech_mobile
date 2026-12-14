<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\EcommerceCoupon;
use App\Models\EcommerceCustomerAddress;
use App\Models\EcommerceInvoiceLink;
use App\Models\EcommerceOrderAttribution;
use App\Models\OnlineOrder;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Services\MetaConversionsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

    private const UPAZILAS = [
        1 => [
            ['id' => 101, 'district_id' => 1, 'name' => 'Dhanmondi'],
            ['id' => 102, 'district_id' => 1, 'name' => 'Gulshan'],
            ['id' => 103, 'district_id' => 1, 'name' => 'Mirpur'],
            ['id' => 104, 'district_id' => 1, 'name' => 'Uttara'],
            ['id' => 105, 'district_id' => 1, 'name' => 'Rampura'],
            ['id' => 106, 'district_id' => 1, 'name' => 'Savar'],
        ],
        2 => [
            ['id' => 201, 'district_id' => 2, 'name' => 'Gazipur Sadar'],
            ['id' => 202, 'district_id' => 2, 'name' => 'Tongi'],
        ],
        4 => [
            ['id' => 401, 'district_id' => 4, 'name' => 'Kotwali'],
            ['id' => 402, 'district_id' => 4, 'name' => 'Pahartali'],
        ],
    ];

    public function applyCoupon(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:64'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ]);

        $coupon = $this->findValidCoupon($data['code'], (float) $data['subtotal']);
        if (is_string($coupon)) {
            return response()->json(['message' => $coupon], 422);
        }

        $discountAmount = $this->calculateCouponDiscount($coupon, (float) $data['subtotal']);

        return response()->json([
            'data' => [
                'code' => $coupon->code,
                'type' => $coupon->type,
                'value' => (float) $coupon->value,
                'discount_amount' => $discountAmount,
            ],
        ]);
    }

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
            'coupon_code' => ['nullable', 'string', 'max:64'],
            'district' => ['nullable', 'string', 'max:100'],
            'name' => ['nullable', 'string', 'max:190'],
            'customer_name' => ['nullable', 'string', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'mobile' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:500'],
            'shipping_address' => ['nullable', 'string', 'max:500'],
            'attribution' => ['nullable', 'array'],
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

        // Coupon
        $couponDiscount = 0;
        $appliedCoupon = null;
        if (! empty($data['coupon_code'])) {
            $res = $this->findValidCoupon($data['coupon_code'], $subtotal);
            if (! is_string($res)) {
                $appliedCoupon = $res;
                $couponDiscount = $this->calculateCouponDiscount($res, $subtotal);
            }
        }

        // Shipping charge by district
        $s = store_settings();
        $shippingCharge = (float) ($s->shipping_default_charge ?? 0);
        if (! empty($data['district']) && is_array($s->shipping_district_charges)) {
            $districtKey = strtolower(trim((string) $data['district']));
            foreach ($s->shipping_district_charges as $k => $v) {
                if (strtolower(trim((string) $k)) === $districtKey) {
                    $shippingCharge = (float) $v;
                    break;
                }
            }
        }

        $grandTotal = round(max(0, $subtotal - $couponDiscount + $shippingCharge), 2);
        $clientId = $this->resolveClientId($request, $data);
        $paymentMethod = $data['payment_method'] ?? 'cod';
        $mappedMethod = in_array($paymentMethod, ['cash_on_delivery', 'cod'], true) ? 'cod' : 'mobile_money';
        $ref = method_exists(OnlineOrder::class, 'generateRef')
            ? OnlineOrder::generateRef()
            : ('SO-' . now()->format('Ymd') . '-' . str_pad((string) ((OnlineOrder::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT));

        $result = DB::transaction(function () use ($clientId, $warehouseId, $grandTotal, $normalizedItems, $ref, $mappedMethod, $appliedCoupon, $data) {
            $order = OnlineOrder::create([
                'date' => now()->toDateString(),
                'time' => now()->format('H:i:s'),
                'ref' => $ref,
                'status' => 'pending',
                'has_preorder_items' => false,
                'client_id' => $clientId,
                'warehouse_id' => $warehouseId,
                'total' => $grandTotal,
                'payment_method' => $mappedMethod,
                'payment_status' => 'pending',
            ]);
            $order->items()->createMany($normalizedItems);

            if ($appliedCoupon) {
                $appliedCoupon->increment('used_count');
            }

            $invoiceLink = EcommerceInvoiceLink::create([
                'online_order_id' => $order->id,
                'slug' => Str::random(40),
            ]);

            $attr = $data['attribution'] ?? [];
            if (! empty($attr) && is_array($attr)) {
                EcommerceOrderAttribution::create([
                    'online_order_id' => $order->id,
                    'fbclid' => $attr['fbclid'] ?? null,
                    'fbp' => $attr['fbp'] ?? null,
                    'fbc' => $attr['fbc'] ?? null,
                    'utm_source' => $attr['utm_source'] ?? null,
                    'utm_medium' => $attr['utm_medium'] ?? null,
                    'utm_campaign' => $attr['utm_campaign'] ?? null,
                    'landing_url' => $attr['landing_url'] ?? null,
                ]);
            }

            return ['order' => $order, 'invoice_slug' => $invoiceLink->slug];
        });

        /** @var OnlineOrder $order */
        $order = $result['order'];

        app(MetaConversionsService::class)->sendPurchase(
            $order,
            $data['attribution'] ?? [],
            $data['email'] ?? null,
            $data['phone'] ?? $data['mobile'] ?? null
        );

        return response()->json([
            'data' => [
                'id' => $order->id,
                'order_number' => $order->ref,
                'ref' => $order->ref,
                'invoice_slug' => $result['invoice_slug'],
                'status' => $order->status,
                'subtotal' => round($subtotal, 2),
                'discount' => round($couponDiscount, 2),
                'shipping' => round($shippingCharge, 2),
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
        return response()->json(['data' => self::UPAZILAS[$districtId] ?? []]);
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

    // ==================== CUSTOMER SAVED ADDRESSES ====================
    public function listAddresses(Request $request): JsonResponse
    {
        $userId = $this->authCustomerId($request);
        return response()->json([
            'data' => EcommerceCustomerAddress::where('ecommerce_client_id', $userId)->orderByDesc('id')->get(),
        ]);
    }

    public function storeAddress(Request $request): JsonResponse
    {
        $userId = $this->authCustomerId($request);
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:190'],
            'phone' => ['required', 'string', 'max:40'],
            'division' => ['nullable', 'string', 'max:80'],
            'district' => ['nullable', 'string', 'max:80'],
            'upazila' => ['nullable', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:500'],
            'is_default_shipping' => ['nullable', 'boolean'],
            'is_default_billing' => ['nullable', 'boolean'],
        ]);
        $data['ecommerce_client_id'] = $userId;
        $addr = EcommerceCustomerAddress::create($data);

        return response()->json(['data' => $addr], 201);
    }

    public function showAddress(Request $request, int $id): JsonResponse
    {
        $userId = $this->authCustomerId($request);
        $addr = EcommerceCustomerAddress::where('ecommerce_client_id', $userId)->findOrFail($id);

        return response()->json(['data' => $addr]);
    }

    public function updateAddress(Request $request, int $id): JsonResponse
    {
        $userId = $this->authCustomerId($request);
        $addr = EcommerceCustomerAddress::where('ecommerce_client_id', $userId)->findOrFail($id);
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:190'],
            'phone' => ['required', 'string', 'max:40'],
            'division' => ['nullable', 'string', 'max:80'],
            'district' => ['nullable', 'string', 'max:80'],
            'upazila' => ['nullable', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:500'],
        ]);
        $addr->update($data);

        return response()->json(['data' => $addr->fresh()]);
    }

    public function destroyAddress(Request $request, int $id): JsonResponse
    {
        $userId = $this->authCustomerId($request);
        EcommerceCustomerAddress::where('ecommerce_client_id', $userId)->whereKey($id)->delete();

        return response()->json(['success' => true]);
    }

    public function setDefaultShippingAddress(Request $request, int $id): JsonResponse
    {
        $userId = $this->authCustomerId($request);
        EcommerceCustomerAddress::where('ecommerce_client_id', $userId)->update(['is_default_shipping' => false]);
        $addr = EcommerceCustomerAddress::where('ecommerce_client_id', $userId)->findOrFail($id);
        $addr->update(['is_default_shipping' => true]);

        return response()->json(['data' => $addr->fresh()]);
    }

    public function setDefaultBillingAddress(Request $request, int $id): JsonResponse
    {
        $userId = $this->authCustomerId($request);
        EcommerceCustomerAddress::where('ecommerce_client_id', $userId)->update(['is_default_billing' => false]);
        $addr = EcommerceCustomerAddress::where('ecommerce_client_id', $userId)->findOrFail($id);
        $addr->update(['is_default_billing' => true]);

        return response()->json(['data' => $addr->fresh()]);
    }

    protected function authCustomerId(Request $request): int
    {
        $user = Auth::guard('store')->user() ?: $request->user();
        abort_if(! $user, 401);

        return (int) $user->id;
    }

    protected function findValidCoupon(string $code, float $subtotal)
    {
        $coupon = EcommerceCoupon::where('code', strtoupper(trim($code)))->where('is_active', true)->first();
        if (! $coupon) {
            return 'Invalid or inactive coupon code.';
        }
        if ($coupon->starts_at && now()->lt($coupon->starts_at)) {
            return 'This coupon is not active yet.';
        }
        if ($coupon->ends_at && now()->gt($coupon->ends_at)) {
            return 'This coupon has expired.';
        }
        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            return 'Coupon usage limit has been reached.';
        }
        if ($subtotal < (float) $coupon->min_order) {
            return 'Minimum order amount for this coupon is ' . $coupon->min_order . '.';
        }

        return $coupon;
    }

    protected function calculateCouponDiscount(EcommerceCoupon $coupon, float $subtotal): float
    {
        $discount = $coupon->type === 'percent'
            ? ($subtotal * ((float) $coupon->value / 100))
            : (float) $coupon->value;

        if ($coupon->max_discount !== null && $discount > (float) $coupon->max_discount) {
            $discount = (float) $coupon->max_discount;
        }

        return round(min($subtotal, max(0, $discount)), 2);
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
