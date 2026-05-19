<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Helvetica Neue', Arial, sans-serif; font-size: 14px; color: #1a1a1a; background: #fff; }
        .container { max-width: 800px; margin: 0 auto; padding: 48px 40px; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 48px; }
        .brand { font-size: 28px; font-weight: 700; color: #1a1a1a; }
        .invoice-meta { text-align: right; }
        .invoice-meta h1 { font-size: 22px; font-weight: 700; color: #1a1a1a; text-transform: uppercase; letter-spacing: 2px; }
        .invoice-meta .number { font-size: 16px; color: #555; margin-top: 4px; }
        .divider { border: none; border-top: 2px solid #1a1a1a; margin: 0 0 32px; }
        .addresses { display: flex; justify-content: space-between; margin-bottom: 40px; }
        .address-block h3 { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #888; margin-bottom: 8px; font-weight: 600; }
        .address-block p { line-height: 1.6; color: #333; }
        .dates-row { display: flex; gap: 40px; margin-bottom: 40px; }
        .date-block label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #888; display: block; margin-bottom: 4px; font-weight: 600; }
        .date-block span { font-weight: 600; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        thead tr { background: #1a1a1a; color: #fff; }
        thead th { padding: 10px 12px; text-align: left; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        thead th:not(:first-child) { text-align: right; }
        tbody tr { border-bottom: 1px solid #eee; }
        tbody tr:last-child { border-bottom: none; }
        tbody td { padding: 12px; vertical-align: top; }
        tbody td:not(:first-child) { text-align: right; }
        .totals { margin-left: auto; width: 280px; margin-bottom: 32px; }
        .totals-row { display: flex; justify-content: space-between; padding: 6px 0; font-size: 14px; }
        .totals-row.total { border-top: 2px solid #1a1a1a; margin-top: 8px; padding-top: 12px; font-weight: 700; font-size: 16px; }
        .totals-label { color: #555; }
        .notes { background: #f8f8f8; border-left: 3px solid #1a1a1a; padding: 16px; border-radius: 0 4px 4px 0; }
        .notes h3 { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #888; margin-bottom: 8px; font-weight: 600; }
        .notes p { color: #555; line-height: 1.6; }
        .status-badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 6px; }
        .status-draft { background: #f0f0f0; color: #666; }
        .status-sent { background: #dbeafe; color: #1d4ed8; }
        .status-paid { background: #dcfce7; color: #16a34a; }
        .status-overdue { background: #fee2e2; color: #dc2626; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="brand">{{ auth()->user()->name }}</div>
            <div class="invoice-meta">
                <h1>Invoice</h1>
                <div class="number">{{ $invoice->invoice_number }}</div>
                <div class="status-badge status-{{ $invoice->status->value }}">{{ $invoice->status->label() }}</div>
            </div>
        </div>

        <hr class="divider">

        <div class="addresses">
            <div class="address-block">
                <h3>From</h3>
                <p>{{ auth()->user()->name }}<br>{{ auth()->user()->email }}</p>
            </div>
            <div class="address-block" style="text-align:right">
                <h3>Bill To</h3>
                <p>
                    <strong>{{ $invoice->client->name }}</strong><br>
                    @if ($invoice->client->company){{ $invoice->client->company }}<br>@endif
                    @if ($invoice->client->email){{ $invoice->client->email }}<br>@endif
                    @if ($invoice->client->address){!! nl2br(e($invoice->client->address)) !!}@endif
                </p>
            </div>
        </div>

        <div class="dates-row">
            <div class="date-block">
                <label>Issue Date</label>
                <span>{{ $invoice->issue_date->format('M j, Y') }}</span>
            </div>
            <div class="date-block">
                <label>Due Date</label>
                <span>{{ $invoice->due_date->format('M j, Y') }}</span>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Description</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->items as $item)
                    <tr>
                        <td>{{ $item->description }}</td>
                        <td>{{ number_format($item->quantity, 2) }}</td>
                        <td>{{ $invoice->currency }} {{ number_format($item->unit_price, 2) }}</td>
                        <td>{{ $invoice->currency }} {{ number_format($item->amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div class="totals-row">
                <span class="totals-label">Subtotal</span>
                <span>{{ $invoice->currency }} {{ number_format($invoice->subtotal, 2) }}</span>
            </div>
            @if ($invoice->tax_rate > 0)
                <div class="totals-row">
                    <span class="totals-label">Tax ({{ $invoice->tax_rate }}%)</span>
                    <span>{{ $invoice->currency }} {{ number_format($invoice->tax_amount, 2) }}</span>
                </div>
            @endif
            @if ($invoice->discount > 0)
                <div class="totals-row">
                    <span class="totals-label">Discount</span>
                    <span>- {{ $invoice->currency }} {{ number_format($invoice->discount, 2) }}</span>
                </div>
            @endif
            <div class="totals-row total">
                <span>Total</span>
                <span>{{ $invoice->currency }} {{ number_format($invoice->total, 2) }}</span>
            </div>
        </div>

        @if ($invoice->notes)
            <div class="notes">
                <h3>Notes</h3>
                <p>{{ $invoice->notes }}</p>
            </div>
        @endif
    </div>
</body>
</html>
