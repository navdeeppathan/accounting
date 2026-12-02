/** @type {import('tailwindcss').Config} */
export default {
    content: [
        "./resources/**/*.blade.php",
        "./resources/**/*.js",
        "./app/**/*.php",
    ],
    theme: {
        extend: {
            colors: {
                ledger: {
                    navy: '#0F2942',
                    'navy-dark': '#091B2E',
                    'navy-light': '#163B5E',
                    cobalt: '#1D4ED8',
                    'cobalt-hover': '#1E40AF',
                    teal: '#0D9488',
                    canvas: '#F8FAFC',
                },
            },
            fontFamily: {
                sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace'],
            },
        },
    },
    plugins: [],
};
