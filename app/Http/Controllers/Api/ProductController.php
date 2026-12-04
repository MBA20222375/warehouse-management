<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    private function fmt(Product $p): array
    {
        return $p->only(['id', 'sku', 'barcode', 'name', 'description', 'category_id', 'supplier_id', 'unit', 'cost', 'price', 'stock', 'reorder_level', 'reorder_quantity', 'track_batches', 'has_expiry', 'is_active']);
    }

    public function index(Request $request)
    {
        abort_unless($request->user()->can('catalog.view'), 403);

        return Product::search($request->query('q'))
            ->when($request->boolean('low_stock'), fn ($q) => $q->lowStock())
            ->orderBy('name')->paginate(min((int) $request->query('per_page', 25), 100))
            ->through(fn ($p) => $this->fmt($p));
    }

    public function show(Request $request, Product $product)
    {
        abort_unless($request->user()->can('catalog.view'), 403);

        return $this->fmt($product) + ['levels' => $product->stockLevels()->where('quantity', '<>', 0)->get(['warehouse_id', 'location_id', 'batch_id', 'quantity'])];
    }

    /** Barcode scanner lookup: exact barcode or SKU. */
    public function lookup(Request $request, string $code)
    {
        abort_unless($request->user()->can('catalog.view'), 403);
        $product = Product::findByCode($code);
        abort_unless($product, 404, 'No product matches this code.');

        return $this->show($request, $product);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->can('catalog.manage'), 403);

        $data = $request->validate([
            'sku' => 'required|string|max:50|unique:products,sku', 'barcode' => 'nullable|string|max:64|unique:products,barcode',
            'name' => 'required|string|max:255', 'description' => 'nullable|string', 'category_id' => 'required|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id', 'unit' => 'nullable|string|max:20', 'cost' => 'required|numeric|min:0',
            'price' => 'required|numeric|min:0', 'reorder_level' => 'nullable|integer|min:0', 'reorder_quantity' => 'nullable|integer|min:0',
            'track_batches' => 'boolean', 'has_expiry' => 'boolean',
        ]);

        return response()->json($this->fmt(Product::create($data + ['stock' => 0, 'unit' => $data['unit'] ?? 'piece'])->refresh()), 201);
    }

    public function update(Request $request, Product $product)
    {
        abort_unless($request->user()->can('catalog.manage'), 403);

        $data = $request->validate([
            'sku' => 'sometimes|string|max:50|unique:products,sku,'.$product->id, 'barcode' => 'nullable|string|max:64|unique:products,barcode,'.$product->id,
            'name' => 'sometimes|string|max:255', 'description' => 'nullable|string', 'category_id' => 'sometimes|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id', 'unit' => 'sometimes|string|max:20', 'cost' => 'sometimes|numeric|min:0',
            'price' => 'sometimes|numeric|min:0', 'reorder_level' => 'sometimes|integer|min:0', 'reorder_quantity' => 'sometimes|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);
        $product->update($data);

        return $this->fmt($product->refresh());
    }

    public function destroy(Request $request, Product $product)
    {
        abort_unless($request->user()->can('catalog.manage'), 403);
        abort_if($product->movements()->exists(), 422, 'Product has stock history; deactivate it instead.');
        $product->delete();

        return response()->noContent();
    }
}
