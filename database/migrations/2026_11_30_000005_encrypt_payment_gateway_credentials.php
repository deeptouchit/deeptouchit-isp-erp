<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_gateways', function (Blueprint $table): void {
            $table->longText('credentials')->nullable()->change();
        });

        DB::transaction(function (): void {
            DB::table('payment_gateways')->whereNotNull('credentials')->lockForUpdate()
                ->chunkById(100, function ($gateways): void {
                    foreach ($gateways as $gateway) {
                        if (is_array(json_decode($gateway->credentials, true))) {
                            DB::table('payment_gateways')->where('id', $gateway->id)
                                ->update(['credentials' => Crypt::encryptString($gateway->credentials)]);
                            continue;
                        }

                        // A retry may encounter a row already encrypted.
                        if (! is_array(json_decode(Crypt::decryptString($gateway->credentials), true))) {
                            throw new RuntimeException('Invalid encrypted payment gateway credentials.');
                        }
                    }
                });
        });
    }

    public function down(): void
    {
        // Preserve encrypted credentials when rolling back other migrations.
    }
};
