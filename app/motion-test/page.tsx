'use client'

import { useEffect, useRef, useState } from 'react'
import { AnimatePresence, MotionConfig, motion } from 'motion/react'
import { ArrowRight, ChevronDown } from 'lucide-react'

const spring = { type: 'spring', stiffness: 420, damping: 26 } as const

const menuItems = ['Services', 'Work', 'FAQ', 'Contact']

function AnimatedButton() {
  return (
    <motion.button
      type='button'
      initial='rest'
      animate='rest'
      whileHover='hover'
      whileTap='press'
      variants={{
        rest: { scale: 1, boxShadow: '0 0 0 rgba(51,109,255,0)' },
        hover: { scale: 1.05, boxShadow: '0 12px 32px rgba(51,109,255,0.45)' },
        press: { scale: 0.96, boxShadow: '0 4px 12px rgba(51,109,255,0.3)' }
      }}
      transition={spring}
      className='inline-flex items-center gap-2 rounded-full bg-blue px-7 py-3 text-base font-semibold text-white outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-primary'
    >
      Get a quote
      <motion.span
        aria-hidden
        className='inline-flex'
        variants={{ rest: { x: 0 }, hover: { x: 5 }, press: { x: 2 } }}
        transition={spring}
      >
        <ArrowRight size={18} />
      </motion.span>
    </motion.button>
  )
}

function AnimatedMenu() {
  const [open, setOpen] = useState(false)
  const [hovered, setHovered] = useState<string | null>(null)
  const [picked, setPicked] = useState<string | null>(null)
  const rootRef = useRef<HTMLDivElement>(null)
  const triggerRef = useRef<HTMLButtonElement>(null)

  useEffect(() => {
    if (!open) return
    const onPointerDown = (e: PointerEvent) => {
      if (!rootRef.current?.contains(e.target as Node)) setOpen(false)
    }
    const onKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') {
        setOpen(false)
        triggerRef.current?.focus()
      }
    }
    document.addEventListener('pointerdown', onPointerDown)
    document.addEventListener('keydown', onKeyDown)
    return () => {
      document.removeEventListener('pointerdown', onPointerDown)
      document.removeEventListener('keydown', onKeyDown)
    }
  }, [open])

  return (
    <div>
      <div ref={rootRef} className='relative inline-block'>
        <motion.button
          ref={triggerRef}
          type='button'
          aria-haspopup='true'
          aria-expanded={open}
          aria-controls='motion-test-menu'
          onClick={() => setOpen(o => !o)}
          whileTap={{ scale: 0.97 }}
          transition={spring}
          className='inline-flex items-center gap-2 rounded-full border border-white/20 bg-secondary px-6 py-3 text-base font-semibold text-lighted outline-none focus-visible:ring-2 focus-visible:ring-blue'
        >
          Menu
          <motion.span
            aria-hidden
            className='inline-flex'
            animate={{ rotate: open ? 180 : 0 }}
            transition={spring}
          >
            <ChevronDown size={18} />
          </motion.span>
        </motion.button>

        <AnimatePresence>
          {open && (
            <motion.ul
              id='motion-test-menu'
              initial='closed'
              animate='open'
              exit='closed'
              variants={{
                closed: {
                  opacity: 0,
                  scale: 0.94,
                  y: -8,
                  transition: { duration: 0.15 }
                },
                open: {
                  opacity: 1,
                  scale: 1,
                  y: 0,
                  transition: {
                    ...spring,
                    staggerChildren: 0.05,
                    delayChildren: 0.04
                  }
                }
              }}
              onMouseLeave={() => setHovered(null)}
              className='absolute left-0 top-full z-10 mt-3 w-56 origin-top-left rounded-2xl border border-white/10 bg-secondary p-2 shadow-2xl'
            >
              {menuItems.map(item => (
                <motion.li
                  key={item}
                  variants={{
                    closed: { opacity: 0, x: -10 },
                    open: { opacity: 1, x: 0 }
                  }}
                >
                  <button
                    type='button'
                    onMouseEnter={() => setHovered(item)}
                    onFocus={() => setHovered(item)}
                    onClick={() => {
                      setPicked(item)
                      setOpen(false)
                      triggerRef.current?.focus()
                    }}
                    className='relative block w-full rounded-xl px-4 py-2.5 text-left text-base font-medium text-lighted outline-none'
                  >
                    {hovered === item && (
                      <motion.span
                        layoutId='motion-test-menu-highlight'
                        className='absolute inset-0 rounded-xl bg-blue'
                        transition={spring}
                      />
                    )}
                    <span className='relative'>{item}</span>
                  </button>
                </motion.li>
              ))}
            </motion.ul>
          )}
        </AnimatePresence>
      </div>

      <p aria-live='polite' className='mt-4 h-6 text-sm text-lighted/70'>
        {picked ? `You picked ${picked}.` : ''}
      </p>
    </div>
  )
}

export default function MotionTestPage() {
  return (
    <MotionConfig reducedMotion='user'>
      <main className='container min-h-[70vh] pb-16 pt-32'>
        <h1 className='text-3xl font-bold'>Motion test</h1>
        <p className='mt-2 text-lighted/70'>
          One button and one menu, animated with Motion.
        </p>

        <div className='mt-12 grid gap-12 md:grid-cols-2'>
          <section>
            <h2 className='mb-5 text-sm font-semibold uppercase tracking-widest text-lighted/60'>
              Button
            </h2>
            <AnimatedButton />
          </section>

          <section>
            <h2 className='mb-5 text-sm font-semibold uppercase tracking-widest text-lighted/60'>
              Menu
            </h2>
            <AnimatedMenu />
          </section>
        </div>
      </main>
    </MotionConfig>
  )
}
