/** @type {import('tailwindcss').Config} */
import defaultTheme from 'tailwindcss/defaultTheme';

const themeColor = (name) => `rgb(var(--${name}) / <alpha-value>)`;

export default {
    darkMode: 'class',
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/**/*.php',
    ],
    theme: {
        extend: {
            backgroundColor: {
                white: themeColor('surface'),
            },
            colors: {
                brand: {
                    50: themeColor('brand-50'),
                    100: themeColor('brand-100'),
                    200: themeColor('brand-200'),
                    300: themeColor('brand-300'),
                    400: themeColor('brand-400'),
                    500: themeColor('brand-500'),
                    600: themeColor('brand-600'),
                    700: themeColor('brand-700'),
                    800: themeColor('brand-800'),
                    900: themeColor('brand-900'),
                },
                shell: 'var(--shell)',
                auth: 'var(--auth)',
                ink: {
                    900: 'var(--ink-900)',
                    800: 'var(--ink-800)',
                    700: 'var(--ink-700)',
                    600: 'var(--ink-600)',
                    500: 'var(--ink-500)',
                    400: 'var(--ink-400)',
                    300: 'var(--ink-300)',
                },
                line: {
                    DEFAULT: 'var(--line)',
                    soft: 'var(--line-soft)',
                    strong: 'var(--line-strong)',
                },
                amber: {
                    50: themeColor('amber-50'),
                    100: themeColor('amber-100'),
                    300: themeColor('amber-300'),
                    500: themeColor('amber-500'),
                    700: themeColor('amber-700'),
                },
                danger: {
                    50: themeColor('danger-50'),
                    100: themeColor('danger-100'),
                    200: themeColor('danger-200'),
                    500: themeColor('danger-500'),
                    600: themeColor('danger-600'),
                    700: themeColor('danger-700'),
                },
                info: {
                    50: themeColor('info-50'),
                    100: themeColor('info-100'),
                    500: themeColor('info-500'),
                    600: themeColor('info-600'),
                },
                donut: {
                    image: '#9A5F5F',
                    video: '#D2BA94',
                    text: '#8CAF9B',
                },
            },
            fontFamily: {
                sans: ['Tajawal', 'Inter', ...defaultTheme.fontFamily.sans],
                num: ['Inter', 'Tajawal', ...defaultTheme.fontFamily.sans],
            },
            fontSize: {
                '2xs': ['10px', '14px'],
                xs: ['12px', '18px'],
                sm: ['14px', '20px'],
                base: ['16px', '24px'],
                md: ['18px', '26px'],
                lg: ['20px', '28px'],
                xl: ['22px', '30px'],
                '2xl': ['24px', '32px'],
                '3xl': ['28px', '36px'],
                '4xl': ['32px', '40px'],
                '5xl': ['48px', '56px'],
            },
            borderRadius: {
                card: '20px',
                shelf: '15px',
                field: '10px',
            },
            boxShadow: {
                card: '0 4px 4px rgba(0, 0, 0, 0.05)',
                pop: '0 24px 70px -24px rgba(0, 0, 0, 0.25)',
                nav: '0 10px 30px -18px rgba(3, 116, 50, 0.45)',
            },
            backgroundImage: {
                'brand-sheen': 'linear-gradient(180deg, #FFFFFF 0%, #F3F9F5 100%)',
                'brand-deep': 'linear-gradient(135deg, #02602A 0%, #037432 55%, #22A870 100%)',
                'mint-fade': 'linear-gradient(180deg, rgba(234,242,237,0) 0%, rgba(234,242,237,0.9) 100%)',
            },
            keyframes: {
                'fade-up': {
                    '0%': { opacity: '0', transform: 'translateY(8px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                'fade-in': {
                    '0%': { opacity: '0' },
                    '100%': { opacity: '1' },
                },
                'slide-in': {
                    '0%': { opacity: '0', transform: 'translateY(10px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                shimmer: {
                    '0%': { backgroundPosition: '-500px 0' },
                    '100%': { backgroundPosition: '500px 0' },
                },
            },
            animation: {
                'fade-up': 'fade-up 240ms ease-out both',
                'fade-in': 'fade-in 200ms ease-out both',
                'slide-in': 'slide-in 240ms ease-out both',
                shimmer: 'shimmer 1.4s linear infinite',
            },
        },
    },
    plugins: [],
};
