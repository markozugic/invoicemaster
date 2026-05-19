<?php

use App\Models\Client;
use App\Models\User;
use Livewire\Livewire;


test('clients page requires authentication', function () {
    $this->get(route('clients'))->assertRedirect(route('login'));
});

test('clients page renders for authenticated user', function () {
    $user = User::factory()->create();
    $this->actingAs($user)
        ->get(route('clients'))
        ->assertOk();
});

test('user only sees their own clients', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    Client::factory()->create(['user_id' => $user->id, 'name' => 'My Client']);
    Client::factory()->create(['user_id' => $other->id, 'name' => 'Other Client']);

    Livewire::actingAs($user)
        ->test('pages::clients')
        ->assertSee('My Client')
        ->assertDontSee('Other Client');
});

test('can create a client', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::clients')
        ->call('openCreate')
        ->set('name', 'Acme Corp')
        ->set('email', 'hello@acme.com')
        ->set('company', 'Acme Inc')
        ->call('save');

    expect(Client::where('name', 'Acme Corp')->where('user_id', $user->id)->exists())->toBeTrue();
});

test('create client requires name', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::clients')
        ->call('openCreate')
        ->set('name', '')
        ->call('save')
        ->assertHasErrors(['name' => 'required']);
});

test('can edit a client', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id, 'name' => 'Old Name']);

    Livewire::actingAs($user)
        ->test('pages::clients')
        ->call('openEdit', $client->id)
        ->set('name', 'New Name')
        ->call('save');

    expect($client->fresh()->name)->toBe('New Name');
});

test('cannot edit another users client', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $other->id]);

    Livewire::actingAs($user)
        ->test('pages::clients')
        ->call('openEdit', $client->id);
})->throws(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

test('can delete a client', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['user_id' => $user->id]);

    Livewire::actingAs($user)
        ->test('pages::clients')
        ->call('delete', $client->id);

    expect(Client::find($client->id))->toBeNull();
});

test('search filters clients by name email and company', function () {
    $user = User::factory()->create();
    Client::factory()->create(['user_id' => $user->id, 'name' => 'Alice Smith', 'company' => null]);
    Client::factory()->create(['user_id' => $user->id, 'name' => 'Bob Jones', 'email' => 'bob@example.com', 'company' => 'Acme Corp']);

    $component = Livewire::actingAs($user)->test('pages::clients');

    $component->set('search', 'Alice')->assertSee('Alice Smith')->assertDontSee('Bob Jones');
    $component->set('search', 'Acme')->assertSee('Bob Jones')->assertDontSee('Alice Smith');
    $component->set('search', 'bob@example')->assertSee('Bob Jones')->assertDontSee('Alice Smith');
});
