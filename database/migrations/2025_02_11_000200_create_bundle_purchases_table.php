<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bundle_purchases', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('session_id');
            $table->string('msisdn');
            $table->string('bundle_code');
            $table->json('bundle_snapshot');
            $table->string('payment_method');
            $table->decimal('amount', 10, 2);
            $table->string('status')->default('initiated');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('msisdn');
            $table->index('bundle_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bundle_purchases');
    }
};


