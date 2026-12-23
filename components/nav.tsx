import { menu } from '@/lib/data'

const Nav = () => {
  return (
    <nav aria-label='Main' className='flex gap-8'>
      {menu.map(item => (
        <a
          href={item.href}
          key={item.href}
          className='text-[0.9375rem] font-medium text-steel transition-colors duration-200 hover:text-ink'
        >
          {item.name}
        </a>
      ))}
    </nav>
  )
}

export default Nav
