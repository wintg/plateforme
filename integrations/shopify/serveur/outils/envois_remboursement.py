# Shopify (4 nov. 2026) : rembourser un client sur son compte Tchin. Le mouvement d'argent de envoyerArgent() passe
# dans executerArgent() (code déplacé tel quel) ; envoyerArgent() garde ses contrôles et le Tchin PIN ;
# rembourserArgent() fait les mêmes contrôles SANS PIN (le marchand a cliqué « Rembourser » dans Shopify).
from pathlib import Path

p = Path('/home/admin/domains/tchin.tech/tchin_app/app/Services/EnvoisComptes.php')
t = p.read_text(encoding='utf-8')
if 'function rembourserArgent(' in t:
    print('déjà fait')
    raise SystemExit

debut = "        TchinPin::verifier($u, $pin);\n\n        $frais = (int) self::frais($montant, 'argent');\n"
assert t.count(debut) == 1
i = t.index(debut) + len("        TchinPin::verifier($u, $pin);\n\n")
fin_marque = "        return self::deja($u, $cle) ?? throw new \\DomainException('L’envoi n’a pas pu être fait. Réessayez.');\n    }\n\n    /** Envoie des TRX"
assert t.count(fin_marque) == 1
j = t.index(fin_marque)
fin_corps = j + len("        return self::deja($u, $cle) ?? throw new \\DomainException('L’envoi n’a pas pu être fait. Réessayez.');\n")
corps = t[i:fin_corps]          # de « $frais = » au « return self::deja… » compris

nouveau = t[:i] + "        return self::executerArgent($u, $dest, $de, $vers, $montant, $cle, $via);\n" + t[fin_corps:]

ajout = '''
    /**
     * Shopify (4 nov. 2026) : le remboursement d'un client qui avait payé avec son compte Tchin, vers ce même compte.
     * Pas de Tchin PIN : le marchand a cliqué « Rembourser » dans son administration Shopify. Les mêmes contrôles que
     * l'envoi (compte vérifié et sain, solde du pays, comptes de démonstration), les mêmes frais (« transfert vers un
     * autre compte Tchin », réglés par l'admin, pris dans le montant) et la même trace (relevés, avis, sceau).
     */
    public static function rembourserArgent(User $u, User $dest, string $pays, int $montant, string $cle, string $via = 'shopify'): array
    {
        if ($deja = self::deja($u, $cle)) {
            return $deja;
        }
        self::expediteur($u);
        $pays = strtoupper($pays);
        if (! in_array($pays, self::pays(), true)) {
            throw new \\DomainException('Ce solde ne peut pas rembourser un compte Tchin.');
        }
        if ((int) $dest->id === (int) $u->id) {
            throw new \\DomainException('Le client et le marchand sont le même compte.');
        }
        if ($montant < self::minimum($pays, $pays) || $montant > self::MAXIMUM) {
            throw new \\DomainException('Montant hors limites pour un remboursement sur compte Tchin.');
        }
        if ((int) CountryBalance::where('user_id', $u->id)->where('country', $pays)->value('balance') < $montant) {
            throw new \\DomainException('Solde insuffisant.');
        }
        $demo = in_array($u->id, Sceau::COMPTES_DEMO, true);
        if ($demo !== in_array($dest->id, Sceau::COMPTES_DEMO, true)) {
            throw new \\DomainException('Compte de démonstration : son argent est fictif, il ne va que vers un autre compte de démonstration.');
        }
        if (! $demo && ! Sceau::compteSain($u->id)) {
            throw new \\DomainException(self::MESSAGE_SECURITE);
        }

        return self::executerArgent($u, $dest, $pays, $pays, $montant, $cle, mb_substr($via, 0, 8));
    }

    /** Le mouvement d'argent d'un envoi entre comptes (après les contrôles) : une seule fois par clé. */
    private static function executerArgent(User $u, User $dest, string $de, string $vers, int $montant, string $cle, ?string $via): array
    {
''' + corps + '''    }

    /** Envoie des TRX'''

assert nouveau.count("\n    }\n\n    /** Envoie des TRX") == 1
nouveau = nouveau.replace("\n    }\n\n    /** Envoie des TRX", "\n    }\n" + ajout, 1)
p.write_text(nouveau, encoding='utf-8')
print('ok')
