import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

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
                display: ['"Playfair Display"', ...defaultTheme.fontFamily.serif],
            },
            colors: {
                brand: {
                    50: '#fdf6f0',
                    100: '#f9e8dc',
                    200: '#f2cfba',
                    300: '#e6ab8c',
                    400: '#d67e59',
                    500: '#c25c38',
                    600: '#a84a2c',
                    700: '#883a27',
                    800: '#6d3024',
                    900: '#592a21',
                    950: '#30140e',
                },
            },
        },
    },

    plugins: [forms],
};
