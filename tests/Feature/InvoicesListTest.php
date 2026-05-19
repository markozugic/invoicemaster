<?php

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Livewire\Livewire;


test('invoices page requires authentication', function () {
    $this->get(route('invoices'))->assertRedirect(route('login'));
});

test('invoices page renders', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('invoices'))->assertOk();
});

test('user only sees their own invoices', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $client = Client::factory()->create(['user_id' => $user->id]);
    $otherClient = Client::factory()->create(['user_id' => $other->id]);

    Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $client->id, 'invoice_number' => 'INV-001']);
    Invoice::factory()->create(['user_id' => $other->id, 'client_id' => $otherClient->id, 'invoice_number' => 'INV-999']);

    Livewire::actingAs($user)
        ->test('pages::invoices.index')
        ->assertSee('INV-001')
        ->assertDontSee('INV-999');
});

test('filter by status', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);

    Invoice::factory()->paid()->create(['user_id' => $user->id, 'client_id' => $client->id, 'invoice_number' => 'PAID-001']);
    Invoice::factory()->draft()->create(['user_id' => $user->id, 'client_id' => $client->id, 'invoice_number' => 'DRAFT-001']);

    Livewire::actingAs($user)
        ->test('pages::invoices.index')
        ->set('statusFilter', InvoiceStatus::Paid->value)
        ->assertSee('PAID-001')
        ->assertDontSee('DRAFT-001');
});

test('filter by client', function () {
    $user = User::factory()->create();
    $clientA = Client::factory()->create(['user_id' => $user->id, 'name' => 'Client A']);
    $clientB = Client::factory()->create(['user_id' => $user->id, 'name' => 'Client B']);

    Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $clientA->id, 'invoice_number' => 'A-001']);
    Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $clientB->id, 'invoice_number' => 'B-001']);

    Livewire::actingAs($user)
        ->test('pages::invoices.index')
        ->set('clientFilter', (string) $clientA->id)
        ->assertSee('A-001')
        ->assertDontSee('B-001');
});

test('search by invoice number', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);

    Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $client->id, 'invoice_number' => 'INV-2024-01']);
    Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $client->id, 'invoice_number' => 'INV-2024-02']);

    Livewire::actingAs($user)
        ->test('pages::invoices.index')
        ->set('search', '2024-01')
        ->assertSee('INV-2024-01')
        ->assertDontSee('INV-2024-02');
});

test('search by client name', function () {
    $user = User::factory()->create();
    $alice = Client::factory()->create(['user_id' => $user->id, 'name' => 'Alice']);
    $bob = Client::factory()->create(['user_id' => $user->id, 'name' => 'Bob']);

    Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $alice->id, 'invoice_number' => 'A-001']);
    Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $bob->id, 'invoice_number' => 'B-001']);

    Livewire::actingAs($user)
        ->test('pages::invoices.index')
        ->set('search', 'Alice')
        ->assertSee('A-001')
        ->assertDontSee('B-001');
});

test('can mark invoice as paid', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);
    $invoice = Invoice::factory()->sent()->create(['user_id' => $user->id, 'client_id' => $client->id]);

    Livewire::actingAs($user)
        ->test('pages::invoices.index')
        ->call('markPaid', $invoice->id);

    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Paid);
});

test('can delete invoice', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);
    $invoice = Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);

    Livewire::actingAs($user)
        ->test('pages::invoices.index')
        ->call('deleteInvoice', $invoice->id);

    expect(Invoice::find($invoice->id))->toBeNull();
});
