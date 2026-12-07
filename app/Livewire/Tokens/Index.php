<?php

namespace App\Livewire\Tokens;

use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public string $name = '';

    public ?string $plainToken = null;

    /**
     * Livewire calls booted() on every request, including a component
     * update, so a permission taken away stops working straight away
     * instead of when the page is reloaded.
     */
    public function booted(): void
    {
        abort_unless(auth()->user()->can('api.use'), 403);
    }

    public function mount(): void
    {
        abort_unless(auth()->user()->can('api.use'), 403);
    }

    public function create(): void
    {
        $this->validate(['name' => 'required|string|max:60']);

        $this->plainToken = auth()->user()->createToken($this->name)->plainTextToken;
        $this->name = '';
    }

    public function revoke(int $id): void
    {
        auth()->user()->tokens()->whereKey($id)->delete();
    }

    public function render()
    {
        return view('livewire.tokens.index', ['tokens' => auth()->user()->tokens()->latest()->get()]);
    }
}
