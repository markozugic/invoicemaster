<?php

namespace App\Console\Commands;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('invoices:mark-overdue')]
#[Description('Mark all sent invoices past their due date as overdue.')]
class MarkOverdueInvoices extends Command
{
    public function handle(): int
    {
        $count = Invoice::query()
            ->where('status', InvoiceStatus::Sent)
            ->where('due_date', '<', now()->startOfDay())
            ->update(['status' => InvoiceStatus::Overdue]);

        $this->info("Marked {$count} invoice(s) as overdue.");

        return Command::SUCCESS;
    }
}
