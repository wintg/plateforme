import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Editor } from "@/components/editor/Editor";
import { availableModels, defaultModelId } from "@/lib/ai/models";
import { requireUser } from "@/lib/auth";
import { toPublicModel } from "@/lib/credits";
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

  const rawPrompt = typeof searchParams.prompt === "string" ? searchParams.prompt : null;
  // On ne relance la génération automatique que pour un projet vide
  const initialPrompt = rawPrompt && project.versions.length === 0 && project.messages.length === 0 ? rawPrompt : null;

  // Reprend le dernier modèle utilisé sur ce projet s'il est toujours disponible
  const models = availableModels();
  const lastModelId = [...project.messages].reverse().find((m) => m.modelId)?.modelId;
  const initialModelId = models.some((m) => m.id === lastModelId) ? lastModelId! : defaultModelId();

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
      models={models.map(toPublicModel)}
      defaultModelId={initialModelId}
      initialCredits={user.credits}
      publicUrl={`${env.sitesUrl}/p/${project.slug}`}
      initialPrompt={initialPrompt}
    />
  );
}
