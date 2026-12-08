import { useEffect, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import {
  ArrowDown2,
  Call,
  Card,
  CloseCircle,
  Gallery,
  Hierarchy,
  Home,
  InfoCircle,
  Logout,
  MagicStar,
  Setting2,
  User,
  VideoPlay,
  Wallet,
} from 'iconsax-react'
import { Logo } from './ui'
import { toolList, type ToolPageContent } from '../data/tools'

export type ToolAnchor = 'video' | 'plans' | 'assistant' | 'portfolio'

const anchors: { id: ToolAnchor; label: string; icon: typeof VideoPlay }[] = [
  { id: 'video', label: 'ویدیو معرفی', icon: VideoPlay },
  { id: 'plans', label: 'پلن‌ها', icon: Card },
  { id: 'assistant', label: 'توضیحات دستیار', icon: MagicStar },
  { id: 'portfolio', label: 'نمونه کار', icon: Gallery },
]

export function ToolSidebar({
  tool,
  active,
  onNavigate,
  mobileOpen,
  onClose,
}: {
  tool: ToolPageContent
  active: ToolAnchor
  onNavigate: (id: ToolAnchor) => void
  mobileOpen: boolean
  onClose: () => void
}) {
  const [agentsOpen, setAgentsOpen] = useState(false)
  const [profileOpen, setProfileOpen] = useState(false)
  const agentsRef = useRef<HTMLDivElement>(null)
  const profileRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    const onPointerDown = (event: MouseEvent) => {
      const target = event.target as Node
      if (agentsRef.current && !agentsRef.current.contains(target)) setAgentsOpen(false)
      if (profileRef.current && !profileRef.current.contains(target)) setProfileOpen(false)
    }
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') {
        setAgentsOpen(false)
        setProfileOpen(false)
        onClose()
      }
    }
    document.addEventListener('mousedown', onPointerDown)
    document.addEventListener('keydown', onKeyDown)
    return () => {
      document.removeEventListener('mousedown', onPointerDown)
      document.removeEventListener('keydown', onKeyDown)
    }
  }, [onClose])

  const otherTools = toolList.filter((item) => item.slug !== tool.slug)

  return (
    <aside className={`tool-sidebar ${mobileOpen ? 'is-open' : ''}`} aria-label="هدر ابزار">
      <div className="tool-sidebar-head">
        <Link to="/" className="brand-link" onClick={onClose} aria-label="جاریست">
          <Logo />
        </Link>
        <button className="tool-sidebar-close" type="button" onClick={onClose} aria-label="بستن منو">
          <CloseCircle size={22} variant="Broken" />
        </button>
      </div>

      <div className="tool-divider" />

      <nav className="tool-anchor-nav" aria-label="محتوای این صفحه">
        {anchors.map((item) => (
          <button
            key={item.id}
            type="button"
            className={`tool-anchor ${active === item.id ? 'active' : ''}`}
            onClick={() => {
              onNavigate(item.id)
              onClose()
            }}
            aria-current={active === item.id ? 'location' : undefined}
          >
            <item.icon size={17} variant="Broken" />
            <span>{item.label}</span>
          </button>
        ))}
      </nav>

      <div className="tool-side-bottom">
        <div className="tool-divider" />

        <nav className="tool-side-links" aria-label="لینک‌های سایت">
        <Link to="/" className="tool-side-link" onClick={onClose}>
          <Home size={17} variant="Broken" />
          <span>جاریست</span>
        </Link>
        <Link to="/about" className="tool-side-link" onClick={onClose}>
          <InfoCircle size={17} variant="Broken" />
          <span>درباره ما</span>
        </Link>
        <Link to="/contact" className="tool-side-link" onClick={onClose}>
          <Call size={17} variant="Broken" />
          <span>تماس با ما</span>
        </Link>

        <div className="tool-agents" ref={agentsRef}>
          <button
            type="button"
            className={`tool-side-link ${agentsOpen ? 'active' : ''}`}
            onClick={() => setAgentsOpen((value) => !value)}
            aria-expanded={agentsOpen}
            aria-haspopup="true"
          >
            <Hierarchy size={17} variant="Broken" />
            <span>دستیارهای دیگر</span>
            <ArrowDown2 size={15} variant="Broken" className={agentsOpen ? 'is-open' : ''} />
          </button>
          {agentsOpen ? (
            <div className="tool-agents-popover" role="menu">
              {otherTools.map((item) => (
                <Link
                  key={item.slug}
                  to={item.path}
                  className="tool-agent-item"
                  role="menuitem"
                  onClick={onClose}
                >
                  <span className="tool-agent-icon">
                    <item.icon size={20} variant="Broken" />
                  </span>
                  <span>{item.name}</span>
                </Link>
              ))}
            </div>
          ) : null}
        </div>
      </nav>

      <div className="tool-profile" ref={profileRef}>
        <button
          type="button"
          className="tool-profile-trigger"
          onClick={() => setProfileOpen((value) => !value)}
          aria-expanded={profileOpen}
          aria-haspopup="true"
        >
          <span className="tool-profile-avatar">م</span>
          <span className="tool-profile-copy">
            <strong>مریم رضایی</strong>
            <span>Jarist Business</span>
          </span>
          <ArrowDown2 size={15} variant="Broken" className={profileOpen ? 'is-open' : ''} />
        </button>
        {profileOpen ? (
          <div className="tool-profile-menu" role="menu">
            <Link to="/app" className="tool-profile-item" role="menuitem" onClick={onClose}>
              <Home size={16} variant="Broken" /> داشبورد
            </Link>
            <Link to="/app/wallet" className="tool-profile-item" role="menuitem" onClick={onClose}>
              <Wallet size={16} variant="Broken" /> کیف پول
            </Link>
            <Link to="/app/settings" className="tool-profile-item" role="menuitem" onClick={onClose}>
              <Setting2 size={16} variant="Broken" /> تنظیمات
            </Link>
            <Link to="/" className="tool-profile-item danger" role="menuitem" onClick={onClose}>
              <Logout size={16} variant="Broken" /> خروج
            </Link>
          </div>
        ) : null}
        </div>
      </div>
    </aside>
  )
}
