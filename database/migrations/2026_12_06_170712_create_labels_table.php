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
        Schema::create('labels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('easypost_shipment_id')->index();
            $table->json('from_address');
            $table->json('to_address');
            $table->json('parcel');
            $table->string('carrier');
            $table->string('service');
            $table->decimal('rate', 8, 2);
            $table->string('currency', 3)->default('USD');
            $table->string('tracking_code')->nullable();
            $table->text('label_url');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('labels');
    }
};
