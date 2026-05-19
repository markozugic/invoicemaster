<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 15px; color: #333; background: #f5f5f5; margin: 0; padding: 0; }
        .wrap { max-width: 600px; margin: 32px auto; background: #fff; border-radius: 8px; padding: 40px; }
        h1 { font-size: 22px; color: #1a1a1a; margin-bottom: 8px; }
        .meta { color: #666; margin-bottom: 24px; font-size: 14px; }
        .amount-box { background: #f9f7ff; border-radius: 8px; padding: 20px; text-align: center; margin: 24px 0; }
        .amount-box .label { color: #888; font-size: 13px; text-transform: uppercase; letter-spacing: 1px; }
        .amount-box .amount { font-size: 32px; font-weight: 800; color: #6d28d9; margin-top: 4px; }
        .footer { margin-top: 32px; font-size: 13px; color: #aaa; border-top: 1px solid #eee; padding-top: 16px; }
    </style>
</head>
<body>
    <div class="wrap">
        <h1>Invoice {{ $invoice->invoice_number }}</h1>
        <div class="meta">
            From <strong>{{ auth()->user()?->name ?? 'your service provider' }}</strong> &bull;
            Due {{ $invoice->due_date->format('M j, Y') }}
        </div>

        <p>Please find your invoice attached to this email.</p>

        <div class="amount-box">
            <div class="label">Amount Due</div>
            <div class="amount">{{ $invoice->currency }} {{ number_format($invoice->total, 2) }}</div>
        </div>

        <p>Thank you for your business!</p>

        <div class="footer">Please reply to this email if you have any questions.</div>
    </div>
</body>
</html>
