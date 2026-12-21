import Reveal from '@/components/reveal'
import { services } from '@/lib/data'

const Services = () => {
  return (
    <section id='services' className='py-24 lg:py-36'>
      <div className='container grid gap-12 lg:grid-cols-12 lg:gap-8'>
        <Reveal className='lg:col-span-5'>
          <p className='eyebrow'>Services</p>
          <h2 className='display mt-4 text-6xl md:text-8xl'>
            What
            <br />I do
          </h2>
          <p className='mt-8 max-w-md leading-relaxed text-muted'>
            Responsive, user-friendly websites and web applications. A landing page, a full website
            or an app interface: I turn your idea into a polished, working product.
          </p>
        </Reveal>

        <ol className='lg:col-span-7'>
          {services.map((service, i) => (
            <li key={service.number}>
              <Reveal delay={i * 0.08} className='group grid grid-cols-[auto_1fr] gap-x-6 border-t border-ink py-8 last:border-b md:gap-x-10 md:py-10'>
                <span className='pt-1 text-sm font-semibold text-accent'>{service.number}</span>
                <div>
                  <h3 className='font-display text-3xl font-bold tracking-tight transition-transform duration-500 ease-out group-hover:translate-x-2 md:text-5xl'>
                    {service.title}
                  </h3>
                  <p className='mt-4 max-w-xl leading-relaxed text-muted'>{service.description}</p>
                </div>
              </Reveal>
            </li>
          ))}
        </ol>
      </div>
    </section>
  )
}

export default Services
