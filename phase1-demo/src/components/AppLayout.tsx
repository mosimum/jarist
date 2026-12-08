import { useCallback, useEffect, useRef, useState } from 'react'
import { Link, Outlet, useLocation, useNavigate } from 'react-router-dom'
import { createPortal } from 'react-dom'
import {
  ArrowRight,
  Bell,
  ChevronDown,
  Home,
  LogOut,
  Menu,
  MessageSquare,
  PanelRight,
  Search,
  Settings,
  Sparkles,
  User,
  Wallet,
  X,
} from 'lucide-react'
import { useDemo } from '../context/DemoContext'
import { useAuth } from '../context/AuthContext'
import { useAgent } from '../context/AgentContext'
import { useProject } from '../context/ProjectContext'
import { workspaces, workspaceByKey, workspaceFromPath } from '../data/workspaces'
import type { AppThread } from '../data/threads'
import { FloatingAgent } from './FloatingAgent'
import { ProjectSwitcher } from './ProjectSwitcher'
import { PwaInstallPrompt } from './PwaInstallPrompt'
import { CommandPalette } from './CommandPalette'
import { ThreadList } from './ThreadList'
import { WorkspaceRail } from './WorkspaceRail'
import { Logo, ThemeToggle } from './ui'

type Drawer = 'workspaces' | 'threads' | null

