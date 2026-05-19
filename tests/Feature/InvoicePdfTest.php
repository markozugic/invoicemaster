<?php

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;


test('pdf download requires authentication', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);
    $invoice = Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);

    $this->get(route('invoices.pdf', $invoice))->assertRedirect(route('login'));
});

test('owner can download pdf', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);
    $invoice = Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $client->id, 'template' => 'classic']);
    InvoiceItem::factory()->create(['invoice_id' => $invoice->id]);

    $response = $this->actingAs($user)->get(route('invoices.pdf', $invoice));

    $response->assertOk();
    $response->assertHeader('content-type', 'application/pdf');
    expect($response->headers->get('content-disposition'))->toContain("invoice-{$invoice->invoice_number}.pdf");
});

test('non-owner gets 403 on pdf', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $owner->id]);
    $invoice = Invoice::factory()->create(['user_id' => $owner->id, 'client_id' => $client->id]);

    $this->actingAs($other)
        ->get(route('invoices.pdf', $invoice))
        ->assertForbidden();
});

test('pdf works for all templates', function (string $template) {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);
    $invoice = Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $client->id, 'template' => $template]);
    InvoiceItem::factory()->create(['invoice_id' => $invoice->id]);

    $this->actingAs($user)
        ->get(route('invoices.pdf', $invoice))
        ->assertOk();
})->with(['classic', 'modern', 'minimal']);
