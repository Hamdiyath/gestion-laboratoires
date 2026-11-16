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
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment');
            // Stored on the incident so it stays with the right laboratory if the equipment is moved later.
            $table->foreignId('laboratory_id')->constrained();
            $table->foreignId('reported_by')->constrained('users');
            $table->string('type');
            $table->string('status')->default('open');
            $table->date('occurred_on');
            $table->text('description');
            $table->text('resolution')->nullable();
            $table->string('equipment_outcome')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['laboratory_id', 'status']);
            $table->index(['equipment_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incidents');
    }
};
