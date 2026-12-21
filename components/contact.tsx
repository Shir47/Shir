'use client';

import { ArrowUpRight } from 'lucide-react';
import React, { useState } from 'react';
import emailjs from 'emailjs-com';
import Reveal from '@/components/reveal';

const field =
  'peer w-full border-b border-paper/30 bg-transparent pb-3 pt-7 text-lg text-paper outline-none transition-colors duration-300 placeholder:text-transparent focus:border-accent-soft';
const label =
  'pointer-events-none absolute left-0 top-0 text-xs font-semibold uppercase tracking-[0.18em] text-paper/60';

const Contact = () => {
  const [formData, setFormData] = useState({ name: '', subject: '', message: '' });
  const [status, setStatus] = useState<'idle' | 'sending' | 'sent' | 'failed'>('idle');

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
    setFormData({ ...formData, [e.target.name]: e.target.value });
  };

  const handleSubmit = (e: React.FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    setStatus('sending');

    emailjs
      .send(
        'service_jnkcmsn', // replace with your EmailJS service ID
        'template_ch3lr07', // replace with your EmailJS template ID
        {
          from_name: formData.name,
          subject: formData.subject,
          message: formData.message,
          to_email: 'shiralimohammadi47@gmail.com', // replace with the email where submissions should go
        },
        'YOUR_USER_ID' // replace with your EmailJS user ID
      )
      .then(
        () => {
          setStatus('sent');
          setFormData({ name: '', subject: '', message: '' });
        },
        () => setStatus('failed')
      );

  };

  return (
    <section id='contact' className='rounded-t-[2rem] bg-ink py-24 text-paper md:rounded-t-[3.5rem] lg:py-36'>
      <div className='container grid gap-16 lg:grid-cols-12 lg:gap-8'>
        <Reveal className='lg:col-span-6'>
          <p className='text-xs font-semibold uppercase tracking-[0.18em] text-paper/60'>Contact</p>
          <h2 className='display mt-4 text-[clamp(3.75rem,11vw,9rem)]'>
            Let&apos;s work
            <br />
            <span className='text-accent-soft'>together</span>
          </h2>
          <p className='mt-8 max-w-sm leading-relaxed text-paper/70'>
            Tell me what you are building. I will get back to you with next steps.
          </p>
        </Reveal>

        <Reveal delay={0.1} className='lg:col-span-5 lg:col-start-8'>
          <form onSubmit={handleSubmit} className='flex flex-col gap-8'>
            <div className='relative'>
              <input id='name' type='text' name='name' value={formData.name} onChange={handleChange} placeholder='Your name' autoComplete='name' required className={field} />
              <label htmlFor='name' className={label}>Your name</label>
            </div>
            <div className='relative'>
              <input id='subject' type='text' name='subject' value={formData.subject} onChange={handleChange} placeholder='Subject' required className={field} />
              <label htmlFor='subject' className={label}>Subject</label>
            </div>
            <div className='relative'>
              <textarea id='message' name='message' rows={4} value={formData.message} onChange={handleChange} placeholder='Your message' required className={`${field} resize-none`} />
              <label htmlFor='message' className={label}>Your message</label>
            </div>

            <div className='flex flex-wrap items-center gap-6'>
              <button
                type='submit'
                disabled={status === 'sending'}
                className='group inline-flex h-14 items-center gap-3 rounded-full bg-paper pl-7 pr-5 font-semibold text-ink transition-colors duration-300 ease-out hover:bg-accent hover:text-white disabled:opacity-60'
              >
                {status === 'sending' ? 'Sending' : 'Send message'}
                <ArrowUpRight className='size-5 transition-transform duration-300 ease-out group-hover:-translate-y-0.5 group-hover:translate-x-0.5' />
              </button>
              <p role='status' className='text-sm text-paper/80'>
                {status === 'sent' && 'Thanks, your message is on its way.'}
                {status === 'failed' && 'That did not send. Please try again in a moment.'}
              </p>
            </div>
          </form>
        </Reveal>
      </div>
    </section>
  );
};

export default Contact;
