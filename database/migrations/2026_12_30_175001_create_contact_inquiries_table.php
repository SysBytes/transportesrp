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
        Schema::create('contact_inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('company_name')->nullable();
            $table->string('phone', 50);
            $table->string('email');
            $table->string('origin_city')->nullable();
            $table->string('destination_city')->nullable();
            $table->string('cargo_type')->nullable();
            $table->text('message');
            $table->enum('status', ['nuevo', 'contactado', 'cotizado', 'cerrado'])
                ->default('nuevo')
                ->index();
            $table->text('internal_notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contact_inquiries');
    }
};
