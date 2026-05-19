<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Georgia, 'Times New Roman', serif; font-size: 14px; color: #222; background: #fff; }
        .container { max-width: 780px; margin: 0 auto; padding: 60px 48px; }
        .header { margin-bottom: 60px; }
        .header-top { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 32px; }
        .from-name { font-size: 20px; font-weight: bold; }
        .invoice-label { font-size: 11px; text-transform: uppercase; letter-spacing: 3px; color: #999; }
        .header-meta { display: flex; justify-content: space-between; padding-top: 24px; border-top: 1px solid #e0e0e0; }
        .meta-item { }
        .meta-item .key { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #aaa; margin-bottom: 4px; }
        .meta-item .val { font-size: 15px; }
        .meta-item .val.mono { font-family: 'Courier New', monospace; }
        .bill-to { margin-bottom: 48px; }
        .bill-to .key { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #aaa; margin-bottom: 8px; }
        .bill-to .name { font-size: 18px; font-weight: bold; }
        .bill-to .detail { color: #555; line-height: 1.7; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 32px; }
        thead tr { border-bottom: 1px solid #222; }
        thead th { padding: 8px 0 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #aaa; font-weight: normal; text-align: left; }
        thead th:not(:first-child) { text-align: right; }
        tbody td { padding: 12px 0; border-bottom: 1px solid #eee; vertical-align: top; }
        tbody td:not(:first-child) { text-align: right; }
        tbody tr:last-child td { border-bottom: none; }
        .totals { margin-left: auto; width: 260px; padding-top: 16px; border-top: 1px solid #222; margin-bottom: 40px; }
        .totals-row { display: flex; justify-content: space-between; padding: 5px 0; }
        .totals-row .lbl { color: #888; }
        .totals-row.grand { margin-top: 12px; padding-top: 12px; border-top: 1px solid #222; font-weight: bold; font-size: 16px; }
        .status-line { display: inline-block; font-size: 11px; letter-spacing: 2px; text-transform: uppercase; border: 1px solid currentColor; padding: 2px 8px; margin-left: 12px; vertical-align: middle; }
        .status-draft { color: #999; }
        .status-sent { color: #2563eb; }
        .status-paid { color: #16a34a; }
        .status-overdue { color: #dc2626; }
        .notes { color: #777; font-size: 13px; line-height: 1.7; padding-top: 24px; border-top: 1px solid #eee; font-style: italic; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-top">
                <div class="from-name">{{ auth()->user()->name }}</div>
                <div>
                    <span class="invoice-label">Invoice</span>
                    <span class="status-line status-{{ $invoice->status->value }}">{{ $invoice->status->label() }}</span>
                </div>
            </div>
            <div class="header-meta">
                <div class="meta-item">
                    <div class="key">Number</div>
                    <div class="val mono">{{ $invoice->invoice_number }}</div>
                </div>
                <div class="meta-item">
                    <div class="key">Issued</div>
                    <div class="val">{{ $invoice->issue_date->format('d M Y') }}</div>
                </div>
                <div class="meta-item">
                    <div class="key">Due</div>
                    <div class="val">{{ $invoice->due_date->format('d M Y') }}</div>
                </div>
            </div>
        </div>

        <div class="bill-to">
            <div class="key">Billed to</div>
            <div class="name">{{ $invoice->client->name }}</div>
            <div class="detail">
                @if ($invoice->client->company){{ $invoice->client->company }}<br>@endif
                @if ($invoice->client->email){{ $invoice->client->email }}<br>@endif
                @if ($invoice->client->address){!! nl2br(e($invoice->client->address)) !!}@endif
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Description</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->items as $item)
                    <tr>
                        <td>{{ $item->description }}</td>
                        <td>{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td>
                        <td>{{ number_format($item->unit_price, 2) }}</td>
                        <td>{{ $invoice->currency }} {{ number_format($item->amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div class="totals-row">
                <span class="lbl">Subtotal</span>
                <span>{{ $invoice->currency }} {{ number_format($invoice->subtotal, 2) }}</span>
            </div>
            @if ($invoice->tax_rate > 0)
                <div class="totals-row">
                    <span class="lbl">Tax {{ $invoice->tax_rate }}%</span>
                    <span>{{ $invoice->currency }} {{ number_format($invoice->tax_amount, 2) }}</span>
                </div>
            @endif
            @if ($invoice->discount > 0)
                <div class="totals-row">
                    <span class="lbl">Discount</span>
                    <span>− {{ $invoice->currency }} {{ number_format($invoice->discount, 2) }}</span>
                </div>
            @endif
            <div class="totals-row grand">
                <span>Amount Due</span>
                <span>{{ $invoice->currency }} {{ number_format($invoice->total, 2) }}</span>
            </div>
        </div>

        @if ($invoice->notes)
            <div class="notes">{{ $invoice->notes }}</div>
        @endif
    </div>
</body>
</html>
