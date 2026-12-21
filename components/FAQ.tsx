import { Accordion, AccordionContent, AccordionItem, AccordionTrigger } from '@/components/ui/accordion'
import Reveal from '@/components/reveal'
import { askedQuestions } from '@/lib/data'

const FAQ = () => {
  return (
    <section id='faq' className='border-t border-ink py-24 lg:py-36'>
      <div className='container grid gap-12 lg:grid-cols-12 lg:gap-8'>
        <Reveal className='lg:col-span-5'>
          <p className='eyebrow'>FAQ</p>
          <h2 className='display mt-4 text-6xl md:text-8xl'>
            Good
            <br />
            questions
          </h2>
        </Reveal>

        <Reveal delay={0.1} className='lg:col-span-7'>
          <Accordion type='single' collapsible defaultValue='item-1' className='border-t border-ink'>
            {askedQuestions.map(qst => (
              <AccordionItem value={`item-${qst.id}`} key={qst.id} className='border-b border-ink'>
                <AccordionTrigger className='gap-6 py-6 text-left font-display text-xl font-bold tracking-tight hover:text-accent hover:no-underline md:text-2xl [&>svg]:size-5'>
                  {qst.qs}
                </AccordionTrigger>
                <AccordionContent className='max-w-xl pb-6 text-base leading-relaxed text-muted'>
                  {qst.answer}
                </AccordionContent>
              </AccordionItem>
            ))}
          </Accordion>
        </Reveal>
      </div>
    </section>
  )
}

export default FAQ
