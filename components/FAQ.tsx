'use client'

import {
  Accordion,
  AccordionContent,
  AccordionItem,
  AccordionTrigger
} from '@/components/ui/accordion'
import { askedQuestions } from '@/lib/data'

const FAQ = () => {
  return (
    <section id='faq' className='bg-mist py-20 lg:py-28'>
      <div className='container grid gap-10 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-20'>
        <h2 className='section-title'>Frequently Asked</h2>

        <Accordion type='single' collapsible className='border-t border-line'>
          {askedQuestions.map(qst => (
            <AccordionItem
              value={`item-${qst.id}`}
              key={qst.id}
              className='border-line'
            >
              <AccordionTrigger className='gap-6 py-6 text-left text-lg font-semibold text-ink hover:no-underline sm:text-xl [&>svg]:size-5 [&>svg]:text-steel'>
                {qst.qs}
              </AccordionTrigger>
              <AccordionContent className='max-w-[60ch] pb-6 text-base text-steel'>
                {qst.answer}
              </AccordionContent>
            </AccordionItem>
          ))}
        </Accordion>
      </div>
    </section>
  )
}

export default FAQ
