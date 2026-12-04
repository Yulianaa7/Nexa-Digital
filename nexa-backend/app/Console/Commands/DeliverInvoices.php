<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Services\InvoiceDelivery;
use Illuminate\Console\Command;

class DeliverInvoices extends Command
{
    protected $signature = 'invoices:deliver';
    protected $description = 'Kirim invoice baru dan satu pengingat saat jatuh tempo';

    public function handle(InvoiceDelivery $delivery): int
    {
        $failed = false;
        Invoice::where(function ($eligible) {
            $eligible->whereNotNull('email_pending_at')->orWhere(function ($overdue) {
                $overdue->whereNotNull('emailed_at')->where('status', 'PENDING')->whereNull('reminded_at')
                    ->whereDate('due_date', '<=', now('Asia/Jakarta')->toDateString());
            });
        })->chunkById(100, function ($invoices) use ($delivery, &$failed) {
            foreach ($invoices as $invoice) {
                try {
                    $delivery->send($invoice->id);
                } catch (\Throwable $error) {
                    report($error);
                    $this->error("Pengiriman {$invoice->invoice_number} gagal.");
                    $failed = true;
                }
            }
        });
        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
