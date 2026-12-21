import Image from 'next/image'

const Photo = () => {
  return (
    <div className='relative mx-auto w-full max-w-[460px]'>
      {/* The accent block behind the portrait, off the grid on purpose. */}
      <div className='absolute -right-3 top-6 h-[78%] w-[62%] rounded-[2rem] bg-accent md:-right-6' aria-hidden />
      <Image
        src='/hero/Group 6.svg'
        width={698}
        height={434}
        priority
        alt='Shir Ali: 5 years of success, 50+ projects completed'
        className='relative h-auto w-full -rotate-2'
      />
    </div>
  )
}

export default Photo
