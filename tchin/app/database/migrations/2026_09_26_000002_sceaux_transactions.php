<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Le sceau des transactions (26 sept. 2026) : une empreinte HMAC-SHA256 par
 * ligne (App\Support\Sceau), et les points de contrôle de tchin:integrite qui
 * permettent de voir qu'une transaction a disparu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->char('sceau', 64)->nullable();
        });

        Schema::create('integrite_points', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('max_id');
            $table->unsignedBigInteger('total');
            $table->unsignedInteger('anomalies')->default(0);
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integrite_points');
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('sceau');
        });
    }
};
