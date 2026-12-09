import colors from 'tailwindcss/colors'

const HUES = ['blue', 'emerald', 'amber', 'orange', 'rose', 'red', 'green', 'purple', 'yellow', 'teal']

/** '#2563eb' → '37 99 235' (format attendu par rgb(… / <alpha-value>)). */
const triplet = (hex) => {
  const n = parseInt(hex.slice(1), 16)
  return `${(n >> 16) & 255} ${(n >> 8) & 255} ${n & 255}`
}

/**
 * Teintes Tailwind pilotées par le thème : la valeur claire de Tailwind sert de repli,
 * le thème sombre redéfinit --{teinte}-{nuance} en triplet RGB (assets/main.css).
 * Le triplet permet aussi les modificateurs d'opacité (bg-blue-50/40).
 */
const themedHue = (hue) =>
  Object.fromEntries(
    Object.entries(colors[hue]).map(([shade, hex]) => [shade, `rgb(var(--${hue}-${shade}, ${triplet(hex)}) / <alpha-value>)`]),
  )

/** @type {import('tailwindcss').Config} */
export default {
  content: ['./index.html', './src/**/*.{vue,js,ts,jsx,tsx}'],
  theme: {
    extend: {
      colors: {
        ...Object.fromEntries(HUES.map((hue) => [hue, themedHue(hue)])),
        white: 'rgb(var(--surface) / <alpha-value>)',
        gray: Object.fromEntries([50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950].map((n) => [n, `rgb(var(--gray-${n}) / <alpha-value>)`])),
        indigo: Object.fromEntries([50, 100, 200, 300, 400, 500, 600, 700, 800, 900].map((n) => [n, `rgb(var(--accent-${n}) / <alpha-value>)`])),
      },
      fontFamily: {
        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
      },
    },
  },
  plugins: [require('@tailwindcss/forms')],
}
