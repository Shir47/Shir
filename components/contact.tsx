'use client'

import { Send } from 'lucide-react'
import React, { useState } from 'react'
import emailjs from 'emailjs-com'

// EmailJS public key. Set NEXT_PUBLIC_EMAILJS_PUBLIC_KEY in the environment;
// until it is set, sending fails and the form shows the error state.
const EMAILJS_PUBLIC_KEY =
  process.env.NEXT_PUBLIC_EMAILJS_PUBLIC_KEY ?? 'YOUR_USER_ID'

type Status = 'idle' | 'sending' | 'sent' | 'error'

const emptyForm = { name: '', email: '', subject: '', message: '' }

const fieldClass =
  'mt-2 w-full rounded-lg border border-white/20 bg-white/5 px-4 py-3 text-base text-white transition-colors duration-200 placeholder:text-haze/70 hover:border-white/40 focus-visible:border-white focus-visible:outline-white'

const Contact = () => {
  const [formData, setFormData] = useState(emptyForm)
  const [status, setStatus] = useState<Status>('idle')

  const handleChange = (
    e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>
  ) => {
    setFormData({
      ...formData,
      [e.target.name]: e.target.value
    })
    if (status === 'sent' || status === 'error') setStatus('idle')
  }

  const handleSubmit = async (e: React.FormEvent<HTMLFormElement>) => {
    e.preventDefault()
    if (status === 'sending') return
    setStatus('sending')

    try {
      await emailjs.send(
        'service_jnkcmsn',
        'template_ch3lr07',
        {
          from_name: formData.name,
          reply_to: formData.email,
          subject: formData.subject,
          message: formData.message,
          to_email: 'shiralimohammadi47@gmail.com'
        },
        EMAILJS_PUBLIC_KEY
      )
      setFormData(emptyForm)
      setStatus('sent')
    } catch {
      setStatus('error')
    }
  }

  return (
    <section id='contact' className='bg-ink py-20 text-haze lg:py-28'>
      <div className='container grid gap-12 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-20'>
        <div>
          <h2 className='text-4xl font-bold leading-[1.1] tracking-tight text-white sm:text-5xl'>
            Let’s Work Together
          </h2>
          <p className='mt-5 max-w-[40ch] text-base sm:text-lg'>
            Tell me a little about your project.
          </p>
        </div>

        <form onSubmit={handleSubmit} className='grid gap-5 sm:grid-cols-2'>
          <div>
            <label htmlFor='name' className='text-sm font-medium text-white'>
              Your Name
            </label>
            <input
              id='name'
              type='text'
              name='name'
              autoComplete='name'
              value={formData.name}
              onChange={handleChange}
              required
              className={fieldClass}
            />
          </div>

          <div>
            <label htmlFor='email' className='text-sm font-medium text-white'>
              Email
            </label>
            <input
              id='email'
              type='email'
              name='email'
              autoComplete='email'
              spellCheck={false}
              value={formData.email}
              onChange={handleChange}
              required
              className={fieldClass}
            />
          </div>

          <div className='sm:col-span-2'>
            <label
              htmlFor='subject'
              className='text-sm font-medium text-white'
            >
              Subject
            </label>
            <input
              id='subject'
              type='text'
              name='subject'
              autoComplete='off'
              value={formData.subject}
              onChange={handleChange}
              required
              className={fieldClass}
            />
          </div>

          <div className='sm:col-span-2'>
            <label
              htmlFor='message'
              className='text-sm font-medium text-white'
            >
              Your Message
            </label>
            <textarea
              id='message'
              name='message'
              rows={5}
              value={formData.message}
              onChange={handleChange}
              required
              className={`${fieldClass} resize-y`}
            ></textarea>
          </div>

          <div className='flex flex-wrap items-center gap-x-5 gap-y-3 sm:col-span-2'>
            <button
              type='submit'
              disabled={status === 'sending'}
              className='btn btn-light'
            >
              {status === 'sending' ? 'Sending…' : 'Send Message'}
              <Send aria-hidden='true' className='size-4' />
            </button>

            <p aria-live='polite' className='text-sm'>
              {status === 'sent' && (
                <span className='text-white'>
                  Message sent. Thank you for reaching out.
                </span>
              )}
              {status === 'error' && (
                <span className='text-[#FFB4B4]'>
                  Your message could not be sent. Please try again, or reach me
                  on{' '}
                  <a
                    href='https://www.linkedin.com/in/shir-ali-1a07b4183/'
                    target='_blank'
                    rel='noopener noreferrer'
                    className='underline underline-offset-4'
                  >
                    LinkedIn
                  </a>
                  .
                </span>
              )}
            </p>
          </div>
        </form>
      </div>
    </section>
  )
}

export default Contact
