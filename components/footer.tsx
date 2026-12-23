import Image from 'next/image'
import Social from '@/components/social'

const Footer = () => {
  return (
    <footer className='border-t border-white/10 bg-ink py-10'>
      <div className='container flex flex-col items-center justify-between gap-6 sm:flex-row'>
        <a href='#top' aria-label='Shir Ali, back to top'>
          <Image
            src='/hero/logo.svg'
            width={40}
            height={40}
            alt=''
            className='h-9 w-auto'
          />
        </a>

        <p className='text-sm text-haze'>
          &copy; {new Date().getFullYear()} Shir Ali
        </p>

        <Social tone='dark' />
      </div>
    </footer>
  )
}

export default Footer
