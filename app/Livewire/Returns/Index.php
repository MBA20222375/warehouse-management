<?php

namespace App\Livewire\Returns;

use App\Models\ReturnOrder;
use App\Services\ReturnService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $tab = 'all'; // all, sales, purchase

    public string $search = '';

    public string $status = '';

    public string $from = '';

    public string $to = '';

    public int $perPage = 10;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('returns.view'), 403);
    }

    public function updated($name): void
    {
        if (in_array($name, ['tab', 'search', 'status', 'from', 'to', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'from', 'to']);
        $this->resetPage();
    }

    public function process(int $id, ReturnService $service): void
    {
        abort_unless(auth()->user()->can('returns.manage'), 403);
        $service->process(ReturnOrder::findOrFail($id), auth()->user());
        session()->flash('status', __('Return processed.'));
    }

    public function cancel(int $id, ReturnService $service): void
    {
        abort_unless(auth()->user()->can('returns.manage'), 403);
        $service->cancel(ReturnOrder::findOrFail($id));
        session()->flash('status', __('Return cancelled.'));
    }

    private function query()
    {
        return ReturnOrder::with(['customer', 'supplier', 'salesOrder', 'purchaseOrder'])
            ->when($this->tab !== 'all', fn ($q) => $q->where('type', $this->tab))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->from !== '', fn ($q) => $q->whereDate('returned_at', '>=', $this->from))
            ->when($this->to !== '', fn ($q) => $q->whereDate('returned_at', '<=', $this->to))
            ->when($this->search !== '', fn ($q) => $q->where(function ($q) {
                $s = '%'.$this->search.'%';
                $q->where('number', 'like', $s)
                    ->orWhereHas('customer', fn ($q) => $q->where('name', 'like', $s))
                    ->orWhereHas('supplier', fn ($q) => $q->where('name', 'like', $s));
            }))
            ->latest('returned_at')->latest('id');
    }

    public function export()
    {
        abort_unless(auth()->user()->can('returns.view'), 403);
        $rows = $this->query()->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Number', 'Type', 'Party', 'Original', 'Date', 'Total', 'Settlement', 'Status']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->number, $r->type, $r->partyName(), $r->originalNumber(), $r->returned_at->format('Y-m-d'), $r->total, $r->settlement, $r->status]);
            }
            fclose($out);
        }, 'returns-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function render()
    {
        $month = [today()->startOfMonth(), today()->endOfMonth()];
        $done = fn () => ReturnOrder::where('status', 'completed')->whereBetween('returned_at', $month);

        return view('livewire.returns.index', [
            'returns' => $this->query()->paginate($this->perPage),
            'pending' => ReturnOrder::where('status', 'pending')->count(),
            'salesTotal' => (float) $done()->where('type', 'sales')->sum('total'),
            'purchaseTotal' => (float) $done()->where('type', 'purchase')->sum('total'),
            'count' => ReturnOrder::whereBetween('returned_at', $month)->count(),
            'monthTotal' => (float) $done()->sum('total'),
        ]);
    }
}
