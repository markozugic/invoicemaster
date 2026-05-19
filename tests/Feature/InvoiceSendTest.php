<?php

use App\Enums\InvoiceStatus;
use App\Mail\InvoiceMail;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

test('send queues InvoiceMail to recipient email', function () {
    Mail::fake();

    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id, 'email' => 'client@example.com']);
    $invoice = Invoice::factory()->draft()->create(['user_id' => $user->id, 'client_id' => $client->id]);
    InvoiceItem::factory()->create(['invoice_id' => $invoice->id]);

    Livewire::actingAs($user)
        ->test('pages::invoices.show', ['invoice' => $invoice])
        ->set('recipientEmail', 'client@example.com')
        ->call('send');

    Mail::assertQueued(InvoiceMail::class, fn ($mail) => $mail->hasTo('client@example.com'));
});

test('sending sets status to sent and records sent_at', function () {
    Mail::fake();

    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id, 'email' => 'client@example.com']);
    $invoice = Invoice::factory()->draft()->create(['user_id' => $user->id, 'client_id' => $client->id]);

    Livewire::actingAs($user)
        ->test('pages::invoices.show', ['invoice' => $invoice])
        ->set('recipientEmail', 'client@example.com')
        ->call('send');

    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Sent);
    expect($invoice->fresh()->sent_at)->not->toBeNull();
});

test('send requires valid email', function () {
    Mail::fake();

    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);
    $invoice = Invoice::factory()->draft()->create(['user_id' => $user->id, 'client_id' => $client->id]);

    Livewire::actingAs($user)
        ->test('pages::invoices.show', ['invoice' => $invoice])
        ->set('recipientEmail', 'not-an-email')
        ->call('send')
        ->assertHasErrors(['recipientEmail' => 'email']);

    Mail::assertNotQueued(InvoiceMail::class);
});

test('can send to override email', function () {
    Mail::fake();

    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id, 'email' => 'original@example.com']);
    $invoice = Invoice::factory()->draft()->create(['user_id' => $user->id, 'client_id' => $client->id]);

    Livewire::actingAs($user)
        ->test('pages::invoices.show', ['invoice' => $invoice])
        ->set('recipientEmail', 'override@example.com')
        ->call('send');

    Mail::assertQueued(InvoiceMail::class, fn ($mail) => $mail->hasTo('override@example.com'));
});
