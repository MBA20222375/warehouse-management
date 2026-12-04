<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Services\PurchaseService;
use App\Services\SalesService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function purchaseOrders(Request $request)
    {
        abort_unless($request->user()->can('purchases.view'), 403);

        return PurchaseOrder::with(['items', 'supplier:id,name'])->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))->latest('id')->paginate(25);
    }

    public function receive(Request $request, PurchaseOrder $order, PurchaseService $service)
    {
        abort_unless($request->user()->can('purchases.receive'), 403);

        $d = $request->validate([
            'lines' => 'required|array|min:1', 'lines.*.item_id' => 'required|integer', 'lines.*.quantity' => 'required|integer|min:0',
            'lines.*.batch_number' => 'nullable|string', 'lines.*.expires_at' => 'nullable|date', 'lines.*.location_id' => 'nullable|exists:locations,id',
        ]);

        return $service->receive($order, $request->user(), $d['lines'])->load('items');
    }

    public function salesOrders(Request $request)
    {
        abort_unless($request->user()->can('sales.view'), 403);

        return SalesOrder::with(['items', 'customer:id,name'])->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))->latest('id')->paginate(25);
    }

    public function dispatch(Request $request, SalesOrder $order, SalesService $service)
    {
        abort_unless($request->user()->can('sales.dispatch'), 403);

        $d = $request->validate(['lines' => 'required|array|min:1', 'lines.*.item_id' => 'required|integer', 'lines.*.quantity' => 'required|integer|min:0']);

        return $service->dispatch($order, $request->user(), $d['lines'])->load('items');
    }
}
