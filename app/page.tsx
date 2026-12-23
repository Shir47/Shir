import FAQ from '@/components/FAQ'
import Contact from '@/components/contact'
import Hero from '@/components/hero'
import Services from '@/components/services'
import Tech from '@/components/tech'
import Work from '@/components/work'

export default function Home() {
  return (
    <main id='main'>
      <Hero />
      <Services />
      <Tech />
      <Work />
      <FAQ />
      <Contact />
    </main>
  )
}
