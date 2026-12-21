import FAQ from '@/components/FAQ'
import Contact from '@/components/contact'
import Hero from '@/components/hero'
import Marquee from '@/components/marquee'
import Services from '@/components/services'
import Work from '@/components/work'

export default function Home() {
  return (
    <main id='top'>
      <Hero />
      <Marquee />
      <Services />
      <Work />
      <FAQ />
      <Contact />
    </main>
  )
}
