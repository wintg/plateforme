import type { Country } from "@prisma/client";

export const COUNTRIES: Record<Country, { name: string; flag: string; dialCode: string }> = {
  TG: { name: "Togo", flag: "🇹🇬", dialCode: "+228" },
  BJ: { name: "Bénin", flag: "🇧🇯", dialCode: "+229" },
  BF: { name: "Burkina Faso", flag: "🇧🇫", dialCode: "+226" },
  SN: { name: "Sénégal", flag: "🇸🇳", dialCode: "+221" },
  CI: { name: "Côte d'Ivoire", flag: "🇨🇮", dialCode: "+225" },
};

export const COUNTRY_CODES = Object.keys(COUNTRIES) as Country[];