export function AppLayout() {
  const location = useLocation()
  const navigate = useNavigate()
  const { user, credits, approvals, showToast } = useDemo()
  const { logout } = useAuth()
  const { activeProject, isAllProjects } = useProject()
  const { threads, activeThreadId, setActiveThreadId, createThread } = useAgent()
  const [drawer, setDrawer] = useState<Drawer>(null)
  const [paletteOpen, setPaletteOpen] = useState(false)
  const [threadsCollapsed, setThreadsCollapsed] = useState(false)
  const [profileOpen, setProfileOpen] = useState(false)
  const [toolsOpen, setToolsOpen] = useState(false)
  const profileBtnRef = useRef<HTMLButtonElement>(null)
  const profileMenuRef = useRef<HTMLDivElement>(null)
  const [profilePos, setProfilePos] = useState<{ top?: number; bottom?: number; left: number; width: number; maxHeight: number } | null>(null)

  const updateProfilePosition = useCallback(() => {
    const rect = profileBtnRef.current?.getBoundingClientRect()
    if (!rect) return

    const width = Math.min(300, window.innerWidth - 24)
    const left = Math.min(
      Math.max(12, rect.left + rect.width - width),
      window.innerWidth - width - 12,
    )
    const spaceBelow = window.innerHeight - rect.bottom - 12
    const spaceAbove = rect.top - 12
    const openUp = spaceBelow < 300 && spaceAbove > spaceBelow
    const available = openUp ? spaceAbove : spaceBelow

    setProfilePos({
      ...(openUp ? { bottom: window.innerHeight - rect.top + 8 } : { top: rect.bottom + 8 }),
      left,
      width,
      maxHeight: Math.max(220, Math.min(420, available)),
    })
  }, [])

  useEffect(() => {
    const onKeyDown = (event: KeyboardEvent) => {
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault()
        setPaletteOpen((value) => !value)
      }
      if (event.key === 'Escape') {
        setPaletteOpen(false)
        setProfileOpen(false)
      }
    }
    window.addEventListener('keydown', onKeyDown)
    return () => window.removeEventListener('keydown', onKeyDown)
  }, [])

  useEffect(() => {
    if (!profileOpen) return
    updateProfilePosition()
    const onResize = () => updateProfilePosition()
    window.addEventListener('resize', onResize)
    window.addEventListener('scroll', onResize, true)
    return () => {
      window.removeEventListener('resize', onResize)
      window.removeEventListener('scroll', onResize, true)
    }
  }, [profileOpen, updateProfilePosition])

  const isThreadRoute = location.pathname.startsWith('/app/t/')
  const threadIdFromPath = isThreadRoute ? location.pathname.split('/t/')[1] : null
  const routeThread = threadIdFromPath ? threads.find((thread) => thread.id === threadIdFromPath) ?? null : null
  const requestedSpace = new URLSearchParams(location.search).get('space')
  const workspace = routeThread
    ? workspaceByKey(routeThread.workspace)
    : threadIdFromPath === 'new'
      ? workspaceByKey(requestedSpace)
      : workspaceFromPath(location.pathname)
  const pendingApprovals = approvals.filter((item) => item.status === 'pending').length

  useEffect(() => {
    if (!isThreadRoute && activeThreadId) setActiveThreadId(null)
  }, [isThreadRoute, activeThreadId, setActiveThreadId])

  const selectThread = (thread: AppThread) => {
    setActiveThreadId(thread.id)
    setDrawer(null)
    navigate(`/app/t/${thread.id}`)
  }

  const newThread = () => {
    setDrawer(null)
    setToolsOpen(false)
    void createThread(workspace.key).then((id) => {
      navigate(`/app/t/${id}`)
      showToast(`گفتگوی تازه در «${workspace.label}» آماده است.`, 'success')
    })
  }

  const goDashboard = () => {
    setActiveThreadId(null)
    setDrawer(null)
    navigate(workspace.to)
  }

  return (
    <div className={`j-shell ${drawer ? 'drawer-open' : ''}`}>
      <header className="j-header">
        <div className="j-header-start">
          <button
            type="button"
            className="j-icon-btn j-mobile-only"
            onClick={() => setDrawer(drawer === 'workspaces' ? null : 'workspaces')}
            aria-label="ورک‌اسپیس‌ها"
          >
            <Menu size={19} />
          </button>

          <Link to="/app" className="j-brand" aria-label="جاریست">
            <Logo />
          </Link>

          <ProjectSwitcher />
        </div>

        <div className="j-header-end">
          <button
            type="button"
            className="j-icon-btn j-palette-trigger"
            onClick={() => setPaletteOpen(true)}
            aria-label="جست‌وجوی سراسری"
            title="جست‌وجوی سراسری (Ctrl+K)"
          >
            <Search size={18} />
          </button>

          <button
            type="button"
            className="j-icon-btn j-threads-toggle"
            onClick={() => setThreadsCollapsed((value) => !value)}
            aria-label={threadsCollapsed ? 'نمایش گفتگوها' : 'پنهان‌کردن گفتگوها'}
            title={threadsCollapsed ? 'نمایش گفتگوها' : 'پنهان‌کردن گفتگوها'}
          >
            <PanelRight size={18} />
          </button>

          <button
            type="button"
            className="j-icon-btn j-mobile-only"
            onClick={() => {
              setThreadsCollapsed(false)
              setDrawer(drawer === 'threads' ? null : 'threads')
            }}
            aria-label="تاریخچهٔ گفتگو"
          >
            <MessageSquare size={18} />
          </button>

          <Link to="/app/wallet" className="j-credit">
            <Sparkles size={15} />
            <span>{credits.toLocaleString('fa-IR')} اعتبار</span>
          </Link>

          <Link to="/app/approvals" className="j-icon-btn" aria-label="اعلان‌ها">
            <Bell size={18} />
            {pendingApprovals > 0 ? <span className="j-notif">{pendingApprovals}</span> : null}
          </Link>

          <span className="j-theme-wrap"><ThemeToggle /></span>

          <div className="j-profile-wrap">
            <button
              ref={profileBtnRef}
              type="button"
              className="j-user"
              aria-label="منوی حساب"
              aria-haspopup="menu"
              aria-expanded={profileOpen}
              onClick={() => setProfileOpen((value) => !value)}
            >
              <span className="j-avatar">{user.name.slice(0, 1)}</span>
              <span className="j-user-copy">
                <strong>{user.name}</strong>
                <small>{isAllProjects ? 'همهٔ پروژه‌ها' : activeProject?.name ?? 'بدون پروژه'}</small>
              </span>
              <ChevronDown size={14} />
            </button>
            {profileOpen && profilePos ? createPortal(
              <div
                ref={profileMenuRef}
                className="j-profile-menu"
                role="menu"
                aria-label="منوی حساب"
                style={{
                  position: 'fixed',
                  top: profilePos.top,
                  bottom: profilePos.bottom,
                  left: profilePos.left,
                  right: 'auto',
                  width: profilePos.width,
                  maxHeight: profilePos.maxHeight,
                }}
              >
                <div className="j-profile-head">
                  <span className="j-avatar">{user.name.slice(0, 1)}</span>
                  <div>
                    <strong>{user.name}</strong>
                    <span>{user.phone}</span>
                    <em>Jarist Business · {credits.toLocaleString('fa-IR')} اعتبار</em>
                  </div>
                </div>
                <Link to="/app/profile" onClick={() => setProfileOpen(false)}>
                  <User size={15} /> پروفایل
                </Link>
                <Link to="/app/threads" onClick={() => setProfileOpen(false)}>
                  <MessageSquare size={15} /> گفتگوها
                </Link>
                <Link to="/app/wallet" onClick={() => setProfileOpen(false)}>
                  <Wallet size={15} /> کیف پول
                </Link>
                <Link to="/app/brand" onClick={() => setProfileOpen(false)}>
                  <Sparkles size={15} /> مغز برند
                </Link>
                <Link to="/app/settings" onClick={() => setProfileOpen(false)}>
                  <Settings size={15} /> تنظیمات
                </Link>
                <div className="j-profile-theme"><span>تم</span><ThemeToggle /></div>
                <Link
                  to="/"
                  className="j-profile-exit"
                  onClick={(event) => {
                    event.preventDefault()
                    setProfileOpen(false)
                    void logout().then(() => navigate('/'))
                  }}
                >
                  <LogOut size={15} /> خروج از حساب
                </Link>
              </div>,
              document.body,
            ) : null}
          </div>
        </div>
      </header>

      {profileOpen ? (
        <button
          type="button"
          className="j-profile-backdrop"
          onClick={() => setProfileOpen(false)}
          aria-label="بستن منوی پروفایل"
        />
      ) : null}

      <div className="j-body">
        <WorkspaceRail
          className={drawer === 'workspaces' ? 'is-open' : ''}
          activeKey={isThreadRoute ? workspace.key : null}
          onNavigate={() => setDrawer(null)}
        />

        <ThreadList
          workspace={workspace.key}
          threads={threads}
          activeProjectId={activeProject?.id ?? null}
          isAllProjects={isAllProjects}
          projectName={isAllProjects ? 'همهٔ پروژه‌ها' : activeProject?.name}
          activeThreadId={activeThreadId}
          dashboardActive={!isThreadRoute && location.pathname !== '/app/threads'}
          onDashboard={goDashboard}
          onSelect={selectThread}
          onNew={newThread}
          onClose={() => setDrawer(null)}
          className={`${drawer === 'threads' ? 'is-open' : ''} ${threadsCollapsed ? 'is-collapsed' : ''}`}
        />

        <div className="j-canvas-wrap">
          <div className="j-work-area">
            <main className={`j-canvas ${isThreadRoute ? 'j-canvas-thread' : ''}`}>
              <Outlet />
            </main>
          </div>
          {!isThreadRoute ? <FloatingAgent /> : null}
        </div>

        {drawer ? (
          <button
            type="button"
            className="j-backdrop"
            onClick={() => setDrawer(null)}
            aria-label="بستن منو"
          />
        ) : null}

      </div>

      <nav className="j-mobile-nav" aria-label="ناوبری موبایل">
        <Link to="/app" className={location.pathname === '/app' ? 'active' : ''}>
          <Home size={19} /><span>خانه</span>
        </Link>
        <button
          type="button"
          className={toolsOpen ? 'active' : ''}
          onClick={() => setToolsOpen(true)}
          aria-haspopup="dialog"
        >
          <Menu size={19} /><span>ابزارها</span>
        </button>
        <button type="button" onClick={newThread}>
          <Sparkles size={19} /><span>ایجنت</span>
        </button>
        <Link to="/app/approvals" className={location.pathname.startsWith('/app/approvals') ? 'active' : ''}>
          <Bell size={19} /><span>تأیید</span>
          {pendingApprovals > 0 ? <span className="j-mobile-badge">{pendingApprovals}</span> : null}
        </Link>
        <Link to="/app/profile" className={location.pathname.startsWith('/app/profile') ? 'active' : ''}>
          <User size={19} /><span>حساب</span>
        </Link>
      </nav>

      {toolsOpen ? (
        <div className="j-tools-sheet-backdrop" role="presentation" onClick={() => setToolsOpen(false)}>
          <div className="j-tools-sheet" role="dialog" aria-modal="true" aria-label="همهٔ ابزارها" onClick={(event) => event.stopPropagation()}>
            <div className="j-tools-sheet-head">
              <div>
                <span className="j-eyebrow">ابزارهای جاریست</span>
                <strong>{isAllProjects ? 'همهٔ پروژه‌ها' : activeProject?.name}</strong>
              </div>
              <button type="button" className="j-icon-btn" onClick={() => setToolsOpen(false)} aria-label="بستن">
                <X size={18} />
              </button>
            </div>
            <div className="j-tools-sheet-grid">
              {workspaces.map((item) => (
                <Link
                  key={item.key}
                  to={item.to}
                  className={`j-tools-sheet-item ${workspace.key === item.key ? 'active' : ''}`}
                  onClick={() => setToolsOpen(false)}
                >
                  <span className="j-ws-icon"><item.icon size={21} variant="Broken" /></span>
                  <strong>{item.label}</strong>
                  <span>{item.short}</span>
                </Link>
              ))}
            </div>
            <Link to="/app/content" className="j-tools-sheet-global" onClick={() => setToolsOpen(false)}>
              محتوای عمومی <ArrowRight size={14} />
            </Link>
          </div>
        </div>
      ) : null}

      <PwaInstallPrompt />

      <CommandPalette open={paletteOpen} onClose={() => setPaletteOpen(false)} />

    </div>
  )
}
