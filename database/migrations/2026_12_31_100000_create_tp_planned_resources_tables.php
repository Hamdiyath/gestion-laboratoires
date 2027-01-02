<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tp_session_planned_equipment', function (Blueprint $table) {
            $table->foreignId('tp_session_id')->constrained('tp_sessions')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->primary(['tp_session_id', 'equipment_id']);
        });

        Schema::create('tp_session_planned_consumables', function (Blueprint $table) {
            $table->foreignId('tp_session_id')->constrained('tp_sessions')->cascadeOnDelete();
            $table->foreignId('consumable_id')->constrained('consumables')->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->primary(['tp_session_id', 'consumable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tp_session_planned_consumables');
        Schema::dropIfExists('tp_session_planned_equipment');
    }
};
