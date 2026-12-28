<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratory_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('inventory_code')->unique();
            $table->decimal('price', 12, 2)->nullable();
            $table->string('manufacturer')->nullable();
            $table->string('model')->nullable();
            $table->unsignedSmallInteger('manufacture_year')->nullable();
            $table->text('specifications')->nullable();
            $table->text('educational_use')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('location')->nullable();
            $table->string('status', 20)->default('in_service');
            $table->date('acquired_at')->nullable();
            $table->timestamps();
        });

        Schema::create('consumables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratory_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->decimal('quantity', 12, 3)->default(0);
            $table->decimal('alert_threshold', 12, 3)->default(0);
            $table->date('expires_at')->nullable();
            $table->timestamps();
            $table->unique(['laboratory_id', 'name', 'unit_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumable_id')->constrained()->restrictOnDelete();
            $table->string('type', 10); // entry, usage
            $table->decimal('quantity', 12, 3);
            $table->decimal('stock_after', 12, 3);
            $table->unsignedBigInteger('tp_id')->nullable()->index(); // M6
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('consumables');
        Schema::dropIfExists('equipment');
    }
};
