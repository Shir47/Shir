import Image from 'next/image'
import Nav from '@/components/nav'
import MobileNav from '@/components/mobileNav'

const Header = () => {
  return (
    <header className='fixed inset-x-0 top-0 z-50 border-b border-line bg-white'>
      <div className='container flex h-16 items-center justify-between lg:h-[4.5rem]'>
        <a href='#top' aria-label='Shir Ali, back to top' className='shrink-0'>
          <Image
            src='/hero/logo.svg'
            height={40}
            width={40}
            alt=''
            className='h-9 w-auto lg:h-10'
            priority
          />
        </a>

        {/* Desktop navigation */}
        <div className='hidden items-center gap-x-10 lg:flex'>
          <Nav />
          <a href='#contact' className='btn btn-primary px-5 py-2.5'>
            Hire Me
          </a>
        </div>

        {/* Mobile navigation */}
        <div className='lg:hidden'>
          <MobileNav />
        </div>
      </div>
    </header>
  )
}

export default Header
