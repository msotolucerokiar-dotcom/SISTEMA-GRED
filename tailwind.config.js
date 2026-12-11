/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ['./src/Presentation/Views/**/*.php', './public/**/*.php'],
  safelist: ['manager-kpi--0', 'manager-kpi--1', 'manager-kpi--2', 'manager-kpi--3', 'manager-kpi--4'],
  theme: {
    extend: {
      colors: {
        ink: '#123B70',
        institutional: { 50: '#EAF1FC', 100: '#D7E4F8', 600: '#1D5BBF', 700: '#123B70', 800: '#0D2D56' },
        service: { 50: '#E6F4F1', 600: '#0F766E', 700: '#115E59' },
        accent: { 50: '#E6F4F1', 600: '#0F766E', 700: '#115E59' },
        paper: '#F5F7FB'
      },
      fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
      boxShadow: { card: '0 12px 34px rgba(29, 55, 92, 0.07)' }
    }
  },
  plugins: []
};
