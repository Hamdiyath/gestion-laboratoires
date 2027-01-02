<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tp_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 36)->unique();
            $table->foreignId('laboratory_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('teacher_id')->index()->constrained('users')->restrictOnDelete();
            $table->foreignId('filiere_id')->index()->constrained('filieres')->restrictOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->restrictOnDelete();
            $table->string('title', 150);
            $table->text('objective');
            $table->date('date')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('expected_students')->default(0);
            $table->string('status', 20)->default('planned')->index();
            $table->text('notes')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('validated_at')->nullable();
            $table->text('cancelled_reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tp_sessions');
    }
};
