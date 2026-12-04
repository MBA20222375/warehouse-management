<?php

namespace App\Livewire\Movements;

use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public ?int $product_id = null;

    public string $type = 'in';

    public string $quantity = '1';

    public string $reference = '';

    public string $notes = '';

    protected function rules(): array
    {
        return [
            'product_id' => 'required|exists:products,id',
            'type' => 'required|in:in,out',
            'quantity' => 'required|integer|min:1',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:255',
        ];
    }

    public function save(StockService $stock): void
    {
        $data = $this->validate();

        try {
            $stock->move(
                Product::findOrFail($data['product_id']),
                auth()->user(),
                $data['type'],
                (int) $data['quantity'],
                $data['reference'] ?: null,
                $data['notes'] ?: null,
            );
        } catch (ValidationException $e) {
            throw $e;
        }

        $this->reset(['product_id', 'type', 'quantity', 'reference', 'notes']);
        $this->quantity = '1';
        session()->flash('status', 'Stock movement recorded.');
    }

    public function render()
    {
        return view('livewire.movements.index', [
            'movements' => StockMovement::with(['product', 'user'])->latest()->paginate(15),
            'products' => Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'stock', 'unit']),
        ]);
    }
}
