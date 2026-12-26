<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laboratory_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('laboratory_id')->index()->constrained('laboratories')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['user_id', 'laboratory_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laboratory_user');
    }
};
