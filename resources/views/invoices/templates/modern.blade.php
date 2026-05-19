<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Helvetica Neue', Arial, sans-serif; font-size: 14px; color: #1a1a1a; background: #f5f5f5; }
        .page { max-width: 800px; margin: 0 auto; background: #fff; }
        .hero { background: #6d28d9; color: #fff; padding: 40px; }
        .hero-inner { display: flex; justify-content: space-between; align-items: flex-end; }
        .hero h1 { font-size: 32px; font-weight: 800; letter-spacing: -1px; }
        .hero-right { text-align: right; }
        .hero-right .number { font-size: 18px; opacity: 0.85; }
        .hero-right .status { display: inline-block; background: rgba(255,255,255,0.2); padding: 3px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 6px; }
        .body { padding: 40px; }
        .meta-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 24px; margin-bottom: 36px; padding-bottom: 32px; border-bottom: 2px solid #f0f0f0; }
        .meta-block label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #999; display: block; margin-bottom: 4px; font-weight: 600; }
        .meta-block .value { font-weight: 600; color: #1a1a1a; }
        .meta-block .sub { color: #666; font-size: 13px; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 28px; }
        thead th { padding: 10px 0; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #999; font-weight: 600; text-align: left; border-bottom: 2px solid #f0f0f0; }
        thead th:not(:first-child) { text-align: right; }
        tbody td { padding: 14px 0; border-bottom: 1px solid #f5f5f5; vertical-align: top; color: #333; }
        tbody td:not(:first-child) { text-align: right; }
        tbody tr:last-child td { border-bottom: none; }
        .totals { background: #f9f7ff; border-radius: 12px; padding: 20px; margin-bottom: 28px; }
        .totals-row { display: flex; justify-content: space-between; padding: 5px 0; color: #555; }
        .totals-row.final { border-top: 2px solid #6d28d9; margin-top: 10px; padding-top: 12px; font-weight: 800; font-size: 18px; color: #6d28d9; }
        .notes-box { background: #f5f5f5; border-radius: 12px; padding: 20px; }
        .notes-box label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #999; display: block; margin-bottom: 8px; font-weight: 600; }
        .notes-box p { color: #555; line-height: 1.6; }
    </style>
</head>
<body>
    <div class="page">
        <div class="hero">
            <div class="hero-inner">
                <h1>Invoice</h1>
                <div class="hero-right">
                    <div class="number"># {{ $invoice->invoice_number }}</div>
                    <div class="status">{{ $invoice->status->label() }}</div>
                </div>
            </div>
        </div>

        <div class="body">
            <div class="meta-grid">
                <div class="meta-block">
                    <label>From</label>
                    <div class="value">{{ auth()->user()->name }}</div>
                    <div class="sub">{{ auth()->user()->email }}</div>
                </div>
                <div class="meta-block">
                    <label>Bill To</label>
                    <div class="value">{{ $invoice->client->name }}</div>
                    @if ($invoice->client->company)<div class="sub">{{ $invoice->client->company }}</div>@endif
                    @if ($invoice->client->email)<div class="sub">{{ $invoice->client->email }}</div>@endif
                </div>
                <div class="meta-block">
                    <label>Issue Date</label>
                    <div class="value">{{ $invoice->issue_date->format('M j, Y') }}</div>
                    <label style="margin-top:12px">Due Date</label>
                    <div class="value">{{ $invoice->due_date->format('M j, Y') }}</div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Qty</th>
                        <th>Rate</th>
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
                    <span>Subtotal</span>
                    <span>{{ $invoice->currency }} {{ number_format($invoice->subtotal, 2) }}</span>
                </div>
                @if ($invoice->tax_rate > 0)
                    <div class="totals-row">
                        <span>Tax ({{ $invoice->tax_rate }}%)</span>
                        <span>{{ $invoice->currency }} {{ number_format($invoice->tax_amount, 2) }}</span>
                    </div>
                @endif
                @if ($invoice->discount > 0)
                    <div class="totals-row">
                        <span>Discount</span>
                        <span>- {{ $invoice->currency }} {{ number_format($invoice->discount, 2) }}</span>
                    </div>
                @endif
                <div class="totals-row final">
                    <span>Total Due</span>
                    <span>{{ $invoice->currency }} {{ number_format($invoice->total, 2) }}</span>
                </div>
            </div>

            @if ($invoice->notes)
                <div class="notes-box">
                    <label>Notes</label>
                    <p>{{ $invoice->notes }}</p>
                </div>
            @endif
        </div>
    </div>
</body>
</html>
