<?php

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard')] class extends Component {
    #[Computed]
    public function stats(): array
    {
        $user = Auth::user();
        $invoices = $user->invoices()->with('client')->latest('issue_date');

        $all = $invoices->get();

        return [
            'total_paid' => $all->where('status', InvoiceStatus::Paid)->sum('total'),
            'total_outstanding' => $all->whereIn('status', [InvoiceStatus::Sent, InvoiceStatus::Overdue])->sum('total'),
            'count_draft' => $all->where('status', InvoiceStatus::Draft)->count(),
            'count_sent' => $all->where('status', InvoiceStatus::Sent)->count(),
            'count_paid' => $all->where('status', InvoiceStatus::Paid)->count(),
            'count_overdue' => $all->where('status', InvoiceStatus::Overdue)->count(),
            'recent' => $all->take(5),
            'total_invoices' => $all->count(),
        ];
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
    <div class="flex items-center justify-between">
        <flux:heading size="xl">{{ __('Dashboard') }}</flux:heading>
        <flux:button variant="primary" icon="plus" :href="route('invoices.create')" wire:navigate>
            {{ __('New Invoice') }}
        </flux:button>
    </div>

    {{-- Stats cards --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text class="text-sm text-zinc-500">{{ __('Total Paid') }}</flux:text>
            <div class="mt-2 text-2xl font-bold text-green-600">
                ${{ number_format($this->stats['total_paid'], 2) }}
            </div>
            <flux:text class="mt-1 text-xs">{{ $this->stats['count_paid'] }} {{ __('invoice(s)') }}</flux:text>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text class="text-sm text-zinc-500">{{ __('Outstanding') }}</flux:text>
            <div class="mt-2 text-2xl font-bold text-blue-600">
                ${{ number_format($this->stats['total_outstanding'], 2) }}
            </div>
            <flux:text class="mt-1 text-xs">{{ $this->stats['count_sent'] }} {{ __('sent') }}</flux:text>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text class="text-sm text-zinc-500">{{ __('Overdue') }}</flux:text>
            <div class="mt-2 text-2xl font-bold {{ $this->stats['count_overdue'] > 0 ? 'text-red-600' : 'text-zinc-400' }}">
                {{ $this->stats['count_overdue'] }}
            </div>
            <flux:text class="mt-1 text-xs">{{ __('invoice(s)') }}</flux:text>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text class="text-sm text-zinc-500">{{ __('Draft') }}</flux:text>
            <div class="mt-2 text-2xl font-bold text-zinc-500">{{ $this->stats['count_draft'] }}</div>
            <flux:text class="mt-1 text-xs">{{ __('awaiting send') }}</flux:text>
        </div>
    </div>

    {{-- Recent invoices --}}
    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700">
        <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
            <flux:heading>{{ __('Recent Invoices') }}</flux:heading>
            <flux:link :href="route('invoices')" wire:navigate class="text-sm">{{ __('View all') }}</flux:link>
        </div>

        @if ($this->stats['recent']->isEmpty())
            <div class="flex flex-col items-center gap-3 py-12">
                <flux:icon.document-text class="size-8 text-zinc-300" />
                <flux:text>{{ __('No invoices yet.') }}</flux:text>
                <flux:button size="sm" variant="primary" :href="route('invoices.create')" wire:navigate>{{ __('Create your first invoice') }}</flux:button>
            </div>
        @else
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Number') }}</flux:table.column>
                    <flux:table.column>{{ __('Client') }}</flux:table.column>
                    <flux:table.column>{{ __('Due') }}</flux:table.column>
                    <flux:table.column>{{ __('Status') }}</flux:table.column>
                    <flux:table.column>{{ __('Total') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($this->stats['recent'] as $invoice)
                        <flux:table.row :key="$invoice->id">
                            <flux:table.cell variant="strong">
                                <flux:link :href="route('invoices.show', $invoice)" wire:navigate>
                                    {{ $invoice->invoice_number }}
                                </flux:link>
                            </flux:table.cell>
                            <flux:table.cell>{{ $invoice->client->name }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $invoice->due_date->format('M j, Y') }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" :color="$invoice->status->color()" inset="top bottom">
                                    {{ $invoice->status->label() }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell variant="strong">
                                {{ $invoice->currency }} {{ number_format($invoice->total, 2) }}
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </div>
</div>
