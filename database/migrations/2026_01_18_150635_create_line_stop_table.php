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
        Schema::create('line_stop', function (Blueprint $table) {
            $table->id();
            // Hangi hat?
            $table->foreignId('line_id')->constrained()->onDelete('cascade');
            // Hangi durak?
            $table->foreignId('stop_id')->constrained()->onDelete('cascade');

            // --- YENİ EKLENEN KISIM: SIRA NUMARASI ---
            // Bu durak, bu hattın kaçıncı durağı? (1, 2, 3...)
            $table->integer('order');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('line_stop');
    }
};
