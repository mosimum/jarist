import { useMemo, useState } from 'react'
import { Link } from 'react-router-dom'
import { ArrowLeft, Home2, MessageText1, SearchNormal1 } from 'iconsax-react'
import { Plus, X } from 'lucide-react'
import type { AppThread } from '../data/threads'
import { homeWorkspace, workspaces, type WorkspaceKey } from '../data/workspaces'

interface ThreadListProps {
  workspace: WorkspaceKey
  threads: AppThread[]
  activeProjectId?: string | null
  isAllProjects?: boolean
  projectName?: string
  activeThreadId?: string | null
  dashboardActive?: boolean
  onDashboard: () => void
  onSelect: (thread: AppThread) => void
  onNew: () => void
  onClose?: () => void
  className?: string
}

export function ThreadList({
  workspace,
  threads,
  activeProjectId,
  isAllProjects = false,
  projectName,
  activeThreadId,
  dashboardActive = false,
  onDashboard,
  onSelect,
  onNew,
  onClose,
  className = '',
}: ThreadListProps) {
  const [query, setQuery] = useState('')
  const workspaceInfo = workspace === 'home'
    ? homeWorkspace
    : workspaces.find((item) => item.key === workspace) ?? homeWorkspace

  const visible = useMemo(() => {
    const q = query.trim()
    const list = threads.filter((thread) => {
      if (workspace !== 'home' && thread.workspace !== workspace) return false
      if (isAllProjects) return true
      const threadProject = thread.projectId ?? null
      if (workspace === 'content' || workspace === 'workflow') {
        return thread.projectId === null || threadProject === activeProjectId
      }
      return threadProject === activeProjectId
    })
    if (!q) return list
    return list.filter((thread) => `${thread.title} ${thread.snippet}`.includes(q))
  }, [threads, workspace, query, activeProjectId, isAllProjects])

  const pinned = visible.filter((thread) => thread.pinned)
  const recent = visible.filter((thread) => !thread.pinned)

  return (
    <aside className={`j-threads ${className}`} aria-label="تاریخچهٔ گفتگو">
      <div className="j-threads-head">
        <div>
          <span className="j-eyebrow">فضای کاری</span>
          <strong>{workspaceInfo.label}</strong>
          <span className="j-threads-project">{projectName ?? 'همهٔ پروژه‌ها'}</span>
        </div>
        {onClose ? (
          <button type="button" className="j-icon-btn j-mobile-only" onClick={onClose} aria-label="بستن گفتگوها">
            <X size={17} />
          </button>
        ) : null}
      </div>

      <button type="button" className="j-threads-new" onClick={onNew}>
        <Plus size={17} />
        <span>گفت‌وگوی تازه</span>
      </button>

      <div className="j-thread-search">
        <SearchNormal1 size={16} variant="Broken" />
        <input
          value={query}
          onChange={(event) => setQuery(event.target.value)}
          placeholder="جست‌وجو در گفتگوها…"
          aria-label="جست‌وجو در گفتگوها"
        />
      </div>

      <div className="j-thread-scroll">
        <button
          type="button"
          className={`j-thread-dash ${dashboardActive ? 'active' : ''}`}
          aria-current={dashboardActive ? 'page' : undefined}
          onClick={onDashboard}
        >
          <span className="j-thread-dash-icon"><Home2 size={17} variant="Broken" /></span>
          <span className="j-thread-dash-body">
            <span className="j-thread-dash-eyebrow">{isAllProjects ? 'نمای کلی' : 'داشبورد'}</span>
            <strong>{workspaceInfo.label}</strong>
            <em>{isAllProjects ? 'همهٔ پروژه‌ها' : `${projectName ?? 'پروژه'} · ${workspaceInfo.label}`}</em>
          </span>
          <ArrowLeft size={14} />
        </button>

        {pinned.length > 0 ? (
          <>
            <span className="j-thread-section">گفتگوهای پین‌شده</span>
            {pinned.map((thread) => (
              <ThreadItem
                key={thread.id}
                thread={thread}
                active={thread.id === activeThreadId}
                onClick={() => onSelect(thread)}
              />
            ))}
          </>
        ) : null}

        {recent.length > 0 ? (
          <>
            <span className="j-thread-section">اخیر</span>
            {recent.map((thread) => (
              <ThreadItem
                key={thread.id}
                thread={thread}
                active={thread.id === activeThreadId}
                onClick={() => onSelect(thread)}
              />
            ))}
          </>
        ) : null}

        {visible.length === 0 ? (
          <div className="j-thread-empty">
            <MessageText1 size={22} variant="Broken" />
            <span>{query ? 'گفتگویی با این جست‌وجو نیست.' : 'هنوز گفتگویی در این فضا نیست.'}</span>
            <button type="button" onClick={onNew}>گفت‌وگوی تازه</button>
          </div>
        ) : null}
      </div>

      <div className="j-threads-foot">
        <Link to="/app/threads" className="j-text-link">
          همهٔ گفتگوها <ArrowLeft size={15} variant="Broken" />
        </Link>
      </div>
    </aside>
  )
}

function ThreadItem({
  thread,
  active,
  onClick,
}: {
  thread: AppThread
  active: boolean
  onClick: () => void
}) {
  return (
    <button
      type="button"
      className={`j-thread ${active ? 'active' : ''}`}
      aria-current={active ? 'page' : undefined}
      onClick={onClick}
    >
      <span className="j-thread-icon"><MessageText1 size={16} variant="Broken" /></span>
      <span className="j-thread-body">
        <strong>{thread.title}</strong>
        <span>{thread.snippet}</span>
      </span>
      <span className="j-thread-time">{thread.time}</span>
    </button>
  )
}
