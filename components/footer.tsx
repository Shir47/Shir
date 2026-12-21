import Social from '@/components/social'

const Footer = () => {
  return (
    <footer className='bg-ink pb-10 text-paper'>
      <div className='container flex flex-col items-center justify-between gap-6 border-t border-paper/20 pt-8 md:flex-row'>
        <p className='text-sm text-paper/70'>&copy; {new Date().getFullYear()} Shir Ali</p>
        <a href='#top' className='text-sm font-semibold underline-offset-4 hover:underline'>
          Back to top
        </a>
        <Social />
      </div>
    </footer>
  )
}

export default Footer
