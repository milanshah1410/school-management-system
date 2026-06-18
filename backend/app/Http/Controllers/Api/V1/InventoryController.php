<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InventoryCategory;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Vendor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    // ── Stats ─────────────────────────────────────────────────────────

    public function stats(): JsonResponse
    {
        return $this->success([
            'total_products'  => Product::where('status', 'active')->count(),
            'low_stock'       => Product::whereRaw('current_stock <= min_stock_level')->where('status', 'active')->count(),
            'total_vendors'   => Vendor::where('status', 'active')->count(),
            'pending_orders'  => PurchaseOrder::where('status', 'pending')->count(),
            'total_stock_value' => Product::selectRaw('SUM(current_stock * unit_price) as total')->value('total') ?? 0,
        ]);
    }

    // ── Categories ────────────────────────────────────────────────────

    public function categories(): JsonResponse
    {
        return $this->success(InventoryCategory::withCount('products')->where('status', 'active')->get());
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $request->validate(['name' => 'required|string|max:100|unique:inventory_categories,name']);
        return $this->created(InventoryCategory::create($request->only(['name', 'description'])));
    }

    public function destroyCategory(int $id): JsonResponse
    {
        $cat = InventoryCategory::find($id);
        if (! $cat) return $this->notFound('Category not found.');
        $cat->update(['status' => 'inactive']);
        return $this->success(null, 'Category deactivated.');
    }

    // ── Vendors ───────────────────────────────────────────────────────

    public function vendors(Request $request): JsonResponse
    {
        $vendors = Vendor::withCount('purchaseOrders')
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%$s%"))
            ->latest()
            ->paginate($request->input('per_page', 20));

        return $this->success($vendors);
    }

    public function storeVendor(Request $request): JsonResponse
    {
        $request->validate([
            'name'  => 'required|string|max:200',
            'phone' => 'required|string|max:20',
        ]);

        $vendor = Vendor::create(array_merge(
            $request->only(['name', 'contact_person', 'phone', 'email', 'address', 'gst_number']),
            ['status' => 'active']
        ));

        return $this->created($vendor);
    }

    public function updateVendor(Request $request, int $id): JsonResponse
    {
        $vendor = Vendor::find($id);
        if (! $vendor) return $this->notFound('Vendor not found.');
        $vendor->update($request->only(['name', 'contact_person', 'phone', 'email', 'address', 'gst_number', 'status']));
        return $this->success($vendor->fresh());
    }

    public function destroyVendor(int $id): JsonResponse
    {
        $vendor = Vendor::find($id);
        if (! $vendor) return $this->notFound('Vendor not found.');
        $vendor->delete();
        return $this->success(null, 'Vendor deleted.');
    }

    // ── Products ──────────────────────────────────────────────────────

    public function products(Request $request): JsonResponse
    {
        $products = Product::with('category')
            ->when($request->category_id, fn($q, $c) => $q->where('category_id', $c))
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->when($request->low_stock, fn($q) => $q->whereRaw('current_stock <= min_stock_level'))
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%$s%")->orWhere('sku', 'like', "%$s%"))
            ->latest()
            ->paginate($request->input('per_page', 20));

        return $this->success($products);
    }

    public function storeProduct(Request $request): JsonResponse
    {
        $request->validate([
            'category_id' => 'required|exists:inventory_categories,id',
            'name'        => 'required|string|max:200',
        ]);

        $product = Product::create(array_merge(
            $request->only(['category_id', 'name', 'sku', 'unit', 'min_stock_level', 'unit_price', 'description']),
            ['current_stock' => $request->input('current_stock', 0), 'status' => 'active']
        ));

        return $this->created($product->load('category'));
    }

    public function updateProduct(Request $request, int $id): JsonResponse
    {
        $product = Product::find($id);
        if (! $product) return $this->notFound('Product not found.');
        $product->update($request->only(['category_id', 'name', 'sku', 'unit', 'current_stock', 'min_stock_level', 'unit_price', 'description', 'status']));
        return $this->success($product->fresh('category'));
    }

    public function destroyProduct(int $id): JsonResponse
    {
        $product = Product::find($id);
        if (! $product) return $this->notFound('Product not found.');
        $product->delete();
        return $this->success(null, 'Product deleted.');
    }

    // ── Purchase Orders ────────────────────────────────────────────────

    public function orders(Request $request): JsonResponse
    {
        $orders = PurchaseOrder::with(['vendor', 'items.product'])
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->when($request->vendor_id, fn($q, $v) => $q->where('vendor_id', $v))
            ->latest()
            ->paginate($request->input('per_page', 20));

        return $this->success($orders);
    }

    public function storeOrder(Request $request): JsonResponse
    {
        $request->validate([
            'vendor_id'  => 'required|exists:vendors,id',
            'order_date' => 'required|date',
            'items'      => 'required|array|min:1',
        ]);

        $order = DB::transaction(function () use ($request) {
            $number = 'PO/' . date('Y') . '/' . str_pad(PurchaseOrder::count() + 1, 4, '0', STR_PAD_LEFT);
            $total  = 0;

            $po = PurchaseOrder::create([
                'vendor_id'    => $request->vendor_id,
                'order_number' => $number,
                'order_date'   => $request->order_date,
                'delivery_date'=> $request->delivery_date,
                'status'       => 'pending',
                'remarks'      => $request->remarks,
                'ordered_by'   => $request->user()->id,
            ]);

            foreach ($request->items as $item) {
                $line = $item['quantity_ordered'] * $item['unit_price'];
                $total += $line;
                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'product_id'        => $item['product_id'],
                    'quantity_ordered'  => $item['quantity_ordered'],
                    'quantity_received' => 0,
                    'unit_price'        => $item['unit_price'],
                    'total_price'       => $line,
                ]);
            }

            $po->update(['total_amount' => $total]);
            return $po->load(['vendor', 'items.product']);
        });

        return $this->created($order);
    }

    public function receiveOrder(Request $request, int $id): JsonResponse
    {
        $order = PurchaseOrder::with('items')->find($id);
        if (! $order) return $this->notFound('Order not found.');

        DB::transaction(function () use ($request, $order) {
            foreach ($request->input('items', []) as $item) {
                $poi = PurchaseOrderItem::find($item['id']);
                if (! $poi) continue;

                $received = $item['quantity_received'];
                $poi->update(['quantity_received' => $received]);

                // Update stock
                Product::find($poi->product_id)?->increment('current_stock', $received);
            }

            // Update order status
            $order->refresh();
            $allReceived = $order->items->every(fn($i) => $i->quantity_received >= $i->quantity_ordered);
            $anyReceived = $order->items->some(fn($i) => $i->quantity_received > 0);
            $order->update(['status' => $allReceived ? 'received' : ($anyReceived ? 'partial' : 'pending')]);
        });

        return $this->success($order->fresh(['vendor', 'items.product']), 'Order updated.');
    }
}
