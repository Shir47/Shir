import { ArrowDownRight, Download } from 'lucide-react'
import Social from '@/components/social'
import Photo from '@/components/photo'
import AnimatedCounter from '@/lib/animatedCounter'

const letters = (word: string, start: number) =>
  word.split('').map((letter, i) => (
    <span key={i} style={{ animationDelay: `${(start + i) * 60}ms` }}>
      {letter}
    </span>
  ))

const stats = [
  { to: 5, suffix: '', label: 'Years in front-end' },
  { to: 50, suffix: '+', label: 'Projects completed' },
  { to: 25, suffix: '', label: 'Satisfied clients' }
]

const Hero = () => {
  return (
    <section className='overflow-hidden pt-28 xl:pt-36'>
      <div className='container'>
        <p className='eyebrow'>Front-end developer &amp; UI/UX designer</p>

        <h1 className='display mt-4 text-[clamp(5.5rem,21vw,17rem)]' aria-label='Shir Ali'>
          <span className='rise' aria-hidden>
            {letters('Shir', 0)}
          </span>{' '}
          <span className='rise text-accent' aria-hidden>
            {letters('Ali', 4)}
          </span>
        </h1>

        <div className='mt-8 grid gap-12 lg:mt-6 lg:grid-cols-12 lg:gap-8'>
          <div className='lg:col-span-6 lg:pt-6'>
            <p className='max-w-xl text-xl leading-relaxed md:text-2xl md:leading-relaxed'>
              I turn ideas into clean, intuitive websites and web apps, from the first sketch to the
              last line of code.
            </p>
            <p className='mt-5 max-w-xl leading-relaxed text-muted'>
              Solo on a full-stack build or inside a team, I bring concepts to life with clear
              communication, steady project management and a constant appetite for new tools.
            </p>

            <div className='mt-10 flex flex-wrap items-center gap-4'>
              <a
                href='#contact'
                className='group inline-flex h-14 items-center gap-3 rounded-full bg-accent pl-7 pr-5 font-semibold text-white transition-colors duration-300 ease-out hover:bg-ink'
              >
                Start a project
                <ArrowDownRight className='size-5 transition-transform duration-300 ease-out group-hover:translate-x-0.5 group-hover:translate-y-0.5' />
              </a>
              <a
                href='https://drive.google.com/file/d/1Ygeb5ttgLA0mGIiFn7rG2mldDVny0khT/view?usp=drive_link'
                target='_blank'
                rel='noopener noreferrer'
                className='inline-flex h-14 items-center gap-3 rounded-full border border-ink px-7 font-semibold transition-colors duration-300 ease-out hover:bg-ink hover:text-paper'
              >
                Download CV
                <Download className='size-4' />
              </a>
              <Social />
            </div>
          </div>

          <div className='lg:col-span-6 lg:-mt-20 xl:-mt-32'>
            <Photo />
          </div>
        </div>

        <dl className='mt-16 grid grid-cols-3 border-t border-ink xl:mt-24'>
          {stats.map(stat => (
            <div key={stat.label} className='border-line py-6 pr-4 [&:not(:first-child)]:border-l [&:not(:first-child)]:pl-4 md:py-8 md:[&:not(:first-child)]:pl-8'>
              <dd className='display text-5xl md:text-7xl'>
                <AnimatedCounter from={0} to={stat.to} />
                {stat.suffix}
              </dd>
              <dt className='mt-2 text-sm text-muted md:text-base'>{stat.label}</dt>
            </div>
          ))}
        </dl>
      </div>
    </section>
  )
}

export default Hero
