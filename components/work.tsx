import Image from 'next/image'
import { ArrowUpRight } from 'lucide-react'
import { projectsData } from '@/lib/data'
import { cn } from '@/lib/utils'

const Work = () => {
  return (
    <section id='work' className='py-20 lg:py-28'>
      <div className='container'>
        <div className='max-w-2xl'>
          <h2 className='section-title'>Recent Projects</h2>
          <p className='mt-4 text-base sm:text-lg'>
            Explore some of my most recent and impactful work, designed to
            create lasting impressions.
          </p>
        </div>

        <ul className='mt-14 space-y-16 lg:mt-20 lg:space-y-24'>
          {projectsData.map((project, i) => (
            <li
              key={project.id}
              className='grid items-center gap-8 lg:grid-cols-2 lg:gap-16'
            >
              <a
                href={project.link}
                target='_blank'
                rel='noopener noreferrer'
                tabIndex={-1}
                aria-hidden='true'
                className={cn(
                  'group relative block aspect-[16/10] overflow-hidden rounded-2xl border border-line bg-mist',
                  i % 2 === 1 && 'lg:order-last'
                )}
              >
                <Image
                  src={project.image}
                  alt=''
                  fill
                  sizes='(min-width: 960px) 560px, 100vw'
                  className='object-cover object-top transition-transform duration-500 ease-out group-hover:scale-[1.03] motion-reduce:transition-none'
                />
              </a>

              <div>
                <h3 className='text-2xl font-semibold sm:text-3xl'>
                  {project.title}
                </h3>
                <p className='mt-2 text-sm font-semibold text-blue'>
                  {project.category}
                </p>
                <p className='mt-4 max-w-[58ch]'>{project.description}</p>
                <a
                  href={project.link}
                  target='_blank'
                  rel='noopener noreferrer'
                  className='group mt-6 inline-flex items-center gap-1.5 font-semibold text-ink underline decoration-line decoration-2 underline-offset-[6px] transition-colors duration-200 hover:decoration-blue'
                >
                  Visit {project.title}
                  <ArrowUpRight
                    aria-hidden='true'
                    className='size-4 transition-transform duration-200 ease-out group-hover:-translate-y-0.5 group-hover:translate-x-0.5 motion-reduce:transition-none'
                  />
                  <span className='sr-only'>(opens in a new tab)</span>
                </a>
              </div>
            </li>
          ))}
        </ul>
      </div>
    </section>
  )
}

export default Work
