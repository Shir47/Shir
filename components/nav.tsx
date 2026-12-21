import { menu } from '@/lib/data'

const Nav = () => {
  return (
    <nav className='flex gap-8' aria-label='Main'>
      {menu.map(item => (
        <a
          href={item.href}
          key={item.href}
          className='group relative py-2 text-sm font-medium text-ink/80 transition-colors duration-300 hover:text-ink'
        >
          {item.name}
          <span className='absolute inset-x-0 bottom-0 h-px origin-left scale-x-0 bg-ink transition-transform duration-300 ease-out group-hover:scale-x-100' />
        </a>
      ))}
    </nav>
  )
}

export default Nav
