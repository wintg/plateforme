// Lecture centralisée des variables d'environnement

function num(name: string, fallback: number): number {
  const raw = process.env[name];
  const value = raw ? Number(raw) : NaN;
  return Number.isFinite(value) ? value : fallback;
}

export const env = {
  appUrl: (process.env.APP_URL ?? "http://localhost:3000").replace(/\/$/, ""),
  /** Domaine séparé pour servir les sites publiés (recommandé en prod). Par défaut : APP_URL. */
  sitesUrl: (process.env.SITES_URL ?? process.env.APP_URL ?? "http://localhost:3000").replace(/\/$/, ""),
  isProd: process.env.NODE_ENV === "production",

  anthropicApiKey: process.env.ANTHROPIC_API_KEY,
  openaiApiKey: process.env.OPENAI_API_KEY,
  geminiApiKey: process.env.GEMINI_API_KEY,

  /** Tchin : les comptes letou sont des comptes Tchin (connexion via tchin.tech/sso). */
  tchinUrl: (process.env.TCHIN_URL ?? "https://tchin.tech").replace(/\/$/, ""),
  /** Clé partagée avec Tchin (PARTNER_KEY côté Tchin). Ne quitte jamais le serveur. */
  tchinPartnerKey: process.env.TCHIN_PARTNER_KEY ?? "",

  cinetpayApiKey: process.env.CINETPAY_API_KEY,
  cinetpaySiteId: process.env.CINETPAY_SITE_ID,
  allowMockPayments: process.env.ALLOW_MOCK_PAYMENTS === "true",
  /** Modèle "démo" sans IA, pour tester en local sans clé API (ignoré en production) */
  aiMock: process.env.AI_MOCK === "true" && process.env.NODE_ENV !== "production",

  /** Lien WhatsApp public (ex : https://wa.me/228XXXXXXXX ou lien de chaîne). Bouton masqué si vide. */
  whatsappUrl: process.env.WHATSAPP_URL || null,

  /** Adresses e-mail des administrateurs (séparées par des virgules), en plus du rôle ADMIN en base */
  adminEmails: (process.env.ADMIN_EMAILS ?? "")
    .split(",")
    .map((e) => e.trim().toLowerCase())
    .filter(Boolean),

  /** Crédits offerts à l'inscription */
  signupBonusCredits: num("SIGNUP_BONUS_CREDITS", 300),
  /** Taux de conversion utilisé pour facturer les tokens (1 USD = X FCFA) */
  usdToXof: num("USD_TO_XOF", 600),
  /** Multiplicateur appliqué au coût API réel (couvre marge, frais de paiement, change) */
  creditMargin: num("CREDIT_MARGIN", 3),
};
