<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Une vérification d'un site Wintg (chaque minute) : en ligne ou non, code HTTP, temps de réponse. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sondes', function (Blueprint $table) {
            $table->id();
            $table->string('service', 30);
            $table->boolean('ok');
            $table->unsignedSmallInteger('code')->default(0);
            $table->unsignedInteger('ms')->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['service', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sondes');
    }
};
