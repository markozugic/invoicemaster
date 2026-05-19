<?php

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Livewire\Livewire;


test('create invoice page requires authentication', function () {
    $this->get(route('invoices.create'))->assertRedirect(route('login'));
});

test('create invoice page renders', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('invoices.create'))->assertOk();
});

test('can create invoice with items', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);

    Livewire::actingAs($user)
        ->test('pages::invoices.edit')
        ->set('clientId', $client->id)
        ->set('invoiceNumber', 'INV-TEST-001')
        ->set('issueDate', '2026-01-01')
        ->set('dueDate', '2026-01-31')
        ->set('items', [
            ['description' => 'Service A', 'quantity' => 2, 'unit_price' => 100, 'amount' => 200],
            ['description' => 'Service B', 'quantity' => 1, 'unit_price' => 50, 'amount' => 50],
        ])
        ->call('save');

    $invoice = Invoice::where('invoice_number', 'INV-TEST-001')->first();
    expect($invoice)->not->toBeNull();
    expect($invoice->items)->toHaveCount(2);
});

test('totals are calculated correctly', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);

    $component = Livewire::actingAs($user)
        ->test('pages::invoices.edit')
        ->set('clientId', $client->id)
        ->set('taxRate', 10)
        ->set('discount', 5)
        ->set('items', [
            ['description' => 'Item', 'quantity' => 2, 'unit_price' => 100, 'amount' => 200],
        ])
        ->call('recalculate');

    $component->assertSet('subtotal', 200.0)
        ->assertSet('taxAmount', 20.0)
        ->assertSet('total', 215.0);
});

test('create invoice requires client', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::invoices.edit')
        ->set('clientId', 0)
        ->set('invoiceNumber', 'INV-001')
        ->set('issueDate', '2026-01-01')
        ->set('dueDate', '2026-01-31')
        ->call('save')
        ->assertHasErrors(['clientId']);
});

test('due date must be after issue date', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);

    Livewire::actingAs($user)
        ->test('pages::invoices.edit')
        ->set('clientId', $client->id)
        ->set('invoiceNumber', 'INV-001')
        ->set('issueDate', '2026-01-31')
        ->set('dueDate', '2026-01-01')
        ->call('save')
        ->assertHasErrors(['dueDate']);
});

test('can edit an invoice', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);
    $invoice = Invoice::factory()->create([
        'user_id' => $user->id,
        'client_id' => $client->id,
        'invoice_number' => 'ORIG-001',
        'tax_rate' => 0,
        'discount' => 0,
    ]);

    Livewire::actingAs($user)
        ->test('pages::invoices.edit', ['invoice' => $invoice])
        ->set('invoiceNumber', 'UPDATED-001')
        ->set('items', [
            ['description' => 'Updated Service', 'quantity' => 1, 'unit_price' => 300, 'amount' => 300],
        ])
        ->call('save');

    expect($invoice->fresh()->invoice_number)->toBe('UPDATED-001');
    expect($invoice->fresh()->items)->toHaveCount(1);
    expect($invoice->fresh()->total)->toBe('300.00');
});

test('cannot edit another users invoice', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $other->id]);
    $invoice = Invoice::factory()->create(['user_id' => $other->id, 'client_id' => $client->id]);

    $this->actingAs($user)
        ->get(route('invoices.edit', $invoice))
        ->assertForbidden();
});
