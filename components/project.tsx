import Image from 'next/image'
import { ArrowUpRight } from 'lucide-react'
import { projectsData } from '@/lib/data'
import Reveal from '@/components/reveal'

type ProjectProps = (typeof projectsData)[number] & { index: number }

export const Project = ({ title, image, category, description, link, index }: ProjectProps) => {
  const flip = index % 2 === 1
  return (
    <Reveal className='group grid items-center gap-8 border-t border-ink py-10 lg:grid-cols-12 lg:gap-10 lg:py-16'>
      <div className={`lg:col-span-5 ${flip ? 'lg:order-2 lg:col-start-8' : ''}`}>
        <p className='flex items-center gap-4 text-sm font-semibold'>
          <span className='text-accent'>0{index + 1}</span>
          <span className='h-px w-10 bg-ink' />
          <span className='uppercase tracking-[0.18em] text-muted'>{category}</span>
        </p>
        <h3 className='display mt-6 text-5xl md:text-7xl'>{title}</h3>
        <p className='mt-6 max-w-md leading-relaxed text-muted'>{description}</p>
        <a
          href={link}
          target='_blank'
          rel='noopener noreferrer'
          className='mt-8 inline-flex h-12 items-center gap-2 border-b border-ink font-semibold transition-colors duration-300 ease-out hover:border-accent hover:text-accent'
        >
          Visit the site
          <ArrowUpRight className='size-5 transition-transform duration-300 ease-out group-hover:-translate-y-0.5 group-hover:translate-x-0.5' />
        </a>
      </div>

      <a
        href={link}
        target='_blank'
        rel='noopener noreferrer'
        aria-label={`Visit ${title}`}
        className={`relative block aspect-[16/11] overflow-hidden rounded-3xl border border-line bg-white lg:col-span-7 ${flip ? 'lg:order-1 lg:col-start-1' : ''}`}
      >
        <Image
          src={image}
          fill
          sizes='(min-width: 960px) 58vw, 100vw'
          alt={`${title} screenshot`}
          className='object-cover object-top transition-transform duration-700 ease-out group-hover:scale-[1.04]'
        />
      </a>
    </Reveal>
  )
}
