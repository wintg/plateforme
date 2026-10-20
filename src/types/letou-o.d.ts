// Le « o » animé du kit letou (public/kit/letou-o.js), un composant web.
import "react";

declare module "react" {
  namespace JSX {
    interface IntrinsicElements {
      "letou-o": React.DetailedHTMLProps<React.HTMLAttributes<HTMLElement>, HTMLElement> & {
        etat?: string;
        size?: string;
        niveau?: string;
        paused?: string;
      };
    }
  }
}
