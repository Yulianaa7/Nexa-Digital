<p>Halo {{ $invoice->customer_name }},</p>
<p>{{ $reminder ? 'Pembayaran invoice berikut sudah jatuh tempo.' : 'Berikut rincian invoice Anda dari Nexa Digital.' }}</p>
<table cellpadding="5">
@foreach (['Invoice' => $invoice->invoice_number, 'Pesanan' => $invoice->order_id, 'Layanan' => $invoice->service_name, 'Paket' => $invoice->package_name, 'Terbit' => $invoice->issue_date->format('d/m/Y'), 'Jatuh tempo' => $invoice->due_date->format('d/m/Y'), 'Status' => $invoice->status] as $label => $value)
<tr><th align="left">{{ $label }}</th><td>{{ $value }}</td></tr>
@endforeach
@foreach (['Subtotal' => $invoice->subtotal, 'Diskon' => $invoice->discount_amount, 'Pajak' => $invoice->tax_amount, 'Total' => $invoice->total_amount] as $label => $amount)
<tr><th align="left">{{ $label }}</th><td>Rp {{ number_format($amount, 0, ',', '.') }}</td></tr>
@endforeach
</table>
<p><a href="{{ rtrim(config('app.url'), '/') }}/#customer-dashboard">Buka portal klien</a></p>
