<?php

use App\Models\Client;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Clients')] class extends Component {
    use WithPagination;

    public string $search = '';

    public ?int $editingId = null;

    public string $name = '';
    public string $email = '';
    public string $company = '';
    public string $phone = '';
    public string $address = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function clients()
    {
        return Auth::user()->clients()
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', "%{$this->search}%")
                        ->orWhere('email', 'like', "%{$this->search}%")
                        ->orWhere('company', 'like', "%{$this->search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15);
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->editingId = null;
        Flux::modal('client-form')->show();
    }

    public function openEdit(int $id): void
    {
        $client = $this->findOwnedClient($id);

        $this->editingId = $id;
        $this->name = $client->name;
        $this->email = $client->email ?? '';
        $this->company = $client->company ?? '';
        $this->phone = $client->phone ?? '';
        $this->address = $client->address ?? '';

        Flux::modal('client-form')->show();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($this->editingId) {
            $this->findOwnedClient($this->editingId)->update($validated);
            Flux::toast(variant: 'success', text: 'Client updated.');
        } else {
            Auth::user()->clients()->create($validated);
            Flux::toast(variant: 'success', text: 'Client created.');
        }

        Flux::modal('client-form')->close();
        $this->resetForm();
        unset($this->clients);
    }

    public function delete(int $id): void
    {
        $this->findOwnedClient($id)->delete();
        Flux::toast(variant: 'success', text: 'Client deleted.');
        unset($this->clients);
    }

    private function resetForm(): void
    {
        $this->name = '';
        $this->email = '';
        $this->company = '';
        $this->phone = '';
        $this->address = '';
        $this->editingId = null;
        $this->resetValidation();
    }

    private function findOwnedClient(int $id): Client
    {
        return Auth::user()->clients()->findOrFail($id);
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="xl">{{ __('Clients') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Manage your clients.') }}</flux:text>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="openCreate">
            {{ __('New Client') }}
        </flux:button>
    </div>

    <flux:input wire:model.live.debounce.300ms="search" placeholder="Search by name, email or company…" icon="magnifying-glass" class="max-w-sm" />

    @if ($this->clients->isEmpty())
        <div class="flex flex-1 flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-zinc-300 py-16 dark:border-zinc-600">
            <flux:icon.users class="size-10 text-zinc-400" />
            <flux:heading>{{ $search ? __('No clients found') : __('No clients yet') }}</flux:heading>
            <flux:text>{{ $search ? __('Try a different search term.') : __('Add your first client to get started.') }}</flux:text>
            @unless($search)
                <flux:button variant="primary" icon="plus" wire:click="openCreate">{{ __('New Client') }}</flux:button>
            @endunless
        </div>
    @else
        <flux:table :paginate="$this->clients">
            <flux:table.columns>
                <flux:table.column>{{ __('Name') }}</flux:table.column>
                <flux:table.column>{{ __('Company') }}</flux:table.column>
                <flux:table.column>{{ __('Email') }}</flux:table.column>
                <flux:table.column>{{ __('Phone') }}</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($this->clients as $client)
                    <flux:table.row :key="$client->id">
                        <flux:table.cell variant="strong">{{ $client->name }}</flux:table.cell>
                        <flux:table.cell>{{ $client->company ?? '—' }}</flux:table.cell>
                        <flux:table.cell>{{ $client->email ?? '—' }}</flux:table.cell>
                        <flux:table.cell>{{ $client->phone ?? '—' }}</flux:table.cell>
                        <flux:table.cell>
                            <div class="flex items-center gap-2">
                                <flux:button size="sm" variant="ghost" icon="pencil" wire:click="openEdit({{ $client->id }})" />
                                <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $client->id }})" wire:confirm="Delete this client? Their invoices will also be deleted." />
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif

    <flux:modal name="client-form" class="md:w-96">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editingId ? __('Edit Client') : __('New Client') }}</flux:heading>
                <flux:text class="mt-1">{{ $editingId ? __('Update client details.') : __('Add a new client to your account.') }}</flux:text>
            </div>

            <form wire:submit="save" class="space-y-4">
                <flux:input wire:model="name" :label="__('Name')" required autofocus />
                <flux:input wire:model="email" :label="__('Email')" type="email" />
                <flux:input wire:model="company" :label="__('Company')" />
                <flux:input wire:model="phone" :label="__('Phone')" />
                <flux:textarea wire:model="address" :label="__('Address')" rows="3" />

                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
                    </flux:modal.close>
                    <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
