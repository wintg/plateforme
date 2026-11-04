<?php
/**
 * Rendu de la page API pour un compte (aperçu sur téléphone, 4 nov. 2026) : la page telle que le compte la voit,
 * écrite dans /tmp/apercu-api-<onglet>.html. Rien n'est enregistré (transaction annulée), aucune session gardée.
 *   sudo -u admin php /tmp/rendu_api.php <compte> <onglet>
 */
require '/home/admin/domains/tchin.tech/tchin_app/vendor/autoload.php';
$app = require '/home/admin/domains/tchin.tech/tchin_app/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$compte = (int) ($argv[1] ?? 0);
$onglet = ($argv[2] ?? 'apps') === 'shopify' ? 'shopify' : 'apps';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
Illuminate\Support\Facades\DB::beginTransaction();
try {
    auth()->login(App\Models\User::findOrFail($compte));
    $r = Illuminate\Http\Request::create('/api?onglet='.$onglet, 'GET', [], [], [], ['HTTPS' => 'on', 'HTTP_HOST' => 'tchin.tech']);
    $rep = $kernel->handle($r);
    $html = $rep->getContent();
    // Les ressources depuis tchin.tech, la page servie ailleurs (aperçu) : adresses absolues.
    $html = preg_replace('#(src|href)="/(?!/)#', '$1="https://tchin.tech/', $html);
    file_put_contents('/tmp/apercu-api-'.$onglet.'.html', $html);
    echo $rep->getStatusCode().' '.strlen($html)." octets\n";
} finally {
    Illuminate\Support\Facades\DB::rollBack();
}
