'use client'

import { Menu } from 'lucide-react'
import {
  Sheet,
  SheetClose,
  SheetContent,
  SheetTitle,
  SheetTrigger
} from '@/components/ui/sheet'
import { menu } from '@/lib/data'

const MobileNav = () => {
  return (
    <Sheet>
      <SheetTrigger
        aria-label='Open menu'
        className='-mr-2 flex size-11 items-center justify-center rounded-full text-ink'
      >
        <Menu aria-hidden='true' className='size-6' />
      </SheetTrigger>
      <SheetContent className='flex w-full flex-col bg-white p-6 pt-20 sm:w-80'>
        <SheetTitle className='sr-only'>Menu</SheetTitle>
        <nav aria-label='Mobile' className='flex flex-col'>
          {menu.map(item => (
            <SheetClose asChild key={item.href}>
              <a
                href={item.href}
                className='border-b border-line py-4 text-xl font-semibold text-ink'
              >
                {item.name}
              </a>
            </SheetClose>
          ))}
        </nav>
        <SheetClose asChild>
          <a href='#contact' className='btn btn-primary mt-8'>
            Hire Me
          </a>
        </SheetClose>
      </SheetContent>
    </Sheet>
  )
}

export default MobileNav
