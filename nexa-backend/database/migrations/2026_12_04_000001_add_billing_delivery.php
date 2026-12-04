<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('gateway_reference')->nullable()->unique();
            $table->text('checkout_url')->nullable();
            $table->timestamp('checkout_expires_at')->nullable();
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->timestamp('email_pending_at')->nullable()->index();
            $table->timestamp('emailed_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
        });
        \Illuminate\Support\Facades\DB::table('users')->where('role', 'client')->orderBy('id')
            ->chunkById(200, function ($users) {
                foreach ($users as $user) {
                    \Illuminate\Support\Facades\DB::table('orders')->where('customer_email', $user->email)
                        ->update(['client_id' => $user->id]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex(['email_pending_at']);
            $table->dropColumn(['email_pending_at', 'emailed_at', 'reminded_at']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_id');
            $table->dropUnique(['gateway_reference']);
            $table->dropColumn(['gateway_reference', 'checkout_url', 'checkout_expires_at']);
        });
    }
};
