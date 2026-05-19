<?php

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;


test('user has clients and invoices relationships', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);
    Client::factory()->create(['user_id' => $user->id]);
    Invoice::factory()->count(3)->create([
        'user_id' => $user->id,
        'client_id' => $client->id,
    ]);

    expect($user->fresh()->clients)->toHaveCount(2);
    expect($user->fresh()->invoices)->toHaveCount(3);
});

test('invoice belongs to client and has items', function () {
    $invoice = Invoice::factory()->create();
    InvoiceItem::factory()->count(3)->create(['invoice_id' => $invoice->id]);

    expect($invoice->client)->toBeInstanceOf(Client::class);
    expect($invoice->items)->toHaveCount(3);
});

test('invoice recalculates totals correctly', function () {
    $invoice = Invoice::factory()->create(['tax_rate' => 10, 'discount' => 5]);
    InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'quantity' => 2, 'unit_price' => 100, 'amount' => 200]);
    InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'quantity' => 1, 'unit_price' => 50, 'amount' => 50]);

    $invoice->load('items');
    $invoice->recalculateTotals();

    expect((float) $invoice->subtotal)->toBe(250.0)
        ->and((float) $invoice->tax_amount)->toBe(25.0)
        ->and((float) $invoice->total)->toBe(270.0);
});

test('invoice is overdue when due date is past and not paid', function () {
    $overdue = Invoice::factory()->sent()->create(['due_date' => now()->subDay()]);
    $paid = Invoice::factory()->paid()->create(['due_date' => now()->subDay()]);

    expect($overdue->isOverdue())->toBeTrue();
    expect($paid->isOverdue())->toBeFalse();
});

test('invoice status enum has correct labels and colors', function () {
    expect(InvoiceStatus::Draft->label())->toBe('Draft');
    expect(InvoiceStatus::Sent->label())->toBe('Sent');
    expect(InvoiceStatus::Paid->label())->toBe('Paid');
    expect(InvoiceStatus::Overdue->label())->toBe('Overdue');

    expect(InvoiceStatus::Paid->color())->toBe('green');
    expect(InvoiceStatus::Overdue->color())->toBe('red');
});

test('invoice factory states work', function () {
    expect(Invoice::factory()->draft()->make()->status)->toBe(InvoiceStatus::Draft);
    expect(Invoice::factory()->sent()->make()->status)->toBe(InvoiceStatus::Sent);
    expect(Invoice::factory()->paid()->make()->status)->toBe(InvoiceStatus::Paid);
    expect(Invoice::factory()->overdue()->make()->status)->toBe(InvoiceStatus::Overdue);
});
