<?php

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class InvoiceDelivery
{
    public function send(int $id, bool $manual = false): void
    {
        DB::transaction(function () use ($id, $manual) {
            $invoice = Invoice::lockForUpdate()->findOrFail($id);
            $reminder = !$manual && !$invoice->email_pending_at;
            if ($reminder && ($invoice->status !== 'PENDING' || $invoice->reminded_at
                || $invoice->due_date->toDateString() > now('Asia/Jakarta')->toDateString())) {
                return;
            }
            $subject = ($reminder ? 'Pengingat pembayaran ' : 'Invoice ') . $invoice->invoice_number;
            Mail::mailer('smtp')->send('mail.invoice', compact('invoice', 'reminder'), function ($message) use ($invoice, $subject) {
                $message->to($invoice->customer_email)->subject($subject);
            });
            $invoice->emailed_at = now();
            $invoice->email_pending_at = null;
            if ($reminder) {
                $invoice->reminded_at = now();
            }
            $invoice->save();
        });
    }
}
