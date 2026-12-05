<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<button wire:click="logout" class="side-link w-full">
    <x-icon name="arrow-right-on-rectangle" class="h-5 w-5 shrink-0 {{ app()->getLocale() === 'ar' ? '' : 'rotate-180' }}" />
    <span>{{ __('Log Out') }}</span>
</button>
