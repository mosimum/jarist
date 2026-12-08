import { useCallback, useEffect, useRef, useState } from 'react'
import { createPortal } from 'react-dom'
import { useLocation, useNavigate } from 'react-router-dom'
import { Check, ChevronDown, Layers3, Plus, Search, Settings2 } from 'lucide-react'
import { useProject, type ProjectType } from '../context/ProjectContext'
import { useAgent } from '../context/AgentContext'
import { Modal } from './ui'

const projectTypes: ProjectType[] = ['فروشگاه', 'خدمات', 'محتوا', 'برند', 'مشتری']

export function ProjectSwitcher() {
  const navigate = useNavigate()
  const location = useLocation()
  const { projects, activeProject, isAllProjects, selectProject, createProject } = useProject()
  const { setActiveThreadId } = useAgent()
  const [open, setOpen] = useState(false)
  const [createOpen, setCreateOpen] = useState(false)
  const [query, setQuery] = useState('')
  const [name, setName] = useState('')
  const [type, setType] = useState<ProjectType>('فروشگاه')
  const [site, setSite] = useState('')
  const [industry, setIndustry] = useState('')
  const wrapRef = useRef<HTMLDivElement>(null)
  const triggerRef = useRef<HTMLButtonElement>(null)
  const menuRef = useRef<HTMLDivElement>(null)
  const [menuPos, setMenuPos] = useState<{ top?: number; bottom?: number; right: number; width: number; maxHeight: number } | null>(null)

  const updateMenuPosition = useCallback(() => {
    const rect = triggerRef.current?.getBoundingClientRect()
    if (!rect) return

    const width = Math.min(360, window.innerWidth - 24)
    const right = Math.max(12, window.innerWidth - rect.right)
    const spaceBelow = window.innerHeight - rect.bottom - 12
    const spaceAbove = rect.top - 12
    const openUp = spaceBelow < 280 && spaceAbove > spaceBelow
    const available = openUp ? spaceAbove : spaceBelow

    setMenuPos({
      ...(openUp ? { bottom: window.innerHeight - rect.top + 8 } : { top: rect.bottom + 8 }),
      right,
      width,
      maxHeight: Math.max(180, Math.min(520, available)),
    })
  }, [])

  useEffect(() => {
    if (!open) return
    updateMenuPosition()
    const onPointerDown = (event: MouseEvent) => {
      const target = event.target as Node
      if (!wrapRef.current?.contains(target) && !menuRef.current?.contains(target)) setOpen(false)
    }
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setOpen(false)
    }
    const onWindowChange = () => updateMenuPosition()
    document.addEventListener('mousedown', onPointerDown)
    document.addEventListener('keydown', onKeyDown)
    window.addEventListener('resize', onWindowChange)
    window.addEventListener('scroll', onWindowChange, true)
    return () => {
      document.removeEventListener('mousedown', onPointerDown)
      document.removeEventListener('keydown', onKeyDown)
      window.removeEventListener('resize', onWindowChange)
      window.removeEventListener('scroll', onWindowChange, true)
    }
  }, [open, updateMenuPosition])

  const targetAfterSwitch = () => {
    const path = location.pathname
    return path.startsWith('/app/') && !path.startsWith('/app/t/') ? path : '/app'
  }

  const choose = (id: string | null) => {
    selectProject(id)
    setActiveThreadId(null)
    setOpen(false)
    setQuery('')
    navigate(targetAfterSwitch())
  }

  const submit = () => {
    if (!name.trim()) return
    const payload = { name, type, site, industry }
    setActiveThreadId(null)
    setCreateOpen(false)
    setOpen(false)
    setName('')
    setSite('')
    setIndustry('')
    void createProject(payload).then(() => navigate('/app'))
  }

  const visible = projects.filter((project) =>
    `${project.name} ${project.site ?? ''} ${project.type}`.includes(query.trim()),
  )

  return (
    <div className="j-project-wrap" ref={wrapRef}>
      <button
        type="button"
        ref={triggerRef}
        className="j-project-trigger"
        aria-haspopup="menu"
        aria-expanded={open}
        onClick={() => setOpen((value) => !value)}
      >
        <span
          className="j-project-avatar"
          style={{ background: activeProject?.color ?? 'var(--surface)' }}
        >
          {isAllProjects ? <Layers3 size={16} /> : activeProject?.initials}
        </span>
        <span className="j-project-copy">
          <span className="j-project-eyebrow">پروژه</span>
          <strong>{isAllProjects ? 'همهٔ پروژه‌ها' : activeProject?.name ?? 'انتخاب پروژه'}</strong>
          <span className="j-project-site">
            {isAllProjects ? `${projects.length} پروژه` : activeProject?.site ?? 'بدون سایت'}
          </span>
        </span>
        <ChevronDown size={14} />
      </button>

      {open && menuPos ? createPortal(
        <div
          ref={menuRef}
          className="j-project-menu"
          role="menu"
          aria-label="انتخاب پروژه"
          style={{
            position: 'fixed',
            top: menuPos.top,
            bottom: menuPos.bottom,
            right: menuPos.right,
            left: 'auto',
            width: menuPos.width,
            maxHeight: menuPos.maxHeight,
          }}
        >
          <div className="j-project-search">
            <Search size={15} />
            <input
              value={query}
              onChange={(event) => setQuery(event.target.value)}
              placeholder="جست‌وجوی پروژه…"
              aria-label="جست‌وجوی پروژه"
            />
          </div>

          <button
            type="button"
            role="menuitem"
            className={`j-project-option all ${isAllProjects ? 'active' : ''}`}
            onClick={() => choose(null)}
          >
            <span className="j-project-option-icon"><Layers3 size={16} /></span>
            <span><strong>همهٔ پروژه‌ها</strong><em>نمای کلی کسب‌وکار و مشتری‌ها</em></span>
            {isAllProjects ? <Check size={14} /> : null}
          </button>

          <div className="j-project-divider" />
          <span className="j-project-label">پروژه‌ها</span>

          {visible.map((project) => (
            <button
              key={project.id}
              type="button"
              role="menuitem"
              className={`j-project-option ${project.id === activeProject?.id ? 'active' : ''}`}
              onClick={() => choose(project.id)}
            >
              <span className="j-project-option-icon" style={{ background: project.color }}>
                {project.initials}
              </span>
              <span>
                <strong>{project.name}</strong>
                <em>{project.site ?? 'بدون سایت'} · {project.type}</em>
              </span>
              {project.id === activeProject?.id ? <Check size={14} /> : null}
            </button>
          ))}

          {visible.length === 0 ? <div className="j-project-empty">پروژه‌ای پیدا نشد.</div> : null}

          <div className="j-project-divider" />
          <button type="button" role="menuitem" className="j-project-action" onClick={() => { setOpen(false); setCreateOpen(true) }}>
            <Plus size={15} /> پروژهٔ تازه
          </button>
          <button type="button" role="menuitem" className="j-project-action" onClick={() => { setOpen(false); navigate('/app/settings') }}>
            <Settings2 size={15} /> مدیریت پروژه‌ها
          </button>
        </div>
      , document.body) : null}

      <Modal
        open={createOpen}
        onClose={() => setCreateOpen(false)}
        title="پروژهٔ تازه"
        footer={
          <>
            <button type="button" className="btn btn-primary btn-md" onClick={submit} disabled={!name.trim()}>
              ساخت پروژه
            </button>
            <button type="button" className="btn btn-secondary btn-md" onClick={() => setCreateOpen(false)}>
              انصراف
            </button>
          </>
        }
      >
        <div className="j-project-form">
          <div className="field">
            <label htmlFor="project-name">نام پروژه / کسب‌وکار</label>
            <input
              id="project-name"
              value={name}
              onChange={(event) => setName(event.target.value)}
              placeholder="مثلاً فروشگاه آرام"
              autoFocus
            />
          </div>
          <div className="field">
            <label htmlFor="project-type">نوع</label>
            <select id="project-type" value={type} onChange={(event) => setType(event.target.value as ProjectType)}>
              {projectTypes.map((item) => <option key={item} value={item}>{item}</option>)}
            </select>
          </div>
          <div className="field">
            <label htmlFor="project-site">آدرس سایت (اختیاری)</label>
            <input
              id="project-site"
              value={site}
              onChange={(event) => setSite(event.target.value)}
              placeholder="example.com"
              dir="ltr"
            />
          </div>
          <div className="field">
            <label htmlFor="project-industry">صنعت (اختیاری)</label>
            <input
              id="project-industry"
              value={industry}
              onChange={(event) => setIndustry(event.target.value)}
              placeholder="لوازم خانگی"
            />
          </div>
          <p className="muted small">
            اگر سایت نداری هم می‌توانی پروژه بسازی؛ محتوا، برندینگ و ورک‌فلو بدون سایت هم کار می‌کنند.
          </p>
        </div>
      </Modal>
    </div>
  )
}
