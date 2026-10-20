import Link from "next/link";
import { BoutonConnexion } from "./Connexion";
import { Logo } from "./Entete";
import { IconeWhatsApp } from "./Icone";

/** Le pied de page : le ruban du motif de Wintg, puis la marque, les liens et « Propulsé par Wintg ». */
export function PiedDePage({ connecte, whatsappUrl }: { connecte: boolean; whatsappUrl: string | null }) {
  return (
    <footer className="lt-pied">
      <div className="lt-ruban" aria-hidden="true" />
      <div className="lt-conteneur">
        <div className="lt-pied-grille">
          <div className="lt-pied-marque">
            <Logo sombre />
            <p>Décris ton activité, letou crée ton site. Les paiements Mobile Money sont déjà branchés.</p>
            {whatsappUrl && (
              <div className="lt-reseaux">
                <a href={whatsappUrl} target="_blank" rel="noopener" aria-label="La chaîne WhatsApp de letou">
                  <IconeWhatsApp />
                </a>
              </div>
            )}
          </div>
          <div>
            <h3>Produit</h3>
            <ul>
              <li><Link href="/#exemples">Solutions</Link></li>
              <li><Link href="/#paiements">Paiements Tchin</Link></li>
              <li><Link href="/#tarifs">Tarifs</Link></li>
              <li>
                {connecte ? (
                  <Link href="/tableau-de-bord">Mes sites</Link>
                ) : (
                  <BoutonConnexion>Connexion / Inscription</BoutonConnexion>
                )}
              </li>
            </ul>
          </div>
          <div>
            <h3>Ressources</h3>
            <ul>
              <li><Link href="/#comment">Comment ça marche</Link></li>
              <li><Link href="/#questions">Questions fréquentes</Link></li>
              <li><Link href="/#communaute">Communauté</Link></li>
            </ul>
          </div>
          <div>
            <h3>Wintg</h3>
            <ul>
              <li><a href="https://wintg.group" target="_blank" rel="noopener">wintg.group</a></li>
              <li><a href="https://tchin.tech" target="_blank" rel="noopener">Tchin</a></li>
              <li><a href="mailto:contact@wintg.group">contact@wintg.group</a></li>
              <li><a href="tel:+22873384990">+228 73 38 49 90</a></li>
            </ul>
          </div>
        </div>
        <div className="lt-pied-bas">
          <p>© {new Date().getFullYear()} letou, une solution Wintg · Lomé - Togo</p>
          <a href="https://wintg.group" target="_blank" rel="noopener" aria-label="Propulsé par Wintg">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src="/kit/wintg_propulse_par_blanc.svg" alt="Propulsé par Wintg" width={158} height={32} />
          </a>
        </div>
      </div>
    </footer>
  );
}
