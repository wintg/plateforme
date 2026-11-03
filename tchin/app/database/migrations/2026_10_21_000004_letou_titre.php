<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Letou (21 oct. 2026) : le titre d'une ressource compte plus que son texte dans la recherche. */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE letou_ressources ADD FULLTEXT letou_ressources_titre (titre)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE letou_ressources DROP INDEX letou_ressources_titre');
    }
};
