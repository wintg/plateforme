import { randomBytes } from "node:crypto";

export function slugify(input: string) {
  return (
    input
      .normalize("NFD")
      .replace(/[̀-ͯ]/g, "")
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, "-")
      .slice(0, 40)
      .replace(/^-+|-+$/g, "") || "site"
  );
}

/** Slug public unique : "mon-resto-a1b2c3" */
export function publicSlug(name: string) {
  return `${slugify(name)}-${randomBytes(3).toString("hex")}`;
}
