import type { Metadata } from "next";
import Link from "next/link";
import { AppHeader } from "@/components/AppHeader";
import { DeleteProjectButton } from "@/components/dashboard/DeleteProjectButton";
import { NewProjectForm } from "@/components/dashboard/NewProjectForm";
import { requireUser } from "@/lib/auth";
import { db } from "@/lib/db";
import { formatDate } from "@/lib/format";

export const metadata: Metadata = { title: "Mes sites" };

export default async function DashboardPage() {
  const user = await requireUser();
  const projects = await db.project.findMany({
    where: { userId: user.id },
    orderBy: { updatedAt: "desc" },
    select: {
      id: true,
      name: true,
      published: true,
      updatedAt: true,
      _count: { select: { versions: true } },
    },
  });

  return (
    <>
      <AppHeader user={user} />
      <main className="mx-auto max-w-6xl px-4 py-8">
        <h1 className="text-2xl font-extrabold tracking-tight sm:text-3xl">
          Salut {user.name.split(" ")[0]} 👋
        </h1>
        <p className="mt-1 text-stone-600">Décris ton idée, on s&apos;occupe du reste.</p>

        <div className="mt-6">
          <NewProjectForm />
        </div>

        <h2 className="mt-10 text-lg font-bold">Mes sites ({projects.length})</h2>
        {projects.length === 0 ? (
          <p className="mt-3 rounded-2xl border border-dashed border-stone-300 p-8 text-center text-stone-500">
            Tu n&apos;as pas encore de site. Lance-toi avec le formulaire ci-dessus !
          </p>
        ) : (
          <ul className="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {projects.map((p) => (
              <li key={p.id} className="card flex flex-col p-5 transition hover:shadow-md">
                <div className="flex items-start justify-between gap-2">
                  <Link href={`/projets/${p.id}`} className="font-bold hover:text-brand-700">
                    {p.name}
                  </Link>
                  <span
                    className={`shrink-0 rounded-full px-2 py-0.5 text-xs font-semibold ${
                      p.published ? "bg-emerald-50 text-emerald-700" : "bg-stone-100 text-stone-500"
                    }`}
                  >
                    {p.published ? "En ligne" : "Brouillon"}
                  </span>
                </div>
                <p className="mt-1 text-xs text-stone-500">
                  {p._count.versions} version{p._count.versions > 1 ? "s" : ""} · modifié le {formatDate(p.updatedAt)}
                </p>
                <div className="mt-4 flex items-center justify-between">
                  <Link href={`/projets/${p.id}`} className="btn btn-ghost py-1.5">
                    Ouvrir l&apos;éditeur
                  </Link>
                  <DeleteProjectButton id={p.id} name={p.name} />
                </div>
              </li>
            ))}
          </ul>
        )}
      </main>
    </>
  );
}
