"use client";

import hljs from "highlight.js/lib/core";
import css from "highlight.js/lib/languages/css";
import javascript from "highlight.js/lib/languages/javascript";
import xml from "highlight.js/lib/languages/xml";
import { forwardRef, useDeferredValue, useMemo, useState } from "react";

// Seulement les langages utiles (HTML + CSS et JS intégrés) pour garder un bundle léger
hljs.registerLanguage("xml", xml);
hljs.registerLanguage("css", css);
hljs.registerLanguage("javascript", javascript);

type Props = { code: string; placeholder?: string; streaming?: boolean };

/** Code HTML coloré, avec numéros de ligne et bouton Copier. */
export const CodeView = forwardRef<HTMLDivElement, Props>(function CodeView({ code, placeholder, streaming }, ref) {
  // Pendant le streaming, React peut sauter des rendus intermédiaires : la coloration reste fluide
  const deferred = useDeferredValue(code);
  const [copied, setCopied] = useState(false);

  const { html, lines } = useMemo(() => {
    if (!deferred) return { html: "", lines: 0 };
    // highlight.js échappe le code : le résultat est sûr à injecter
    const result = hljs.highlight(deferred, { language: "xml", ignoreIllegals: true });
    return { html: result.value, lines: deferred.split("\n").length };
  }, [deferred]);

  async function copy() {
    try {
      await navigator.clipboard.writeText(code);
      setCopied(true);
      setTimeout(() => setCopied(false), 2000);
    } catch {
      /* presse-papiers indisponible */
    }
  }

  return (
    <div className="relative h-full overflow-hidden rounded-xl bg-[#161616] ring-1 ring-black/40">
      {code && !streaming && (
        <button
          type="button"
          onClick={copy}
          className="absolute right-3 top-3 z-10 rounded-full bg-white/10 px-3 py-1 text-xs text-white/80 backdrop-blur transition-colors hover:bg-white/20"
        >
          {copied ? "Copié ✓" : "Copier le code"}
        </button>
      )}
      <div ref={ref} className="h-full overflow-auto">
        {code ? (
          <div className="flex min-w-max font-mono text-[0.78rem] leading-[1.6]">
            <div aria-hidden className="sticky left-0 select-none bg-[#161616] py-4 pl-4 pr-3 text-right text-white/25">
              {Array.from({ length: lines }, (_, i) => (
                <div key={i}>{i + 1}</div>
              ))}
            </div>
            <pre className="hljs-letou py-4 pr-6">
              <code dangerouslySetInnerHTML={{ __html: html }} />
              {streaming && <span className="ml-0.5 inline-block h-4 w-2 translate-y-0.5 animate-pulse bg-brand-300" />}
            </pre>
          </div>
        ) : (
          <p className="p-4 font-mono text-[0.78rem] text-white/40">{placeholder}</p>
        )}
      </div>
    </div>
  );
});
