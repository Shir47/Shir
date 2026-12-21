import type { Config } from 'tailwindcss'
import tailwindcssAnimate from 'tailwindcss-animate'

const config: Config = {
  darkMode: ['class'],
  content: ['./components/**/*.{js,ts,jsx,tsx}', './app/**/*.{ts,tsx}', './lib/**/*.{ts,tsx}'],
  prefix: '',
  theme: {
    container: { center: true, padding: { DEFAULT: '1.25rem', md: '2.5rem' } },
    screens: { sm: '660px', md: '760px', lg: '960px', xl: '1200px', '2xl': '1440px' },
    extend: {
      colors: {
        paper: 'var(--paper)',
        ink: 'var(--ink)',
        accent: { DEFAULT: 'var(--accent)', soft: 'var(--accent-soft)' },
        muted: 'var(--muted)',
        line: 'var(--line)',
        // kept for the shared ui components
        primary: '#16213F',
        secondary: '#050D28',
        lighted: '#EFEFEF',
        blue: { DEFAULT: '#2F4BFF', hover: '#2F4BFF' }
      },
      fontFamily: {
        display: ['"Bricolage Grotesque Variable"', 'system-ui', 'sans-serif'],
        sans: ['"Instrument Sans Variable"', 'system-ui', 'sans-serif']
      },
      transitionTimingFunction: { out: 'cubic-bezier(0.22, 1, 0.36, 1)' },
      keyframes: {
        'accordion-down': { from: { height: '0' }, to: { height: 'var(--radix-accordion-content-height)' } },
        'accordion-up': { from: { height: 'var(--radix-accordion-content-height)' }, to: { height: '0' } }
      },
      animation: {
        'accordion-down': 'accordion-down 0.3s cubic-bezier(0.22, 1, 0.36, 1)',
        'accordion-up': 'accordion-up 0.3s cubic-bezier(0.22, 1, 0.36, 1)'
      }
    }
  },
  plugins: [tailwindcssAnimate]
}

export default config
