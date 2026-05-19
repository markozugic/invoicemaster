<?php

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Invoices')] class extends Component {
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'status')]
    public string $statusFilter = '';

    #[Url(as: 'client')]
    public string $clientFilter = '';

    public string $sortBy = 'issue_date';
    public string $sortDir = 'desc';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatusFilter(): void { $this->resetPage(); }
    public function updatedClientFilter(): void { $this->resetPage(); }

    public function sort(string $column): void
    {
        if ($this->sortBy === $column) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDir = 'asc';
        }
        $this->resetPage();
    }

    #[Computed]
    public function invoices()
    {
        return Auth::user()->invoices()
            ->with('client')
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('invoice_number', 'like', "%{$this->search}%")
                        ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$this->search}%"));
                });
            })
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->clientFilter, fn ($q) => $q->where('client_id', $this->clientFilter))
            ->orderBy($this->sortBy, $this->sortDir)
            ->paginate(15);
    }

    #[Computed]
    public function clients()
    {
        return Auth::user()->clients()->orderBy('name')->get(['id', 'name', 'company']);
    }

    public function statuses(): array
    {
        return InvoiceStatus::cases();
    }

    public function deleteInvoice(int $id): void
    {
        Auth::user()->invoices()->findOrFail($id)->delete();
        Flux::toast(variant: 'success', text: 'Invoice deleted.');
        unset($this->invoices);
    }

    public function markPaid(int $id): void
    {
        $invoice = Auth::user()->invoices()->findOrFail($id);
        $invoice->update(['status' => InvoiceStatus::Paid]);
        Flux::toast(variant: 'success', text: 'Invoice marked as paid.');
        unset($this->invoices);
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="xl">{{ __('Invoices') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Manage and track your invoices.') }}</flux:text>
        </div>
        <flux:button variant="primary" icon="plus" :href="route('invoices.create')" wire:navigate>
            {{ __('New Invoice') }}
        </flux:button>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <flux:input wire:model.live.debounce.300ms="search" placeholder="Search invoices…" icon="magnifying-glass" class="w-56" />

        <flux:select wire:model.live="statusFilter" class="w-40">
            <flux:select.option value="">{{ __('All statuses') }}</flux:select.option>
            @foreach ($this->statuses() as $status)
                <flux:select.option value="{{ $status->value }}">{{ $status->label() }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="clientFilter" class="w-48">
            <flux:select.option value="">{{ __('All clients') }}</flux:select.option>
            @foreach ($this->clients as $client)
                <flux:select.option value="{{ $client->id }}">{{ $client->displayName() }}</flux:select.option>
            @endforeach
        </flux:select>

        @if ($search || $statusFilter || $clientFilter)
            <flux:button size="sm" variant="ghost" wire:click="$set('search', ''); $set('statusFilter', ''); $set('clientFilter', '')">
                {{ __('Clear filters') }}
            </flux:button>
        @endif
    </div>

    @if ($this->invoices->isEmpty())
        <div class="flex flex-1 flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-zinc-300 py-16 dark:border-zinc-600">
            <flux:icon.document-text class="size-10 text-zinc-400" />
            <flux:heading>{{ ($search || $statusFilter || $clientFilter) ? __('No invoices found') : __('No invoices yet') }}</flux:heading>
            <flux:text>{{ ($search || $statusFilter || $clientFilter) ? __('Try adjusting your filters.') : __('Create your first invoice to get started.') }}</flux:text>
            @if (!$search && !$statusFilter && !$clientFilter)
                <flux:button variant="primary" icon="plus" :href="route('invoices.create')" wire:navigate>{{ __('New Invoice') }}</flux:button>
            @endif
        </div>
    @else
        <flux:table :paginate="$this->invoices">
            <flux:table.columns>
                <flux:table.column sortable :sorted="$sortBy === 'invoice_number'" :direction="$sortDir" wire:click="sort('invoice_number')">
                    {{ __('Number') }}
                </flux:table.column>
                <flux:table.column>{{ __('Client') }}</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'issue_date'" :direction="$sortDir" wire:click="sort('issue_date')">
                    {{ __('Issue Date') }}
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'due_date'" :direction="$sortDir" wire:click="sort('due_date')">
                    {{ __('Due Date') }}
                </flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'total'" :direction="$sortDir" wire:click="sort('total')">
                    {{ __('Total') }}
                </flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($this->invoices as $invoice)
                    <flux:table.row :key="$invoice->id">
                        <flux:table.cell variant="strong">
                            <flux:link :href="route('invoices.show', $invoice)" wire:navigate>
                                {{ $invoice->invoice_number }}
                            </flux:link>
                        </flux:table.cell>
                        <flux:table.cell>{{ $invoice->client->name }}</flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">{{ $invoice->issue_date->format('M j, Y') }}</flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">{{ $invoice->due_date->format('M j, Y') }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$invoice->status->color()" inset="top bottom">
                                {{ $invoice->status->label() }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell variant="strong">
                            {{ $invoice->currency }} {{ number_format($invoice->total, 2) }}
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:dropdown>
                                <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" inset="top bottom" />
                                <flux:menu>
                                    <flux:menu.item icon="eye" :href="route('invoices.show', $invoice)" wire:navigate>
                                        {{ __('View') }}
                                    </flux:menu.item>
                                    <flux:menu.item icon="pencil" :href="route('invoices.edit', $invoice)" wire:navigate>
                                        {{ __('Edit') }}
                                    </flux:menu.item>
                                    @if ($invoice->status !== \App\Enums\InvoiceStatus::Paid)
                                        <flux:menu.item icon="check-circle" wire:click="markPaid({{ $invoice->id }})">
                                            {{ __('Mark as Paid') }}
                                        </flux:menu.item>
                                    @endif
                                    <flux:menu.separator />
                                    <flux:menu.item icon="trash" variant="danger" wire:click="deleteInvoice({{ $invoice->id }})" wire:confirm="Delete invoice {{ $invoice->invoice_number }}?">
                                        {{ __('Delete') }}
                                    </flux:menu.item>
                                </flux:menu>
                            </flux:dropdown>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif
</div>
