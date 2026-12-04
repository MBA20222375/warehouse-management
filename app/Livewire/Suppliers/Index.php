<?php

namespace App\Livewire\Suppliers;

use App\Models\Supplier;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public ?int $editingId = null;

    public string $name = '';

    public string $contact_name = '';

    public string $phone = '';

    public string $email = '';

    public string $address = '';

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'contact_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:255',
        ];
    }

    public function save(): void
    {
        $data = $this->validate();

        Supplier::updateOrCreate(['id' => $this->editingId], $data);

        $this->reset(['editingId', 'name', 'contact_name', 'phone', 'email', 'address']);
        session()->flash('status', 'Supplier saved.');
    }

    public function edit(Supplier $supplier): void
    {
        $this->editingId = $supplier->id;
        $this->name = $supplier->name;
        $this->contact_name = $supplier->contact_name ?? '';
        $this->phone = $supplier->phone ?? '';
        $this->email = $supplier->email ?? '';
        $this->address = $supplier->address ?? '';
    }

    public function delete(Supplier $supplier): void
    {
        $supplier->delete();
        session()->flash('status', 'Supplier deleted.');
    }

    public function render()
    {
        return view('livewire.suppliers.index', [
            'suppliers' => Supplier::withCount('products')->orderBy('name')->paginate(10),
        ]);
    }
}
