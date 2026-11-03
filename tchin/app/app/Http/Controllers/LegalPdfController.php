<?php

namespace App\Http\Controllers;

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Les informations légales en PDF (23 oct. 2026), au gabarit de document du kit Tchin (papier A4 à en-tête, Slabo),
 * comme le contrat du coffre. Les onze documents de /legal, dans le même ordre, avec un sommaire.
 * Le PDF est fabriqué une fois puis resservi tant qu'aucun document n'a changé (storage/app/legal-pdf).
 */
class LegalPdfController extends Controller
{
    public function telecharger()
    {
        $vues = glob(resource_path('views/pages/legal/*.blade.php')) ?: [];
        $vues[] = resource_path('views/pages/legal-pdf.blade.php');
        $empreinte = substr(sha1(implode('|', array_map(fn ($f) => $f.filemtime($f), $vues)).json_encode(\App\Support\Tarifs::resume())), 0, 16);
        $dossier = storage_path('app/legal-pdf');
        $fichier = $dossier.'/tchin-informations-legales-'.$empreinte.'.pdf';

        if (! is_file($fichier)) {
            @set_time_limit(180);
            @mkdir($dossier, 0775, true);
            foreach (glob($dossier.'/*.pdf') ?: [] as $ancien) { @unlink($ancien); }

            $options = new Options();
            $options->set('isRemoteEnabled', false);
            $options->set('isHtml5ParserEnabled', true);
            $options->set('defaultFont', 'DejaVu Serif');
            $options->set('chroot', [storage_path('app/kit'), base_path('vendor/dompdf/dompdf')]);
            $options->set('fontDir', storage_path('fonts'));
            $options->set('fontCache', storage_path('fonts'));

            $pdf = new Dompdf($options);
            $pdf->loadHtml(view('pages.legal-pdf', self::variables())->render(), 'UTF-8');
            $pdf->setPaper('A4');
            $pdf->render();
            file_put_contents($fichier, $pdf->output());
        }

        return response()->download($fichier, 'Tchin - Informations legales.pdf', ['Content-Type' => 'application/pdf']);
    }

    /** Les mêmes valeurs que la page /legal (chiffres lus dans le site). */
    public static function variables(): array
    {
        $f = fn ($n) => number_format((float) $n, 0, ',', "\u{202F}")."\u{00A0}F";
        $site = rtrim(config('tchin.url', 'https://tchin.tech'), '/');

        return [
            'waDisp'   => config('tchin.contact.whatsapp_display', '+228 73 38 49 90'),
            'waUrl'    => 'https://wa.me/'.config('tchin.contact.whatsapp', '22873384990'),
            'mail'     => config('tchin.contact.email', 'contact@wintg.group'),
            'site'     => $site,
            'hote'     => parse_url($site, PHP_URL_HOST),
            'resume'   => \App\Support\Tarifs::resume(),
            'crypto'   => \App\Support\Tarifs::resume('crypto'),
            'prixKyc'  => number_format(\App\Services\VerificationsApi::prix(), 0, ',', "\u{202F}"),
            'f'        => $f,
            'pays'     => \App\Support\Pays::phrase('a'),
            'retMin'   => $f(\App\Services\RetraitsArgent::MINIMUM),
            'retMax'   => $f(\App\Services\RetraitsArgent::MAXIMUM),
            'cofMin'   => $f(\App\Services\Coffres::MINIMUM),
            'cofMax'   => $f(\App\Services\Coffres::MAXIMUM),
            'cofPlaf'  => $f(\App\Services\Coffres::PLAFOND_VERSEMENT),
            'version'  => '4.0',
            'vigueur'  => '23 octobre 2026',
        ];
    }
}
