<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');

    Route::livewire('clients', 'pages::clients')->name('clients');

    Route::livewire('invoices', 'pages::invoices.index')->name('invoices');
    Route::livewire('invoices/create', 'pages::invoices.edit')->name('invoices.create');
    Route::livewire('invoices/{invoice}/edit', 'pages::invoices.edit')->name('invoices.edit');
    Route::livewire('invoices/{invoice}', 'pages::invoices.show')->name('invoices.show');
    Route::get('invoices/{invoice}/pdf', [\App\Http\Controllers\InvoicePdfController::class, '__invoke'])->name('invoices.pdf');
    Route::get('invoices/{invoice}/preview', function (\App\Models\Invoice $invoice) {
        abort_unless($invoice->user_id === request()->user()->id, 403);
        $invoice->loadMissing(['client', 'items']);
        return view("invoices.templates.{$invoice->template}", compact('invoice'));
    })->name('invoices.preview');
});

require __DIR__.'/settings.php';
