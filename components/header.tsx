import Image from 'next/image'
import Nav from '@/components/nav'
import MobileNav from '@/components/mobileNav'

const Header = () => {
  return (
    <header className='fixed inset-x-0 top-0 z-50 border-b border-line bg-paper/85 backdrop-blur-md'>
      <div className='container flex h-16 items-center justify-between xl:h-20'>
        <a href='#top' className='flex items-center gap-3'>
          <Image src='/hero/logo.svg' height={36} width={36} alt='' />
          <span className='font-display text-lg font-bold tracking-tight'>Shir Ali</span>
        </a>

        <div className='hidden items-center gap-10 lg:flex'>
          <Nav />
          <a
            href='#contact'
            className='inline-flex h-11 items-center rounded-full bg-ink px-6 text-sm font-semibold text-paper transition-colors duration-300 ease-out hover:bg-accent'
          >
            Hire me
          </a>
        </div>

        <div className='lg:hidden'>
          <MobileNav />
        </div>
      </div>
    </header>
  )
}

export default Header
