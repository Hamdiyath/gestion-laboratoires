<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classe_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('classe_id')->index()->constrained('classes')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['user_id', 'classe_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classe_user');
    }
};
