// Helpers de formatage utilisables côté serveur ET navigateur

export function formatXof(amount: number) {
  return `${new Intl.NumberFormat("fr-FR").format(amount)} FCFA`;
}

export function formatCredits(amount: number) {
  return new Intl.NumberFormat("fr-FR").format(amount);
}

export function formatDate(date: Date | string) {
  return new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeStyle: "short" }).format(
    new Date(date),
  );
}
