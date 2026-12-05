<?php

namespace App\Livewire\Reports;

use App\Models\Warehouse;
use App\Support\Reports;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public string $type;

    public string $warehouse_id = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public string $movementType = '';

    public int $days = 30;

    public function mount(string $type): void
    {
        abort_unless(auth()->user()->can('reports.view'), 403);
        abort_unless(array_key_exists($type, Reports::types()), 404);
        $this->type = $type;
    }

    public function filters(): array
    {
        return array_filter([
            'warehouse_id' => $this->warehouse_id, 'from' => $this->from, 'to' => $this->to,
            'type' => $this->movementType, 'days' => $this->days,
        ], fn ($v) => $v !== '' && $v !== null);
    }

    public function render()
    {
        $report = Reports::build($this->type, $this->filters());

        return view('livewire.reports.show', [
            'report' => $report,
            'shown' => array_slice($report['rows'], 0, 200),
            'warehouses' => Warehouse::orderBy('name')->get(['id', 'name']),
            'query' => http_build_query($this->filters()),
            'canExport' => auth()->user()->can('reports.export'),
        ]);
    }
}
