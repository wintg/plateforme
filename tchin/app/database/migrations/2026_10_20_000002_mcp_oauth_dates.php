<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Les dates des jetons MCP en DATETIME : MySQL remettait la 1re colonne TIMESTAMP à « maintenant » à chaque mise à jour (20 oct. 2026). */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE mcp_jetons MODIFY acces_expire_at DATETIME NOT NULL, MODIFY rafraichir_expire_at DATETIME NULL, MODIFY dernier_usage_at DATETIME NULL, MODIFY revoque_at DATETIME NULL');
    }

    public function down(): void
    {
    }
};
