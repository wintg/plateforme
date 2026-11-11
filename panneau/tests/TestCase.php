<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // Aucune vraie requête vers l'extérieur (Telegram, Hostinger…) : un test qui en ferait une échoue
        Http::preventStrayRequests();
    }
}
