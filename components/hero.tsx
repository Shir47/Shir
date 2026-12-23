import { Download } from 'lucide-react'
import Social from '@/components/social'
import Photo from '@/components/photo'

const Hero = () => {
  return (
    <section id='top' className='pb-16 pt-28 lg:pb-24 lg:pt-36'>
      <div className='container grid items-center gap-12 lg:grid-cols-[minmax(0,1fr)_minmax(0,0.85fr)] lg:gap-16'>
        {/* Text */}
        <div>
          <h1 className='text-5xl font-bold leading-[1.05] tracking-tight sm:text-6xl xl:text-7xl'>
            Shir Ali
          </h1>
          <p className='mt-4 text-xl font-medium text-ink sm:text-2xl'>
            Front-end and WordPress developer
          </p>
          <p className='mt-6 max-w-[60ch] text-base sm:text-lg'>
            I’m a developer with a passion for creating clean, intuitive web
            applications. I love turning ideas into real, functional solutions
            using creativity and technology. I’m always eager to learn new
            tools and skills. Whether working on solo full-stack projects or
            collaborating with teams, I thrive in bringing concepts to life
            through effective communication, project management, and teamwork.
          </p>
          <div className='mt-9 flex flex-wrap items-center gap-4'>
            <a href='#contact' className='btn btn-primary'>
              Get in Touch
            </a>
            <a
              href='https://drive.google.com/file/d/1Ygeb5ttgLA0mGIiFn7rG2mldDVny0khT/view?usp=drive_link'
              target='_blank'
              rel='noopener noreferrer'
              className='btn btn-outline'
            >
              Download CV
              <Download aria-hidden='true' className='size-4' />
            </a>
            <Social />
          </div>
        </div>

        {/* Photo */}
        <div className='flex justify-center lg:justify-end'>
          <Photo />
        </div>
      </div>
    </section>
  )
}

export default Hero
