<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Liste officielle importée : les personnes autorisées à s'inscrire (ce ne sont pas des comptes). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registry_entries', function (Blueprint $table) {
            $table->id();
            $table->string('email', 190)->unique();
            $table->string('name', 100);
            $table->string('first_name', 100);
            $table->string('phone', 30)->nullable();
            $table->foreignId('department_id')->index()->constrained('departments')->restrictOnDelete();
            $table->json('filiere_ids');
            $table->json('classe_ids');
            $table->foreignId('imported_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // Code OTP : seul son condensat est conservé.
            $table->string('otp_hash')->nullable();
            $table->timestamp('otp_sent_at')->nullable();
            $table->unsignedTinyInteger('otp_attempts')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registry_entries');
    }
};
