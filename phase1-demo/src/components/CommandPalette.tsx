import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { useLocation, useNavigate } from 'react-router-dom'
import { ArrowLeft, Search } from 'lucide-react'
import { useAgent } from '../context/AgentContext'
import { workspaceByKey, workspaceFromPath, workspaces } from '../data/workspaces'

interface PaletteItem {
  label: string
  hint: string
  to?: string
  action?: 'new-chat'
}

const baseItems: PaletteItem[] = [
  { label: 'خانه', hint: 'داشبورد', to: '/app' },
  ...workspaces.map((workspace) => ({
    label: workspace.label,
    hint: 'ورک‌اسپیس',
    to: workspace.to,
  })),
  { label: 'تاریخچهٔ گفتگو', hint: 'Threads', to: '/app/threads' },
  { label: 'مغز برند', hint: 'Brand Brain', to: '/app/brand' },
  { label: 'کتابخانه', hint: 'Assets', to: '/app/library' },
  { label: 'تأییدها', hint: 'Approvals', to: '/app/approvals' },
  { label: 'کیف پول', hint: 'Wallet', to: '/app/wallet' },
  { label: 'تنظیمات', hint: 'Settings', to: '/app/settings' },
  { label: 'قیمت‌گذاری', hint: 'Pricing', to: '/pricing' },
  { label: 'گفت‌وگوی تازه با جاریست', hint: 'Chat', action: 'new-chat' },
]

export function CommandPalette({ open, onClose }: { open: boolean; onClose: () => void }) {
  const navigate = useNavigate()
  const location = useLocation()
  const { threads } = useAgent()
  const threadId = location.pathname.startsWith('/app/t/') ? location.pathname.split('/t/')[1] : null
  const routeThread = threadId ? threads.find((thread) => thread.id === threadId) : null
  const workspace = routeThread
    ? workspaceByKey(routeThread.workspace)
    : workspaceFromPath(location.pathname)
  const [query, setQuery] = useState('')
  const [index, setIndex] = useState(0)
  const inputRef = useRef<HTMLInputElement>(null)
  const openNewChat = useCallback(
    () => navigate(`/app/t/new?space=${workspace.key}`),
    [navigate, workspace.key],
  )

  const items = useMemo(() => {
    const q = query.trim()
    if (!q) return baseItems
    return baseItems.filter((item) => `${item.label} ${item.hint}`.includes(q))
  }, [query])

  useEffect(() => {
    if (!open) return
    setQuery('')
    setIndex(0)
    const timer = window.setTimeout(() => inputRef.current?.focus(), 40)
    return () => window.clearTimeout(timer)
  }, [open])

  useEffect(() => {
    if (!open) return
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') onClose()
      if (event.key === 'ArrowDown') {
        event.preventDefault()
        setIndex((value) => Math.min(items.length - 1, value + 1))
      }
      if (event.key === 'ArrowUp') {
        event.preventDefault()
        setIndex((value) => Math.max(0, value - 1))
      }
      if (event.key === 'Enter') {
        event.preventDefault()
        const item = items[index]
        if (!item) return
        if (item.action === 'new-chat') openNewChat()
        if (item.to) navigate(item.to)
        onClose()
      }
    }
    document.addEventListener('keydown', onKeyDown)
    return () => document.removeEventListener('keydown', onKeyDown)
  }, [open, items, index, navigate, openNewChat, onClose])

  if (!open) return null

  return (
    <div className="j-command-backdrop" role="presentation" onClick={onClose}>
      <div
        className="j-command"
        role="dialog"
        aria-label="جست‌وجوی سراسری"
        onClick={(event) => event.stopPropagation()}
      >
        <div className="j-command-head">
          <Search size={18} />
          <input
            ref={inputRef}
            value={query}
            onChange={(event) => { setQuery(event.target.value); setIndex(0) }}
            placeholder="جست‌وجو در صفحات، ورک‌اسپیس‌ها و ابزارها…"
            aria-label="جست‌وجو"
          />
          <kbd>Esc</kbd>
        </div>
        <div className="j-command-list">
          {items.map((item, itemIndex) => (
            <button
              key={`${item.label}-${item.hint}`}
              type="button"
              className={itemIndex === index ? 'active' : ''}
              onMouseEnter={() => setIndex(itemIndex)}
              onClick={() => {
                if (item.action === 'new-chat') openNewChat()
                if (item.to) navigate(item.to)
                onClose()
              }}
            >
              <span>{item.label}</span>
              <small>{item.hint}</small>
              <ArrowLeft size={14} />
            </button>
          ))}
          {items.length === 0 ? <div className="j-command-empty">نتیجه‌ای پیدا نشد.</div> : null}
        </div>
      </div>
    </div>
  )
}
