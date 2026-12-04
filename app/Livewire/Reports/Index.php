<?php

namespace App\Livewire\Reports;

use App\Support\Reports;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()->can('reports.view'), 403);
    }

    public function render()
    {
        return view('livewire.reports.index', ['types' => Reports::types(), 'descriptions' => Reports::descriptions()]);
    }
}
