import forms from '@tailwindcss/forms';

/*
 * Gaya situs dibangun ke public/aset/css (lihat resources/aset/bangun.mjs).
 * Setelah menambah kelas baru di tampilan, jalankan: npm run aset
 */
const biru   = { 50: '#f0f3fa', 100: '#dfe6f4', 200: '#bccae6', 300: '#8ba2d0', 400: '#5674b4', 500: '#325399', 600: '#23479a', 700: '#1b3b83', 800: '#14306e', 900: '#0f2555', 950: '#0a193b' };
const netral = { 50: '#f5f6f8', 100: '#eaecf0', 200: '#d9dce3', 300: '#bcc1cc', 400: '#6b7280', 500: '#565d6b', 600: '#434956', 700: '#323742', 800: '#22262f', 900: '#15171c', 950: '#000000' };
const merah  = { 50: '#fdf1f3', 100: '#fadfe3', 200: '#f3bcc5', 300: '#e78a99', 400: '#d94f65', 500: '#c8102e', 600: '#b50e29', 700: '#900c22', 800: '#74101f', 900: '#560c17', 950: '#33060d' };
const hijau  = { 50: '#eef6f1', 100: '#d7eadf', 200: '#b0d5bf', 300: '#7db796', 400: '#4a946b', 500: '#2c7a50', 600: '#1f6841', 700: '#195435', 800: '#15432b', 900: '#103321', 950: '#081c12' };
const kuning = { 50: '#fdf8e6', 100: '#faefc4', 200: '#f0dc8c', 300: '#e2c24a', 400: '#cda41c', 500: '#a98410', 600: '#89690b', 700: '#6d530a', 800: '#56420b', 900: '#40310a', 950: '#241b05' };

/** @type {import('tailwindcss').Config} */
export default {
    content: ['./resources/views/**/*.blade.php', './app/**/*.php', './public/js/*.js'],
    // Kelas yang disusun dari variabel, sehingga tidak terbaca utuh di berkas.
    safelist: ['green', 'red'].flatMap((w) => [`bg-${w}-50`, `text-${w}-800`, `border-${w}-200`, `border-${w}-300`]),
    theme: {
        extend: {
            fontFamily: {
                sans: ['Archivo', 'Arial', 'sans-serif'],
                serif: ['Archivo', 'Arial', 'sans-serif'],
                mono: ['Archivo', 'Arial', 'sans-serif'],
            },
            colors: {
                brand: biru, blue: biru, indigo: biru, sky: biru, purple: biru, violet: biru,
                slate: netral, gray: netral,
                red: merah, rose: merah, pink: merah,
                green: hijau, emerald: hijau,
                amber: kuning, yellow: kuning, orange: kuning, emas: kuning,
            },
            // Sudut mengikuti --sudut* yang diisi panel admin (layouts.partials.gaya-sidebar); tanpa itu (situs publik, cetak) sudut kecil seperti biasa.
            borderRadius: {
                DEFAULT: 'var(--sudut-mini, .25rem)', md: 'var(--sudut-kecil, 3px)', lg: 'var(--sudut-kecil, 3px)',
                xl: 'var(--sudut, 3px)', '2xl': 'var(--sudut, 4px)', '3xl': 'var(--sudut, 4px)',
            },
            letterSpacing: { wide: '0', wider: '0', widest: '0' },
            boxShadow: { halus: 'none', sm: 'none', DEFAULT: 'none', md: 'none', lg: '0 6px 20px rgba(10, 25, 59, .14)', xl: '0 6px 20px rgba(10, 25, 59, .14)', '2xl': '0 10px 32px rgba(10, 25, 59, .2)' },
        },
    },
    plugins: [forms],
};
