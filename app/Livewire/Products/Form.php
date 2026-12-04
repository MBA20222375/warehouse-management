<?php

namespace App\Livewire\Products;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public ?Product $product = null;

    public string $sku = '';

    public string $name = '';

    public string $description = '';

    public ?int $category_id = null;

    public ?int $supplier_id = null;

    public string $unit = 'piece';

    public string $cost = '0';

    public string $price = '0';

    public string $reorder_level = '0';

    public bool $is_active = true;

    public function mount(?Product $product = null): void
    {
        if ($product?->exists) {
            $this->product = $product;
            $this->sku = $product->sku;
            $this->name = $product->name;
            $this->description = $product->description ?? '';
            $this->category_id = $product->category_id;
            $this->supplier_id = $product->supplier_id;
            $this->unit = $product->unit;
            $this->cost = (string) $product->cost;
            $this->price = (string) $product->price;
            $this->reorder_level = (string) $product->reorder_level;
            $this->is_active = $product->is_active;
        }
    }

    protected function rules(): array
    {
        return [
            'sku' => 'required|string|max:50|unique:products,sku,'.($this->product?->id ?? 'NULL'),
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'category_id' => 'required|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'unit' => 'required|string|max:20',
            'cost' => 'required|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'reorder_level' => 'required|integer|min:0',
            'is_active' => 'boolean',
        ];
    }

    public function save()
    {
        $data = $this->validate();

        if ($this->product) {
            $this->product->update($data);
            session()->flash('status', 'Product updated.');
        } else {
            Product::create($data + ['stock' => 0]);
            session()->flash('status', 'Product created.');
        }

        return $this->redirectRoute('products.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.products.form', [
            'categories' => Category::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }
}
