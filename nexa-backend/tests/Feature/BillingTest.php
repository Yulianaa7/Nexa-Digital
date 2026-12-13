<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_external_scheduler_requires_its_own_secret(): void
    {
        config(['services.invoice_cron_secret' => 'test-secret']);
        $this->postJson('/api/cron/invoices')->assertForbidden();
        $this->withToken('test-secret')->postJson('/api/cron/invoices')
            ->assertOk()->assertJsonPath('ok', true);
    }

    private function placeOrder(): Order
    {
        $this->seed(ServiceCatalogSeeder::class);
        Sanctum::actingAs(User::factory()->create(['role' => 'client']));
        $payload = ['customerEmail' => 'billing@example.test', 'serviceId' => 'ui-ux-design',
            'packageId' => 'standard', 'price' => 1500000, 'paymentStatus' => 'PAID', 'total' => 1];
        $this->postJson('/api/orders', $payload)->assertCreated()
            ->assertJsonPath('data.order.payment_status', 'PENDING');
        return Order::sole();
    }

    public function test_verified_payment_updates_invoice_and_reuses_checkout(): void
    {
        $order = $this->placeOrder();
        $this->assertEquals(1665000, $order->total);
        $serverKey = 'test-server-key';
        $signatureSecret = 'test-signature-secret';
        config([
            'services.midtrans.key' => $serverKey,
            'services.midtrans.signature_secret_key' => null,
            'services.midtrans.production' => false,
        ]);
        $url = 'https://app.sandbox.midtrans.com/snap/test';
        Http::fake([
            'app.sandbox.midtrans.com/*' => Http::response(['redirect_url' => $url], 201),
            'api.sandbox.midtrans.com/*' => fn () => Http::response([
                'order_id' => $order->fresh()->gateway_reference, 'gross_amount' => '1665000.00',
                'transaction_status' => 'settlement',
            ]),
        ]);
        $this->postJson("/api/orders/{$order->id}/checkout")->assertOk()->assertJsonPath('url', $url);
        $this->postJson("/api/orders/{$order->id}/checkout")->assertOk();
        Http::assertSentCount(1);
        $reference = $order->fresh()->gateway_reference;
        $signedFields = $reference . '200' . '1665000.00';
        $notification = ['order_id' => $reference, 'status_code' => '200', 'gross_amount' => '1665000.00',
            'signature_key' => hash('sha512', $signedFields . $serverKey)];
        $this->postJson('/api/midtrans/notification', $notification)->assertServiceUnavailable();
        config(['services.midtrans.signature_secret_key' => $signatureSecret]);
        $this->postJson('/api/midtrans/notification', $notification)->assertForbidden();
        Http::assertSentCount(1);
        $this->assertSame('PENDING', Invoice::sole()->status);

        $notification['signature_key'] = hash('sha512', $signedFields . $signatureSecret);
        $this->postJson('/api/midtrans/notification', $notification)->assertOk();
        Http::assertSent(fn ($request) => $request->url() === "https://api.sandbox.midtrans.com/v2/{$reference}/status"
            && $request->hasHeader('Authorization', 'Basic ' . base64_encode($serverKey . ':')));
        $this->postJson('/api/midtrans/notification', $notification)->assertOk();
        $this->assertSame('PAID', $order->fresh()->payment_status);
        $this->assertSame('PAID', Invoice::sole()->status);
    }

    public function test_delivery_and_reminder_only_once_when_due(): void
    {
        $order = $this->placeOrder();
        config(['mail.mailers.smtp.transport' => 'array']);
        $transport = Mail::mailer('smtp')->getSymfonyTransport();
        $this->artisan('invoices:deliver')->assertSuccessful();
        $this->artisan('invoices:deliver')->assertSuccessful();
        $this->assertCount(1, $transport->messages());
        $this->assertSame('billing@example.test', $transport->messages()->first()->getOriginalMessage()->getTo()[0]->getAddress());
        $order->invoice()->update(['due_date' => now()->subDay()]);
        $this->artisan('invoices:deliver')->assertSuccessful();
        $this->artisan('invoices:deliver')->assertSuccessful();
        $this->assertCount(2, $transport->messages());
        $this->postJson("/api/orders/{$order->id}/invoice-email")->assertOk();
        $this->assertCount(3, $transport->messages());
        Sanctum::actingAs(User::factory()->create(['role' => 'client']));
        $this->postJson("/api/orders/{$order->id}/invoice-email")->assertNotFound();
        $this->getJson('/api/orders')->assertJsonCount(0, 'data');
    }
}
