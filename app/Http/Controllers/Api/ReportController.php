<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReorderService;
use App\Support\Reports;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function show(Request $request, string $type)
    {
        abort_unless($request->user()->can('reports.view'), 403);

        return Reports::build($type, $request->only(['warehouse_id', 'from', 'to', 'type', 'days']));
    }

    public function reorder(Request $request, ReorderService $service)
    {
        abort_unless($request->user()->can('purchases.view'), 403);

        return $service->suggestions()->map(fn ($r) => [
            'product_id' => $r['product']->id, 'sku' => $r['product']->sku, 'name' => $r['product']->name,
            'on_hand' => $r['on_hand'], 'incoming' => $r['incoming'], 'suggested' => $r['suggested'],
        ])->values();
    }
}
