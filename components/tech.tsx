import Image from 'next/image'
import { tech } from '@/lib/data'

const Tech = () => {
  return (
    <section aria-labelledby='tech-title' className='border-b border-line py-10'>
      <h2 id='tech-title' className='sr-only'>
        Tools and technologies I work with
      </h2>
      <div className='group overflow-hidden [mask-image:linear-gradient(to_right,transparent,black_8%,black_92%,transparent)]'>
        <div className='flex w-max animate-marquee items-center group-hover:[animation-play-state:paused]'>
          {[0, 1].map(copy => (
            <ul
              key={copy}
              aria-hidden={copy === 1}
              className='flex shrink-0 items-center gap-16 pr-16'
            >
              {tech.map(item => (
                <li key={item.src} className='shrink-0'>
                  <Image
                    src={item.src}
                    width={item.width}
                    height={item.height}
                    alt={copy === 0 ? item.alt : ''}
                    className='h-9 w-auto opacity-60 grayscale'
                  />
                </li>
              ))}
            </ul>
          ))}
        </div>
      </div>
    </section>
  )
}

export default Tech
