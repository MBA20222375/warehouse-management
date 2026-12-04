<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockService;
use App\Services\TransferService;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function warehouses(Request $request)
    {
        abort_unless($request->user()->can('warehouses.view'), 403);

        return Warehouse::orderBy('name')->get(['id', 'code', 'name', 'is_active']);
    }

    public function levels(Request $request)
    {
        abort_unless($request->user()->can('stock.view'), 403);

        return StockLevel::with(['product:id,sku,name', 'warehouse:id,code', 'batch:id,batch_number,expires_at'])
            ->where('quantity', '<>', 0)
            ->when($request->query('warehouse_id'), fn ($q, $w) => $q->where('warehouse_id', $w))
            ->when($request->query('product_id'), fn ($q, $p) => $q->where('product_id', $p))
            ->paginate(50);
    }

    public function movements(Request $request)
    {
        abort_unless($request->user()->can('stock.view'), 403);

        return StockMovement::with(['product:id,sku,name', 'warehouse:id,code'])
            ->when($request->query('product_id'), fn ($q, $p) => $q->where('product_id', $p))
            ->latest('id')->paginate(50);
    }

    public function move(Request $request, StockService $stock)
    {
        abort_unless($request->user()->can('stock.move'), 403);

        $d = $request->validate([
            'product_id' => 'required_without:code|exists:products,id', 'code' => 'required_without:product_id|string',
            'type' => 'required|in:in,out', 'quantity' => 'required|integer|min:1', 'warehouse_id' => 'nullable|exists:warehouses,id',
            'batch_number' => 'nullable|string|max:50', 'expires_at' => 'nullable|date', 'reference' => 'nullable|string|max:100', 'notes' => 'nullable|string|max:255',
        ]);

        $product = isset($d['product_id']) ? Product::find($d['product_id']) : Product::findByCode($d['code']);
        abort_unless($product, 404, 'No product matches this code.');

        $options = ['warehouse' => $d['warehouse_id'] ?? Warehouse::default()->id, 'reason' => 'manual'];
        if ($d['type'] === 'in') {
            $options['batch_id'] = $stock->batch($product, $d['batch_number'] ?? null, $d['expires_at'] ?? null)?->id;
        }

        $m = $stock->move($product, $request->user(), $d['type'], $d['quantity'], $d['reference'] ?? null, $d['notes'] ?? null, $options);

        return response()->json($m->load('product:id,sku,name'), 201);
    }

    public function transfer(Request $request, TransferService $service)
    {
        abort_unless($request->user()->can('stock.transfer'), 403);

        $d = $request->validate([
            'from_warehouse_id' => 'required|exists:warehouses,id', 'to_warehouse_id' => 'required|exists:warehouses,id',
            'items' => 'required|array|min:1', 'items.*.product_id' => 'required|exists:products,id', 'items.*.quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:255',
        ]);

        return response()->json($service->transfer($d['from_warehouse_id'], $d['to_warehouse_id'], $request->user(), $d['items'], $d['notes'] ?? null)->load('items'), 201);
    }
}
