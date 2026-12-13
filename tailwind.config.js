import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './app/View/Components/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                // Palet brand INKA — merah korporat diredam saturasinya agar nyaman dibaca (kontras 6.15:1 untuk teks putih).
                primary: {
                    DEFAULT: '#be1e2d',
                    hover: '#991522',
                    accent: '#d62839',
                    soft: '#fdf2f3',
                },
                ink: '#1f2430',
                muted: '#5f6673',
                line: '#e5e7eb',
                surface: '#f5f6f8',
                paper: '#ffffff',
                navy: '#16213a',
                info: '#3b5bdb',
                'info-soft': '#eef2ff',
                success: '#226047',
                'success-soft': '#edf6f0',
                warning: '#795419',
                'warning-soft': '#f6efe3',
            },
            fontFamily: {
                sans: ['"IBM Plex Sans"', 'ui-sans-serif', 'system-ui', 'Arial', 'sans-serif'],
            },
            maxWidth: {
                content: '1240px',
            },
            borderRadius: {
                card: '10px',
            },
        },
    },
    plugins: [forms, typography],
};
