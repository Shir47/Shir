import AnimatedCounter from '@/lib/animatedCounter'
import { services } from '@/lib/data'

const stats = [
  { label: 'Projects', value: 50, suffix: '+' },
  { label: 'Satisfied Clients', value: 25, suffix: '' }
]

const Services = () => {
  return (
    <section id='services' className='bg-mist py-20 lg:py-28'>
      <div className='container grid gap-14 lg:grid-cols-2 lg:gap-20'>
        {/* Left column */}
        <div>
          <h2 className='section-title'>What I Do</h2>
          <p className='mt-6 max-w-[62ch] text-base sm:text-lg'>
            I specialize in designing and developing responsive, user-friendly
            websites and web applications. With expertise in HTML, CSS,
            JavaScript, and frameworks like React and Angular, I create clean,
            modern interfaces that deliver seamless user experiences. I also
            focus on UI/UX design, optimizing websites for performance, and
            integrating custom features for platforms like WordPress and
            Shopify. Whether you need a landing page, full website, or app
            interface, I turn your ideas into polished, functional digital
            products.
          </p>

          <dl className='mt-10 flex gap-12'>
            {stats.map(stat => (
              <div key={stat.label} className='flex flex-col-reverse'>
                <dt className='mt-1 text-sm font-medium'>{stat.label}</dt>
                <dd className='text-4xl font-bold tabular-nums text-ink'>
                  <AnimatedCounter from={0} to={stat.value} />
                  {stat.suffix}
                </dd>
              </div>
            ))}
          </dl>
        </div>

        {/* Right column */}
        <ul className='border-t border-line'>
          {services.map(service => (
            <li key={service.title} className='border-b border-line py-8'>
              <h3 className='text-xl font-semibold sm:text-2xl'>
                {service.title}
              </h3>
              <p className='mt-3 max-w-[58ch]'>{service.description}</p>
            </li>
          ))}
        </ul>
      </div>
    </section>
  )
}

export default Services
