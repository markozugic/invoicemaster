<?php

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Invoice')] class extends Component {
    public ?int $invoiceId = null;

    public int $clientId = 0;
    public string $invoiceNumber = '';
    public string $status = 'draft';
    public string $issueDate = '';
    public string $dueDate = '';
    public string $currency = 'USD';
    public string $template = 'classic';
    public string $previewHtml = '';
    public float $taxRate = 0;
    public float $discount = 0;
    public string $notes = '';

    /** @var array<int, array{description: string, quantity: float|string, unit_price: float|string, amount: float}> */
    public array $items = [];

    public float $subtotal = 0;
    public float $taxAmount = 0;
    public float $total = 0;

    public function mount(?Invoice $invoice = null): void
    {
        if ($invoice && $invoice->exists) {
            $this->invoiceId = $invoice->id;
            abort_unless($invoice->user_id === Auth::id(), 403);

            $this->clientId = $invoice->client_id;
            $this->invoiceNumber = $invoice->invoice_number;
            $this->status = $invoice->status->value;
            $this->issueDate = $invoice->issue_date->format('Y-m-d');
            $this->dueDate = $invoice->due_date->format('Y-m-d');
            $this->currency = $invoice->currency;
            $this->template = $invoice->template;
            $this->taxRate = (float) $invoice->tax_rate;
            $this->discount = (float) $invoice->discount;
            $this->notes = $invoice->notes ?? '';
            $this->items = $invoice->items->map(fn ($item) => [
                'description' => $item->description,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'amount' => (float) $item->amount,
            ])->toArray();
        } else {
            $this->invoiceNumber = $this->generateInvoiceNumber();
            $this->issueDate = now()->format('Y-m-d');
            $this->dueDate = now()->addDays(30)->format('Y-m-d');
            $this->items = [
                ['description' => '', 'quantity' => 1, 'unit_price' => 0, 'amount' => 0],
            ];
        }

        $this->recalculate();
    }

    public function updatedItems(): void
    {
        $this->recalculate();
    }

    public function updatedTaxRate(): void
    {
        $this->recalculate();
    }

    public function updatedDiscount(): void
    {
        $this->recalculate();
    }

    public function addItem(): void
    {
        $this->items[] = ['description' => '', 'quantity' => 1, 'unit_price' => 0, 'amount' => 0];
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        $this->recalculate();
    }

    public function recalculate(): void
    {
        foreach ($this->items as $i => $item) {
            $qty = (float) ($item['quantity'] ?? 0);
            $price = (float) ($item['unit_price'] ?? 0);
            $this->items[$i]['amount'] = round($qty * $price, 2);
        }

        $this->subtotal = round(array_sum(array_column($this->items, 'amount')), 2);
        $this->taxAmount = round($this->subtotal * ($this->taxRate / 100), 2);
        $this->total = max(0, round($this->subtotal + $this->taxAmount - $this->discount, 2));
    }

    public function save(): void
    {
        $this->validate([
            'clientId' => ['required', 'integer', 'exists:clients,id'],
            'invoiceNumber' => ['required', 'string', 'max:50'],
            'issueDate' => ['required', 'date'],
            'dueDate' => ['required', 'date', 'after_or_equal:issueDate'],
            'currency' => ['required', 'string', 'size:3'],
            'template' => ['required', 'in:classic,modern,minimal'],
            'taxRate' => ['numeric', 'min:0', 'max:100'],
            'discount' => ['numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $this->recalculate();

        DB::transaction(function () {
            $data = [
                'client_id' => $this->clientId,
                'invoice_number' => $this->invoiceNumber,
                'status' => $this->status,
                'issue_date' => $this->issueDate,
                'due_date' => $this->dueDate,
                'currency' => $this->currency,
                'template' => $this->template,
                'tax_rate' => $this->taxRate,
                'discount' => $this->discount,
                'notes' => $this->notes,
                'subtotal' => $this->subtotal,
                'tax_amount' => $this->taxAmount,
                'total' => $this->total,
            ];

            if ($this->invoiceId) {
                $invoice = Auth::user()->invoices()->findOrFail($this->invoiceId);
                $invoice->update($data);
                $invoice->items()->delete();
            } else {
                $invoice = Auth::user()->invoices()->create($data);
            }

            foreach ($this->items as $i => $item) {
                $invoice->items()->create([
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'amount' => $item['amount'],
                    'sort_order' => $i,
                ]);
            }
        });

        Flux::toast(variant: 'success', text: $this->invoiceId ? 'Invoice updated.' : 'Invoice created.');
        $this->redirect(route('invoices'), navigate: true);
    }

    #[Computed]
    public function clients()
    {
        return Auth::user()->clients()->orderBy('name')->get(['id', 'name', 'company']);
    }

    public function templates(): array
    {
        return [
            'classic' => 'Classic',
            'modern' => 'Modern',
            'minimal' => 'Minimal',
        ];
    }

    public function currencies(): array
    {
        return ['USD', 'EUR', 'GBP', 'CAD', 'AUD'];
    }

    public function showPreview(string $template): void
    {
        abort_unless(in_array($template, ['classic', 'modern', 'minimal']), 422);

        $invoice = Invoice::make([
            'invoice_number' => 'INV-2026-0001',
            'status' => InvoiceStatus::Sent,
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
            'currency' => 'USD',
            'subtotal' => 1250.00,
            'tax_rate' => 10,
            'tax_amount' => 125.00,
            'discount' => 0,
            'total' => 1375.00,
            'notes' => 'Thank you for your business! Payment is due within 30 days.',
        ]);

        $invoice->setRelation('client', Client::make([
            'name' => 'Jane Smith',
            'company' => 'Acme Corp',
            'email' => 'jane@acme.com',
            'address' => "123 Main Street\nNew York, NY 10001",
        ]));

        $invoice->setRelation('items', collect([
            InvoiceItem::make(['description' => 'Web Design & Branding', 'quantity' => 8, 'unit_price' => 75, 'amount' => 600]),
            InvoiceItem::make(['description' => 'Frontend Development', 'quantity' => 5, 'unit_price' => 100, 'amount' => 500]),
            InvoiceItem::make(['description' => 'Project Management', 'quantity' => 3, 'unit_price' => 50, 'amount' => 150]),
        ]));

        $this->previewHtml = view("invoices.templates.{$template}", ['invoice' => $invoice])->render();

        Flux::modal('template-preview')->show();
    }

    private function generateInvoiceNumber(): string
    {
        $year = now()->year;
        $last = Auth::user()->invoices()
            ->where('invoice_number', 'like', "INV-{$year}-%")
            ->count();

        return sprintf('INV-%d-%04d', $year, $last + 1);
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
    <div class="flex items-center gap-4">
        <flux:button variant="ghost" icon="arrow-left" :href="route('invoices')" wire:navigate size="sm" />
        <flux:heading size="xl">{{ $invoiceId ? __('Edit Invoice') : __('New Invoice') }}</flux:heading>
    </div>

    <form wire:submit="save" class="flex flex-col gap-6">
        {{-- Header fields --}}
        <div class="grid gap-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700 md:grid-cols-2 lg:grid-cols-3">
            <flux:select wire:model="clientId" :label="__('Client')" required>
                <flux:select.option value="0" disabled>{{ __('Select a client…') }}</flux:select.option>
                @foreach ($this->clients as $client)
                    <flux:select.option value="{{ $client->id }}">{{ $client->displayName() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="invoiceNumber" :label="__('Invoice Number')" required />

            <flux:input wire:model="issueDate" :label="__('Issue Date')" type="date" required />
            <flux:input wire:model="dueDate" :label="__('Due Date')" type="date" required />

            <flux:select wire:model="currency" :label="__('Currency')">
                @foreach ($this->currencies() as $cur)
                    <flux:select.option value="{{ $cur }}">{{ $cur }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        {{-- Template picker --}}
        <div class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
            <flux:heading class="mb-4">{{ __('Template') }}</flux:heading>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                @foreach ($this->templates() as $key => $label)
                    <div
                        wire:key="tpl-{{ $key }}"
                        class="group relative cursor-pointer rounded-xl border-2 transition-all {{ $template === $key ? 'border-violet-500 bg-violet-50 dark:bg-violet-950/30' : 'border-zinc-200 hover:border-zinc-400 dark:border-zinc-700' }}"
                        wire:click="$set('template', '{{ $key }}')"
                    >
                        {{-- Thumbnail --}}
                        <div class="overflow-hidden rounded-t-xl">
                            @if ($key === 'classic')
                                <div class="bg-white p-3 text-[6px] leading-tight" style="font-family:Arial,sans-serif">
                                    <div class="mb-2 flex items-start justify-between bg-zinc-900 px-2 py-1.5 text-white">
                                        <span class="font-bold text-[7px]">From: You</span>
                                        <div class="text-right"><div class="font-bold tracking-widest text-[6px] uppercase">INVOICE</div><div class="opacity-70">#INV-001</div></div>
                                    </div>
                                    <div class="mb-2 flex justify-between px-1 text-zinc-600">
                                        <div><div class="text-[5px] uppercase tracking-wider text-zinc-400 mb-0.5">From</div><div>Your Name</div></div>
                                        <div class="text-right"><div class="text-[5px] uppercase tracking-wider text-zinc-400 mb-0.5">Bill To</div><div class="font-semibold">Acme Corp</div></div>
                                    </div>
                                    <div class="mt-1 border-t border-zinc-900 pt-1">
                                        <div class="flex text-[5px] font-semibold uppercase tracking-wide text-zinc-400 pb-0.5 border-b border-zinc-200">
                                            <span class="flex-1">Description</span><span class="w-8 text-right">Amt</span>
                                        </div>
                                        <div class="flex py-0.5 text-zinc-700"><span class="flex-1">Web Design</span><span class="w-8 text-right">600</span></div>
                                        <div class="flex py-0.5 text-zinc-700"><span class="flex-1">Development</span><span class="w-8 text-right">500</span></div>
                                    </div>
                                    <div class="mt-1.5 flex justify-end"><div class="bg-zinc-900 text-white px-2 py-0.5 text-[6px] font-bold">Total: $1,375</div></div>
                                </div>
                            @elseif ($key === 'modern')
                                <div class="bg-zinc-50 text-[6px] leading-tight" style="font-family:Arial,sans-serif">
                                    <div class="bg-violet-600 px-3 py-2 text-white">
                                        <div class="flex items-end justify-between">
                                            <span class="text-[10px] font-black tracking-tight">Invoice</span>
                                            <div class="text-right"><div class="opacity-80"># INV-001</div><div class="mt-0.5 inline-block rounded-full bg-white/20 px-1.5 py-px text-[5px] font-bold uppercase tracking-wide">Sent</div></div>
                                        </div>
                                    </div>
                                    <div class="bg-white p-3">
                                        <div class="mb-2 grid grid-cols-3 gap-1 border-b border-zinc-100 pb-2">
                                            <div><div class="text-[5px] uppercase tracking-wider text-zinc-400 mb-0.5">From</div><div class="font-semibold text-zinc-700">Your Name</div></div>
                                            <div><div class="text-[5px] uppercase tracking-wider text-zinc-400 mb-0.5">Bill To</div><div class="font-semibold text-zinc-700">Acme Corp</div></div>
                                            <div><div class="text-[5px] uppercase tracking-wider text-zinc-400 mb-0.5">Due</div><div class="font-semibold text-zinc-700">Jun 19</div></div>
                                        </div>
                                        <div class="mb-1.5 border-b border-zinc-100 pb-1">
                                            <div class="flex text-[5px] text-zinc-400 pb-0.5"><span class="flex-1">Description</span><span class="w-10 text-right">Amount</span></div>
                                            <div class="flex py-0.5 text-zinc-600"><span class="flex-1">Web Design</span><span class="w-10 text-right">$600</span></div>
                                            <div class="flex py-0.5 text-zinc-600"><span class="flex-1">Development</span><span class="w-10 text-right">$500</span></div>
                                        </div>
                                        <div class="rounded-lg bg-violet-50 p-1.5 text-right">
                                            <div class="text-[5px] text-violet-400 uppercase tracking-wider">Total Due</div>
                                            <div class="text-[8px] font-black text-violet-600">$1,375.00</div>
                                        </div>
                                    </div>
                                </div>
                            @elseif ($key === 'minimal')
                                <div class="bg-white px-3 py-3 text-[6px] leading-tight" style="font-family:Georgia,serif">
                                    <div class="mb-2 flex items-baseline justify-between border-b border-zinc-200 pb-1.5">
                                        <span class="text-[8px] font-bold text-zinc-800">Your Name</span>
                                        <div class="text-right"><span class="text-[5px] uppercase tracking-[3px] text-zinc-400">Invoice</span><span class="ml-1.5 border border-blue-400 px-1 py-px text-[5px] uppercase tracking-wider text-blue-400">Sent</span></div>
                                    </div>
                                    <div class="mb-2 flex justify-between text-zinc-600">
                                        <div><div class="text-[5px] uppercase tracking-wider text-zinc-300 mb-0.5">Number</div><div style="font-family:monospace" class="text-zinc-700">INV-001</div></div>
                                        <div class="text-right"><div class="text-[5px] uppercase tracking-wider text-zinc-300 mb-0.5">Billed to</div><div class="font-bold text-zinc-800">Acme Corp</div></div>
                                    </div>
                                    <div class="border-t border-zinc-900">
                                        <div class="flex py-0.5 text-[5px] text-zinc-400 border-b border-zinc-100"><span class="flex-1">Description</span><span class="w-10 text-right">Total</span></div>
                                        <div class="flex py-0.5 text-zinc-600"><span class="flex-1">Web Design</span><span class="w-10 text-right">$600</span></div>
                                        <div class="flex py-0.5 text-zinc-600"><span class="flex-1">Development</span><span class="w-10 text-right">$500</span></div>
                                    </div>
                                    <div class="mt-1.5 flex justify-end gap-3 border-t border-zinc-900 pt-1.5">
                                        <span class="text-zinc-400">Amount Due</span>
                                        <span class="font-bold text-zinc-900">$1,375.00</span>
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- Card footer --}}
                        <div class="flex items-center justify-between border-t {{ $template === $key ? 'border-violet-200 dark:border-violet-800' : 'border-zinc-200 dark:border-zinc-700' }} px-3 py-2">
                            <div class="flex items-center gap-2">
                                @if ($template === $key)
                                    <flux:icon.check-circle class="size-4 text-violet-500" />
                                @else
                                    <div class="size-4 rounded-full border-2 border-zinc-300 dark:border-zinc-600"></div>
                                @endif
                                <span class="text-sm font-medium {{ $template === $key ? 'text-violet-700 dark:text-violet-300' : '' }}">{{ $label }}</span>
                            </div>
                            <flux:button
                                size="xs"
                                variant="ghost"
                                wire:click.stop="showPreview('{{ $key }}')"
                                wire:loading.attr="disabled"
                                wire:target="showPreview('{{ $key }}')"
                            >
                                {{ __('Preview') }}
                            </flux:button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Template preview modal --}}
        <flux:modal name="template-preview" class="w-full max-w-3xl">
            <div class="flex flex-col gap-4">
                <flux:heading size="lg">{{ __('Template Preview') }}</flux:heading>
                <div class="overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-700">
                    <iframe
                        srcdoc="{{ $previewHtml }}"
                        class="w-full"
                        style="height: 600px; border: none;"
                        sandbox="allow-same-origin"
                    ></iframe>
                </div>
                <div class="flex justify-end">
                    <flux:modal.close>
                        <flux:button variant="ghost">{{ __('Close') }}</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>

        {{-- Line items --}}
        <div class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
            <flux:heading class="mb-4">{{ __('Line Items') }}</flux:heading>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 dark:border-zinc-700">
                            <th class="pb-2 text-left font-medium text-zinc-500">{{ __('Description') }}</th>
                            <th class="pb-2 text-right font-medium text-zinc-500 w-24">{{ __('Qty') }}</th>
                            <th class="pb-2 text-right font-medium text-zinc-500 w-32">{{ __('Unit Price') }}</th>
                            <th class="pb-2 text-right font-medium text-zinc-500 w-32">{{ __('Amount') }}</th>
                            <th class="w-10"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $i => $item)
                            <tr class="border-b border-zinc-100 dark:border-zinc-800" wire:key="item-{{ $i }}">
                                <td class="py-2 pr-3">
                                    <flux:input wire:model.live="items.{{ $i }}.description" placeholder="{{ __('Item description…') }}" />
                                </td>
                                <td class="py-2 px-2">
                                    <flux:input wire:model.live="items.{{ $i }}.quantity" type="number" step="0.01" min="0.01" class="text-right" />
                                </td>
                                <td class="py-2 px-2">
                                    <flux:input wire:model.live="items.{{ $i }}.unit_price" type="number" step="0.01" min="0" class="text-right" />
                                </td>
                                <td class="py-2 pl-2 text-right font-medium">
                                    {{ number_format($item['amount'], 2) }}
                                </td>
                                <td class="py-2 pl-2">
                                    @if (count($items) > 1)
                                        <flux:button size="sm" variant="ghost" icon="trash" wire:click="removeItem({{ $i }})" />
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <flux:button size="sm" variant="ghost" icon="plus" wire:click="addItem" class="mt-3">
                {{ __('Add item') }}
            </flux:button>
        </div>

        {{-- Totals & notes --}}
        <div class="grid gap-6 md:grid-cols-2">
            <div class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:heading class="mb-4">{{ __('Notes') }}</flux:heading>
                <flux:textarea wire:model="notes" rows="4" placeholder="{{ __('Payment terms, thank you message, etc.') }}" />
            </div>

            <div class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:heading class="mb-4">{{ __('Summary') }}</flux:heading>
                <div class="space-y-3">
                    <div class="flex justify-between text-sm">
                        <flux:text>{{ __('Subtotal') }}</flux:text>
                        <flux:text variant="strong">{{ $currency }} {{ number_format($subtotal, 2) }}</flux:text>
                    </div>

                    <div class="flex items-center justify-between gap-4 text-sm">
                        <div class="flex items-center gap-2">
                            <flux:text>{{ __('Tax') }}</flux:text>
                            <flux:input wire:model.live="taxRate" type="number" step="0.01" min="0" max="100" class="w-20 text-right" suffix="%" />
                        </div>
                        <flux:text variant="strong">{{ $currency }} {{ number_format($taxAmount, 2) }}</flux:text>
                    </div>

                    <div class="flex items-center justify-between gap-4 text-sm">
                        <div class="flex items-center gap-2">
                            <flux:text>{{ __('Discount') }}</flux:text>
                            <flux:input wire:model.live="discount" type="number" step="0.01" min="0" class="w-24 text-right" />
                        </div>
                        <flux:text variant="strong">- {{ $currency }} {{ number_format($discount, 2) }}</flux:text>
                    </div>

                    <div class="flex justify-between border-t border-zinc-200 pt-3 dark:border-zinc-700">
                        <flux:heading>{{ __('Total') }}</flux:heading>
                        <flux:heading>{{ $currency }} {{ number_format($total, 2) }}</flux:heading>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <flux:button variant="ghost" :href="route('invoices')" wire:navigate>{{ __('Cancel') }}</flux:button>
            <flux:button type="submit" variant="primary">{{ $invoiceId ? __('Update Invoice') : __('Create Invoice') }}</flux:button>
        </div>
    </form>
</div>
