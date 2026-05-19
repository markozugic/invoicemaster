<?php

use App\Enums\InvoiceStatus;
use App\Mail\InvoiceMail;
use App\Models\Invoice;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Invoice')] class extends Component {
    public Invoice $invoice;

    public string $recipientEmail = '';

    public function mount(Invoice $invoice): void
    {
        abort_unless($invoice->user_id === Auth::id(), 403);
        $invoice->loadMissing(['client', 'items']);
        $this->invoice = $invoice;
        $this->recipientEmail = $invoice->client->email ?? '';
    }

    public function markPaid(): void
    {
        $this->invoice->update(['status' => InvoiceStatus::Paid]);
        $this->invoice->refresh();
        Flux::toast(variant: 'success', text: 'Invoice marked as paid.');
    }

    public function openSend(): void
    {
        $this->recipientEmail = $this->invoice->client->email ?? '';
        Flux::modal('send-invoice')->show();
    }

    public function send(): void
    {
        $this->validate(['recipientEmail' => ['required', 'email']]);

        Mail::to($this->recipientEmail)->queue(new InvoiceMail($this->invoice));

        $this->invoice->update(['status' => InvoiceStatus::Sent, 'sent_at' => now()]);
        $this->invoice->refresh();

        Flux::modal('send-invoice')->close();
        Flux::toast(variant: 'success', text: "Invoice sent to {$this->recipientEmail}.");
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col">

    {{-- Top bar --}}
    <div class="flex items-center justify-between gap-4 border-b border-zinc-200 px-6 py-4 dark:border-zinc-700">
        <div class="flex min-w-0 items-center gap-3">
            <flux:button variant="ghost" icon="arrow-left" size="sm" :href="route('invoices')" wire:navigate />
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <flux:heading size="lg" class="truncate">{{ $invoice->invoice_number }}</flux:heading>
                    <flux:badge :color="$invoice->status->color()" size="sm">{{ $invoice->status->label() }}</flux:badge>
                </div>
                <flux:text class="truncate text-sm">{{ $invoice->client->name }}@if($invoice->client->company) &mdash; {{ $invoice->client->company }}@endif</flux:text>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            <flux:button variant="ghost" icon="pencil" size="sm" :href="route('invoices.edit', $invoice)" wire:navigate>
                {{ __('Edit') }}
            </flux:button>
            <flux:button variant="ghost" icon="arrow-down-tray" size="sm" :href="route('invoices.pdf', $invoice)" target="_blank">
                {{ __('PDF') }}
            </flux:button>
            <flux:button variant="ghost" icon="envelope" size="sm" wire:click="openSend">
                {{ __('Send') }}
            </flux:button>
            @if ($invoice->status !== \App\Enums\InvoiceStatus::Paid)
                <flux:button variant="primary" icon="check-circle" size="sm" wire:click="markPaid">
                    {{ __('Mark Paid') }}
                </flux:button>
            @endif
        </div>
    </div>

    {{-- Invoice preview (iframe isolates template CSS/JS from the app) --}}
    <div class="flex-1 overflow-auto bg-zinc-100 p-6 dark:bg-zinc-900">
        <div class="mx-auto max-w-3xl overflow-hidden rounded-xl shadow-lg">
            <iframe
                src="{{ route('invoices.preview', $invoice) }}"
                class="w-full"
                style="min-height: 900px; border: none; display: block;"
                onload="this.style.height = this.contentDocument.documentElement.scrollHeight + 'px'"
            ></iframe>
        </div>
    </div>

    {{-- Send flyout --}}
    <flux:modal name="send-invoice" flyout>
        <div class="flex h-full flex-col gap-6">
            <div>
                <flux:heading size="lg">{{ __('Send Invoice') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Email this invoice as a PDF to your client.') }}</flux:text>
            </div>

            {{-- Invoice summary --}}
            <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <flux:text class="font-semibold text-zinc-800 dark:text-zinc-100">{{ $invoice->invoice_number }}</flux:text>
                        <flux:text class="mt-0.5 text-sm">{{ $invoice->client->name }}</flux:text>
                        <flux:text class="mt-1 text-sm text-zinc-400">Due {{ $invoice->due_date->format('M j, Y') }}</flux:text>
                    </div>
                    <div class="text-right">
                        <div class="text-xl font-bold text-zinc-900 dark:text-white">
                            {{ $invoice->currency }} {{ number_format($invoice->total, 2) }}
                        </div>
                        <flux:badge :color="$invoice->status->color()" size="sm" class="mt-1">{{ $invoice->status->label() }}</flux:badge>
                    </div>
                </div>
            </div>

            <flux:separator />

            <form wire:submit="send" class="flex flex-1 flex-col gap-4">
                <flux:input
                    wire:model="recipientEmail"
                    :label="__('Recipient email')"
                    type="email"
                    placeholder="client@example.com"
                    required
                    autofocus
                />
                <flux:text class="text-sm text-zinc-500">
                    {{ __('A PDF copy of the invoice will be attached. The invoice status will be set to Sent.') }}
                </flux:text>

                <flux:spacer />

                <div class="flex gap-2">
                    <flux:modal.close class="flex-1">
                        <flux:button variant="ghost" class="w-full">{{ __('Cancel') }}</flux:button>
                    </flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="envelope" class="flex-1">
                        {{ __('Send Invoice') }}
                    </flux:button>
                </div>
            </form>
        </div>
    </flux:modal>

</div>
