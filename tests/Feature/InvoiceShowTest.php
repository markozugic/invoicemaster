<?php

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use Livewire\Livewire;


test('show page requires authentication', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);
    $invoice = Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);

    $this->get(route('invoices.show', $invoice))->assertRedirect(route('login'));
});

test('show page renders for invoice owner', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);
    $invoice = Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);
    InvoiceItem::factory()->create(['invoice_id' => $invoice->id]);

    $this->actingAs($user)
        ->get(route('invoices.show', $invoice))
        ->assertOk()
        ->assertSee($invoice->invoice_number);
});

test('non-owner gets 403', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $owner->id]);
    $invoice = Invoice::factory()->create(['user_id' => $owner->id, 'client_id' => $client->id]);

    $this->actingAs($other)
        ->get(route('invoices.show', $invoice))
        ->assertForbidden();
});

test('show page renders classic template', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);
    $invoice = Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $client->id, 'template' => 'classic']);
    InvoiceItem::factory()->create(['invoice_id' => $invoice->id]);

    $this->actingAs($user)
        ->get(route('invoices.show', $invoice))
        ->assertOk()
        ->assertSee($invoice->invoice_number);
});

test('show page renders modern template', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);
    $invoice = Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $client->id, 'template' => 'modern']);
    InvoiceItem::factory()->create(['invoice_id' => $invoice->id]);

    $this->actingAs($user)
        ->get(route('invoices.show', $invoice))
        ->assertOk();
});

test('show page renders minimal template', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);
    $invoice = Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $client->id, 'template' => 'minimal']);
    InvoiceItem::factory()->create(['invoice_id' => $invoice->id]);

    $this->actingAs($user)
        ->get(route('invoices.show', $invoice))
        ->assertOk();
});

test('can mark invoice as paid from show page', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);
    $invoice = Invoice::factory()->sent()->create(['user_id' => $user->id, 'client_id' => $client->id]);

    Livewire::actingAs($user)
        ->test('pages::invoices.show', ['invoice' => $invoice])
        ->call('markPaid');

    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Paid);
});
