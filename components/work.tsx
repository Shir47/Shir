import { projectsData } from '@/lib/data'
import { Project } from '@/components/project'
import Reveal from '@/components/reveal'

const Work = () => {
  return (
    <section id='work' className='pb-24 lg:pb-36'>
      <div className='container'>
        <Reveal className='flex flex-wrap items-end justify-between gap-6 pb-10 md:pb-16'>
          <div>
            <p className='eyebrow'>Selected work</p>
            <h2 className='display mt-4 text-6xl md:text-8xl'>
              Recent
              <br />
              projects
            </h2>
          </div>
          <p className='max-w-xs leading-relaxed text-muted'>
            Three recent builds, from a design tool prototype to live client websites.
          </p>
        </Reveal>

        <ol>
          {projectsData.map((project, i) => (
            <li key={project.id}>
              <Project {...project} index={i} />
            </li>
          ))}
        </ol>
      </div>
    </section>
  )
}

export default Work
