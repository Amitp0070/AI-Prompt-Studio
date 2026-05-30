import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import colors from 'tailwindcss/colors';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Single source of truth for the accent colour. If we ever
                // want to re-brand, swap indigo for whatever palette here
                // and the whole app follows.
                brand: colors.indigo,
            },
            boxShadow: {
                // Subtle elevation tuned for cards on a slate-50 page bg.
                // Avoids the heavy default `shadow` look.
                'soft': '0 1px 2px 0 rgb(0 0 0 / 0.04), 0 1px 3px 0 rgb(0 0 0 / 0.06)',
                'soft-lg': '0 4px 6px -1px rgb(0 0 0 / 0.06), 0 2px 4px -2px rgb(0 0 0 / 0.06)',
            },
            borderRadius: {
                // rounded-xl is what cards use everywhere
                'xl': '0.875rem',
            },
        },
    },

    plugins: [forms],
};
