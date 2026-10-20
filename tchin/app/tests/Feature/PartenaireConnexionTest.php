<?php

namespace Tests\Feature;

use App\Mail\LetouOtpMail;
use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Connexion depuis letou : l'e-mail aux couleurs de letou, puis la session ouverte aussi sur Tchin. */
class PartenaireConnexionTest extends TestCase
{
    use RefreshDatabase;

    private const CLE = 'cle-partagee-de-test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['tchin.partner_key' => self::CLE, 'tchin.partner_hosts' => ['xn--ltou-5oa.dev']]);
    }

    private function verifier(string $email): array
    {
        Cache::put('otp:'.$email, ['hash' => Hash::make('123456'), 'tries' => 0], now()->addMinutes(10));

        return $this->postJson('/api/partner/otp/verify', ['email' => $email, 'code' => '123456'], ['X-PARTNER-KEY' => self::CLE])
            ->assertOk()->json();
    }

    public function test_depuis_letou_le_code_part_avec_le_gabarit_letou(): void
    {
        Mail::fake();
        $h = ['X-PARTNER-KEY' => self::CLE];
        $this->postJson('/api/partner/otp/request', ['email' => 'awa@exemple.tg', 'partenaire' => 'letou'], $h)->assertOk();
        Mail::assertSent(LetouOtpMail::class, fn ($m) => $m->hasTo('awa@exemple.tg') && strlen($m->code) === 6);

        $this->postJson('/api/partner/otp/request', ['email' => 'kofi@exemple.tg'], $h)->assertOk();
        Mail::assertSent(OtpMail::class, fn ($m) => $m->hasTo('kofi@exemple.tg'));
    }

    public function test_l_email_letou_se_rend(): void
    {
        $html = (new LetouOtpMail('482913', 'Awa'))->render();
        $this->assertStringContainsString('482913', $html);
        $this->assertStringContainsString('Bonjour Awa,', $html);
        $this->assertStringContainsString('https://xn--ltou-5oa.dev/kit/email/letou_email_logo.png', $html);
        $this->assertStringNotContainsString('{{', $html);
    }

    public function test_le_lien_de_connexion_ouvre_la_session_tchin_une_seule_fois(): void
    {
        $lien = $this->verifier('awa@exemple.tg')['connexion'];
        $retour = 'https://xn--ltou-5oa.dev/tableau-de-bord';

        $this->get($lien.'&to='.urlencode($retour))->assertRedirect($retour);
        $this->assertAuthenticatedAs(User::where('email', 'awa@exemple.tg')->first());

        auth()->logout();
        $this->get($lien.'&to='.urlencode($retour))->assertRedirect($retour);
        $this->assertGuest();
    }

    public function test_jamais_vers_une_adresse_inconnue_ni_par_dessus_un_autre_compte(): void
    {
        $lien = $this->verifier('awa@exemple.tg')['connexion'];
        $autre = User::factory()->create();

        $this->actingAs($autre)->get($lien.'&to='.urlencode('https://pirate.example/'))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($autre);
    }
}
