<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('filiere_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('filiere_id')->index()->constrained('filieres')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['user_id', 'filiere_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('filiere_user');
    }
};
