<?php

namespace Tests\Feature;

use Tests\TestCase;

class CorsTest extends TestCase
{
    public function test_aucune_reponse_cors(): void
    {
        foreach (['/api/user', '/', '/claude/etat'] as $chemin) {
            $this->get($chemin, ['Origin' => 'https://evil.example'])->assertHeaderMissing('Access-Control-Allow-Origin');
        }
    }
}
