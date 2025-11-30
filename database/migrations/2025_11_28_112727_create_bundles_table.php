<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bundles', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "K20: 500mb, Entertainment, Weekly"
            $table->string('offer_id')->unique(); // e.g., "4765"
            $table->string('pid')->unique(); // Product ID, e.g., "6901"
            $table->decimal('price', 10, 2); // e.g., 20.00
            $table->string('data'); // e.g., "500MB", "1GB", "0GB"
            $table->string('category'); // e.g., "Entertainment", "Premier League"
            $table->string('validity'); // e.g., "Weekly", "Monthly"
            $table->string('da')->nullable(); // Data Allowance, e.g., "102" or "NA"
            $table->string('uc')->nullable(); // UC identifier
            $table->string('ut')->nullable(); // UT identifier
            $table->string('pam_id')->nullable(); // Comma-separated PAM IDs
            $table->string('nact_id')->unique(); // NACT ID for API integration, e.g., "NACT_ZM_Data_6901"
            $table->integer('display_order')->default(0); // For ordering in menu
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index('is_active');
            $table->index('display_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bundles');
    }
};
