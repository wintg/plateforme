/* Config Tailwind v3 pour COMPILER un CSS statique (remplace le CDN cdn.tailwindcss.com).
   Thème identique à celui du CDN dans base.blade.php → rendu inchangé. */
module.exports = {
    content: [
        './resources/views/**/*.blade.php',
        './app/**/*.php',
        './config/*.php',
        './routes/*.php',
    ],
    safelist: [
        // filet de sécurité pour les classes composées dynamiquement en PHP
        { pattern: /(bg|text|border|ring|from|via|to|divide|placeholder|fill|stroke)-(ink|coal|brand-(50|100|200|300|500))/, variants: ['hover', 'focus', 'group-hover', 'sm', 'md', 'lg'] },
    ],
    theme: {
        extend: {
            colors: {
                brand: {
                    50:  '#FDF6EC',
                    100: '#FBEAD0',
                    200: '#F7BF67',
                    300: '#F2A949',
                    500: '#E17A21',
                },
                ink:  '#161616',
                coal: '#0E0E0E',
            },
            fontFamily: {
                // Le nom porte une espace : il doit rester quote dans le CSS
                // produit, sinon la declaration est invalide et ignoree.
                sans:    ["'Slabo 27px'", 'ui-serif', 'Georgia', 'serif'],
                display: ["'Slabo 27px'", 'ui-serif', 'serif'],
                // La taille optique pour le petit texte. Appliquee
                // automatiquement par tw3.css ; `font-petit` reste disponible
                // pour forcer le cas par cas.
                petit:   ["'Slabo 13px'", 'ui-serif', 'Georgia', 'serif'],
            },
            borderRadius: { '4xl': '2rem' },
            boxShadow: {
                card: '0 14px 38px -18px rgba(20,20,20,.22)',
                soft: '0 2px 12px -6px rgba(20,20,20,.16)',
                warm: '0 20px 48px -22px rgba(120,60,12,.32), 0 6px 16px -10px rgba(20,20,20,.10)',
            },
        },
    },
};
