import type { Config } from 'tailwindcss'
import tailwindcssAnimate from 'tailwindcss-animate'

const config: Config = {
  darkMode: ['class'],
  content: [
    './pages/**/*.{js,ts,jsx,tsx}',
    './components/**/*.{js,ts,jsx,tsx}',
    './app/**/*.{ts,tsx}',
    './src/**/*.{ts,tsx}'
  ],
  prefix: '',
  theme: {
    container: {
      center: true,
      padding: {
        DEFAULT: '1.25rem',
        md: '2rem'
      }
    },
    screens: {
      sm: '660px',
      md: '760px',
      lg: '960px',
      xl: '1200px'
    },
    extend: {
      fontFamily: {
        sans: ['var(--font-sans)', 'system-ui', 'sans-serif']
      },
      colors: {
        // Brand palette
        ink: '#0F1B3D', // headings, dark surfaces
        steel: '#47536E', // body text on light surfaces
        mist: '#F3F6FC', // tinted section surface
        line: '#DCE3F1', // hairlines and borders
        haze: '#B9C5E6', // secondary text on ink
        blue: {
          DEFAULT: '#2F5BEA',
          hover: '#2449C7'
        },
        // Kept for existing shadcn primitives
        primary: '#16213F',
        secondary: '#050D28',
        lighted: '#EFEFEF'
      },
      transitionTimingFunction: {
        out: 'cubic-bezier(0.23, 1, 0.32, 1)'
      },
      keyframes: {
        'accordion-down': {
          from: { height: '0' },
          to: { height: 'var(--radix-accordion-content-height)' }
        },
        'accordion-up': {
          from: { height: 'var(--radix-accordion-content-height)' },
          to: { height: '0' }
        },
        marquee: {
          from: { transform: 'translateX(0)' },
          to: { transform: 'translateX(-50%)' }
        }
      },
      animation: {
        'accordion-down': 'accordion-down 0.2s ease-out',
        'accordion-up': 'accordion-up 0.2s ease-out',
        marquee: 'marquee 40s linear infinite'
      }
    }
  },
  plugins: [tailwindcssAnimate]
}

export default config
