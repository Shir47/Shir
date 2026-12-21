'use client'

import { Menu } from 'lucide-react'
import { Sheet, SheetClose, SheetContent, SheetTrigger } from '@/components/ui/sheet'
import { menu } from '@/lib/data'

const MobileNav = () => {
  return (
    <Sheet>
      <SheetTrigger className='flex size-11 items-center justify-center' aria-label='Open menu'>
        <Menu className='size-7 text-ink' />
      </SheetTrigger>
      <SheetContent className='flex w-full flex-col justify-between border-line bg-paper p-8 sm:max-w-sm'>
        <nav className='mt-16 flex flex-col' aria-label='Main'>
          {menu.map((item, index) => (
            <SheetClose asChild key={item.href}>
              <a
                href={item.href}
                className='flex items-baseline gap-4 border-b border-line py-5 font-display text-4xl font-bold tracking-tight text-ink'
              >
                <span className='font-sans text-xs font-semibold text-muted'>0{index + 1}</span>
                {item.name}
              </a>
            </SheetClose>
          ))}
        </nav>
        <SheetClose asChild>
          <a
            href='#contact'
            className='flex h-14 items-center justify-center rounded-full bg-accent text-base font-semibold text-white'
          >
            Hire me
          </a>
        </SheetClose>
      </SheetContent>
    </Sheet>
  )
}

export default MobileNav
