import { FaGithub, FaLinkedin } from 'react-icons/fa'

const socialLinks = [
  { icon: <FaGithub />, label: 'GitHub', path: 'https://github.com/Shir47' },
  { icon: <FaLinkedin />, label: 'LinkedIn', path: 'https://www.linkedin.com/in/shir-ali-1a07b4183/' }
]

const Social = () => {
  return (
    <div className='flex gap-3'>
      {socialLinks.map(item => (
        <a
          target='_blank'
          rel='noopener noreferrer'
          href={item.path}
          key={item.label}
          aria-label={item.label}
          className='flex size-12 items-center justify-center rounded-full border border-current text-lg opacity-80 transition duration-300 ease-out hover:-translate-y-0.5 hover:opacity-100'
        >
          {item.icon}
        </a>
      ))}
    </div>
  )
}

export default Social
