<?php

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Livewire\Livewire;


test('guests are redirected to the login page', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('dashboard'))->assertOk();
});

test('dashboard shows correct invoice stats', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);

    Invoice::factory()->paid()->create(['user_id' => $user->id, 'client_id' => $client->id, 'total' => 500, 'subtotal' => 500]);
    Invoice::factory()->paid()->create(['user_id' => $user->id, 'client_id' => $client->id, 'total' => 300, 'subtotal' => 300]);
    Invoice::factory()->sent()->create(['user_id' => $user->id, 'client_id' => $client->id, 'total' => 200, 'subtotal' => 200]);
    Invoice::factory()->overdue()->create(['user_id' => $user->id, 'client_id' => $client->id, 'total' => 100, 'subtotal' => 100]);
    Invoice::factory()->draft()->create(['user_id' => $user->id, 'client_id' => $client->id]);

    $component = Livewire::actingAs($user)->test('pages::dashboard');

    $stats = $component->get('stats');

    expect((float) $stats['total_paid'])->toBe(800.0);
    expect((float) $stats['total_outstanding'])->toBe(300.0);
    expect($stats['count_paid'])->toBe(2);
    expect($stats['count_sent'])->toBe(1);
    expect($stats['count_overdue'])->toBe(1);
    expect($stats['count_draft'])->toBe(1);
    expect($stats['total_invoices'])->toBe(5);
});

test('dashboard only shows current users data', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $client = Client::factory()->create(['user_id' => $user->id]);
    $otherClient = Client::factory()->create(['user_id' => $other->id]);

    Invoice::factory()->paid()->create(['user_id' => $user->id, 'client_id' => $client->id, 'total' => 100, 'subtotal' => 100]);
    Invoice::factory()->paid()->create(['user_id' => $other->id, 'client_id' => $otherClient->id, 'total' => 9999, 'subtotal' => 9999]);

    $stats = Livewire::actingAs($user)->test('pages::dashboard')->get('stats');

    expect((float) $stats['total_paid'])->toBe(100.0);
    expect($stats['count_paid'])->toBe(1);
});

test('mark overdue command updates status', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);
    $overdueInvoice = Invoice::factory()->sent()->create([
        'user_id' => $user->id,
        'client_id' => $client->id,
        'due_date' => now()->subDays(5),
    ]);
    $notOverdue = Invoice::factory()->sent()->create([
        'user_id' => $user->id,
        'client_id' => $client->id,
        'due_date' => now()->addDays(5),
    ]);

    $this->artisan('invoices:mark-overdue')->assertSuccessful();

    expect($overdueInvoice->fresh()->status)->toBe(InvoiceStatus::Overdue);
    expect($notOverdue->fresh()->status)->toBe(InvoiceStatus::Sent);
});
