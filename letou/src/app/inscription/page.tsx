import { redirect } from "next/navigation";

// Se connecter et créer un compte, c'est le même geste : tout passe par le compte Tchin.
export default function RegisterPage() {
  redirect("/connexion");
}
