import { FaGithub, FaLinkedin } from 'react-icons/fa'
import { cn } from '@/lib/utils'

const socialLinks = [
  {
    name: 'GitHub',
    icon: <FaGithub aria-hidden='true' />,
    path: 'https://github.com/Shir47'
  },
  {
    name: 'LinkedIn',
    icon: <FaLinkedin aria-hidden='true' />,
    path: 'https://www.linkedin.com/in/shir-ali-1a07b4183/'
  }
]

type SocialProps = {
  tone?: 'light' | 'dark'
}

const Social = ({ tone = 'light' }: SocialProps) => {
  return (
    <ul className='flex gap-3'>
      {socialLinks.map(item => (
        <li key={item.name}>
          <a
            target='_blank'
            rel='noopener noreferrer'
            href={item.path}
            aria-label={`${item.name} (opens in a new tab)`}
            className={cn(
              'flex size-11 items-center justify-center rounded-full border text-lg transition-colors duration-200',
              tone === 'light'
                ? 'border-line text-ink hover:border-ink'
                : 'border-white/25 text-white hover:border-white'
            )}
          >
            {item.icon}
          </a>
        </li>
      ))}
    </ul>
  )
}

export default Social
