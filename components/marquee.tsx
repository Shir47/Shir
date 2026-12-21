import { tech } from '@/lib/data'

const Marquee = () => {
  const row = (hidden: boolean) => (
    <ul className='flex shrink-0 items-center' aria-hidden={hidden}>
      {tech.map(name => (
        <li key={name} className='flex items-center font-display text-3xl font-bold tracking-tight md:text-5xl'>
          <span className='px-6 md:px-10'>{name}</span>
          <span className='size-2.5 rounded-full bg-accent md:size-3' />
        </li>
      ))}
    </ul>
  )
  return (
    <section aria-label='Tools I work with' className='overflow-hidden border-y border-ink bg-ink py-6 text-paper md:py-8'>
      <div className='marquee flex w-max'>
        {row(false)}
        {row(true)}
      </div>
    </section>
  )
}

export default Marquee
