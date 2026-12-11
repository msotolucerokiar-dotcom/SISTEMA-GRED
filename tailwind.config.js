/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ['./src/Presentation/Views/**/*.php', './public/**/*.php'],
  safelist: ['manager-kpi--0', 'manager-kpi--1', 'manager-kpi--2', 'manager-kpi--3', 'manager-kpi--4'],
  theme: {
    extend: {
      colors: {
        ink: 'rgb(var(--ds-slate-900-rgb) / <alpha-value>)',
        institutional: {
          50: 'rgb(var(--ds-blue-50-rgb) / <alpha-value>)',
          100: 'rgb(var(--ds-blue-100-rgb) / <alpha-value>)',
          600: 'rgb(var(--ds-blue-700-rgb) / <alpha-value>)',
          700: 'rgb(var(--ds-blue-800-rgb) / <alpha-value>)',
          800: 'rgb(var(--ds-blue-900-rgb) / <alpha-value>)'
        },
        service: {
          50: 'rgb(var(--ds-teal-soft-rgb) / <alpha-value>)',
          600: 'rgb(var(--ds-teal-700-rgb) / <alpha-value>)',
          700: 'rgb(var(--ds-teal-800-rgb) / <alpha-value>)'
        },
        accent: {
          50: 'rgb(var(--ds-teal-soft-rgb) / <alpha-value>)',
          600: 'rgb(var(--ds-teal-700-rgb) / <alpha-value>)',
          700: 'rgb(var(--ds-teal-800-rgb) / <alpha-value>)'
        },
        paper: 'rgb(var(--ds-slate-100-rgb) / <alpha-value>)'
      },
      fontFamily: { sans: ['var(--ds-font-body)', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
      boxShadow: { card: 'var(--ds-shadow-card)' }
    }
  },
  plugins: []
};
