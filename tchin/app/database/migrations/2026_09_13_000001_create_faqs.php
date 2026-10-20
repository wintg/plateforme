<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * La FAQ quitte le code pour la base : l'administration l'édite.
     *
     * Les questions de départ sont celles que la page affichait jusqu'ici, mot
     * pour mot. Les tarifs et la liste des pays y restent des variables —
     * {encaissement}, {retrait}, {transfert}, {pays} — remplacées à
     * l'affichage : un tarif changé dans la configuration change aussi la FAQ.
     */
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question');
            $table->text('reponse');
            $table->unsignedInteger('position')->default(0)->index();
            $table->timestamps();
        });

        $maintenant = now();

        DB::table('faqs')->insert(collect(self::DEPART)->map(fn ($f, $i) => [
            'question'   => $f[0],
            'reponse'    => $f[1],
            'position'   => $i,
            'created_at' => $maintenant,
            'updated_at' => $maintenant,
        ])->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }

    private const DEPART = [
        ['C’est quoi Tchin, au juste ?',
         'Une néobanque pensée pour l’Afrique francophone. Vous encaissez par Mobile Money, vous épargnez, vous empruntez et vous gérez votre argent — le tout au même endroit, avec une seule application.'],
        ['Dans quels pays ça marche ?',
         'Dans 7 pays : {pays} (zone UEMOA + Cameroun).'],
        ['Combien ça coûte ?',
         'Aucun abonnement : vous payez seulement quand vous encaissez. Encaissement Mobile Money {encaissement}, retrait {retrait}, et {transfert} pour un transfert entre vos comptes Tchin. Tout le détail est sur la page Tarifs.'],
        ['Comment je commence ?',
         'Vous créez votre compte, vous vérifiez votre identité, et vous pouvez encaisser tout de suite — avec un simple lien de paiement, ou en branchant notre API à votre site.'],
        ['C’est quoi un lien de paiement ?',
         'Un lien que vous partagez (WhatsApp, réseaux sociaux…). Votre client clique, paie avec son Mobile Money, et vous recevez l’argent — même sans site web.'],
        ['Comment marche l’épargne ?',
         'Vous mettez de l’argent de côté sur votre compte Tchin, et il vous rapporte 3 % par an. C’est vous qui gagnez.'],
        ['Et les prêts ?',
         'Vous pouvez emprunter selon votre activité, avec un intérêt clair de 1,5 % par mois et rien de caché.'],
        ['Je peux faire des abonnements ?',
         'Oui. Vous facturez vos clients automatiquement, chaque mois, sans avoir à relancer.'],
        ['Comment marche le parrainage ?',
         'Invitez vos proches : vous gagnez des récompenses, et la personne que vous parrainez profite de 0 % de frais sur ses 10 premiers encaissements et ses 10 premiers décaissements par API.'],
        ['Je peux brancher Tchin à mon site ou mon app ?',
         'Oui, pour le paiement : via notre API et nos webhooks, avec une documentation claire.'],
        ['Quand est-ce que je reçois mon argent ?',
         'Vos paiements arrivent sur votre solde Tchin en temps réel. Vous retirez vers votre Mobile Money quand vous voulez.'],
        ['Pourquoi vérifier mon identité ?',
         'Pour protéger votre compte et respecter la réglementation. La vérification est simple et rapide.'],
        ['Mon argent est-il en sécurité ?',
         'Oui : chiffrement, journal des opérations et registre fiable des transactions. Vos fonds et vos données sont protégés.'],
        ['Comment vous joindre ?',
         'Sur WhatsApp et sur nos réseaux sociaux, 24h/24 et 7j/7. Tous nos contacts sont sur la page Contact.'],
    ];
};
