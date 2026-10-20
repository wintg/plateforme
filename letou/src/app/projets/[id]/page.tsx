import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Editor } from "@/components/editor/Editor";
import { offresPubliques } from "@/lib/ai/offres";
import { requireUser } from "@/lib/auth";
import { db } from "@/lib/db";
import { env } from "@/lib/env";

export const metadata: Metadata = { title: "Éditeur" };

export default async function ProjectPage(props: PageProps<"/projets/[id]">) {
  const user = await requireUser();
  const { id } = await props.params;
  const searchParams = await props.searchParams;

  const project = await db.project.findFirst({
    where: { id, userId: user.id },
    include: {
      messages: { orderBy: { createdAt: "asc" }, take: 200 },
      versions: { orderBy: { number: "desc" }, select: { number: true, prompt: true } },
    },
  });
  if (!project) notFound();

  // On ne lance la génération automatique que pour un projet vide
  const autoStart = searchParams.demarrer === "1" && project.versions.length === 0 && project.messages.length === 0;

  // Reprend le dernier modèle utilisé sur ce projet s'il est toujours disponible
  // Les offres letou ; on reprend la dernière utilisée sur ce projet si elle est toujours proposée
  const models = await offresPubliques();
  const lastModelId = [...project.messages].reverse().find((m) => m.modelId)?.modelId;
  const initialModelId = models.some((m) => m.id === lastModelId) ? lastModelId! : (models[0]?.id ?? null);

  return (
    <Editor
      project={{ id: project.id, name: project.name, published: project.published, currentHtml: project.currentHtml }}
      initialMessages={project.messages.map((m) => ({
        id: m.id,
        role: m.role,
        content: m.content,
        creditsUsed: m.creditsUsed,
      }))}
      initialVersions={project.versions}
      models={models}
      defaultModelId={initialModelId}
      initialCredits={user.credits}
      publicUrl={`${env.sitesUrl}/p/${project.slug}`}
      autoStart={autoStart}
    />
  );
}
