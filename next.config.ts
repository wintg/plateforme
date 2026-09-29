import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  // Build autonome pour l'image Docker (voir Dockerfile)
  output: "standalone",
  poweredByHeader: false,
  async headers() {
    return [
      {
        // Toute l'application sauf les sites publiés (/p/...), qui ont leurs propres en-têtes
        source: "/((?!p/).*)",
        headers: [
          { key: "X-Frame-Options", value: "SAMEORIGIN" },
          { key: "X-Content-Type-Options", value: "nosniff" },
          { key: "Referrer-Policy", value: "strict-origin-when-cross-origin" },
          { key: "Permissions-Policy", value: "camera=(), microphone=(), geolocation=()" },
        ],
      },
    ];
  },
};

export default nextConfig;
