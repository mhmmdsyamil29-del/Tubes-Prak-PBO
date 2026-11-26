<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('slug')->unique();
            $table->string('artist', 150);
            $table->text('description')->nullable();
            $table->string('venue', 150);
            $table->string('city', 80);
            $table->dateTime('starts_at');
            $table->string('poster_path')->nullable();
            $table->string('status', 20)->default('draft');
            $table->unsignedTinyInteger('max_per_user')->default(4);
            $table->timestamps();

            $table->index(['status', 'starts_at']);
        });

        Schema::create('ticket_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedBigInteger('price');           // Rupiah, tanpa desimal
            $table->unsignedInteger('quota');
            $table->unsignedInteger('booked')->default(0); // dipesan + terjual
            $table->dateTime('sales_start_at')->nullable();
            $table->dateTime('sales_end_at')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_categories');
        Schema::dropIfExists('events');
    }
};
