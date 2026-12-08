import { useEffect, useRef, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import {
  ArrowRight,
  Brain,
  Check,
  ChevronLeft,
  Database,
  FileText,
  MoreHorizontal,
  PanelRight,
  Pencil,
  Pin,
  Plus,
  RefreshCw,
  Sparkles,
  Square,
  Trash2,
} from 'lucide-react'
import { useAgent, type AgentThread } from '../context/AgentContext'
import { modeOptionFor, modesForWorkspace, permissionLabel } from '../data/agentModes'
import { workspaceByKey } from '../data/workspaces'
import { AgentComposer } from './AgentComposer'
import { JaristCharacter } from './JaristCharacter'
import { Badge, CostChip, Modal } from './ui'

export function AgentChatView({ thread }: { thread: AgentThread }) {
  const navigate = useNavigate()
  const {
    messages,
    typing,
    lastPlan,
    approvePlan,
    dismissPlan,
    sendPrompt,
    createThread,
    setActiveThreadId,
    stopReply,
    retryLast,
    renameThread,
    togglePinThread,
    deleteThread,
  } = useAgent()
  const workspace = workspaceByKey(thread.workspace)
  const modes = modesForWorkspace(thread.workspace)
  const threadMode = modeOptionFor(thread.workspace, thread.modeId)
  const [contextOpen, setContextOpen] = useState(true)
  const [menuOpen, setMenuOpen] = useState(false)
  const [renameOpen, setRenameOpen] = useState(false)
  const [renameValue, setRenameValue] = useState(thread.title)
  const [deleteOpen, setDeleteOpen] = useState(false)
  const menuRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    if (!menuOpen) return
    const onPointerDown = (event: MouseEvent) => {
      if (!menuRef.current?.contains(event.target as Node)) setMenuOpen(false)
    }
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setMenuOpen(false)
    }
    document.addEventListener('mousedown', onPointerDown)
    document.addEventListener('keydown', onKeyDown)
    return () => {
      document.removeEventListener('mousedown', onPointerDown)
      document.removeEventListener('keydown', onKeyDown)
    }
  }, [menuOpen])
  const scrollRef = useRef<HTMLDivElement>(null)
  const empty = messages.length <= 1 && !typing && !lastPlan

  useEffect(() => {
    scrollRef.current?.scrollTo({ top: scrollRef.current.scrollHeight, behavior: 'smooth' })
  }, [messages, typing, lastPlan])

  const goDashboard = () => {
    setActiveThreadId(null)
    navigate(workspace.to)
  }

  const startNew = () => {
    void createThread(thread.workspace).then((id) => navigate(`/app/t/${id}`))
  }

  return (
    <div className="j-agent-page">
      <header className="j-agent-head">
        <div className="j-agent-crumbs">
          <Link to={workspace.to} className="j-agent-crumb-link">
            <ArrowRight size={15} />
            {workspace.short}
          </Link>
          <ChevronLeft size={13} className="j-agent-crumb-sep" />
          <strong>{thread.title}</strong>
          <Badge tone="brand">{threadMode.label}</Badge>
        </div>

        <div className="j-agent-actions">
          {typing ? (
            <button type="button" onClick={stopReply} aria-label="توقف"><Square size={13} /> <span>توقف</span></button>
          ) : messages.length > 1 ? (
            <button type="button" onClick={retryLast} aria-label="تلاش دوباره"><RefreshCw size={13} /> <span>تلاش دوباره</span></button>
          ) : null}
          <button type="button" onClick={startNew} aria-label="گفتگوی تازه"><Plus size={14} /> <span>گفتگوی تازه</span></button>
          <button
            type="button"
            className={`j-agent-context-toggle ${contextOpen ? 'active' : ''}`}
            aria-pressed={contextOpen}
            onClick={() => setContextOpen((value) => !value)}
          >
            <PanelRight size={14} /> <span>زمینه</span>
          </button>
          <button type="button" className="j-agent-dashboard" onClick={goDashboard} aria-label="بازگشت به داشبورد">
            <span>داشبورد</span> <ArrowRight size={14} />
          </button>
          <div className="j-agent-more-wrap" ref={menuRef}>
            <button
              type="button"
              className="j-agent-more"
              aria-haspopup="menu"
              aria-expanded={menuOpen}
              aria-label="گزینه‌های گفتگو"
              onClick={() => setMenuOpen((value) => !value)}
            >
              <MoreHorizontal size={16} />
            </button>
            {menuOpen ? (
              <div className="j-agent-menu" role="menu">
                <button type="button" role="menuitem" onClick={() => { setRenameValue(thread.title); setRenameOpen(true); setMenuOpen(false) }}>
                  <Pencil size={14} /> تغییر نام
                </button>
                <button type="button" role="menuitem" onClick={() => { togglePinThread(thread.id); setMenuOpen(false) }}>
                  <Pin size={14} /> {thread.pinned ? 'برداشتن پین' : 'پین کردن'}
                </button>
                <button type="button" role="menuitem" className="danger" onClick={() => { setDeleteOpen(true); setMenuOpen(false) }}>
                  <Trash2 size={14} /> حذف گفتگو
                </button>
              </div>
            ) : null}
          </div>
        </div>
      </header>

      <div className={`j-agent-layout ${contextOpen ? 'has-context' : ''}`}>
        <div className="j-agent-main">
          <div className="j-agent-scroll" ref={scrollRef}>
            <div className="j-agent-stream">
              {empty ? (
                <div className="j-agent-empty">
                  <JaristCharacter size={66} />
                  <h1>چه کاری در {workspace.label} انجام بدهم؟</h1>
                  <p>
                    حالت «{threadMode.label}» انتخاب شده: {threadMode.description}
                  </p>
                  <div className="j-agent-starters">
                    {modes.starters.map((prompt) => (
                      <button
                        key={prompt}
                        type="button"
                        onClick={() => sendPrompt(prompt, workspace.label)}
                      >
                        <span>{prompt}</span>
                        <ArrowRight size={14} />
                      </button>
                    ))}
                  </div>
                  <span className="j-agent-empty-hint">
                    برای تغییر نوع کار، از منوی حالت داخل کامپوزر استفاده کن.
                  </span>
                </div>
              ) : (
                messages.map((message, index) => (
                  <article key={message.id} className={`j-agent-turn ${message.role}`}>
                    <div className="j-agent-turn-head">
                      <span className="j-agent-avatar">
                        {message.role === 'agent' ? <JaristCharacter size={26} /> : <span>م</span>}
                      </span>
                      <strong>{message.role === 'agent' ? 'جاریست' : 'شما'}</strong>
                      {message.role === 'agent' && index === messages.length - 1 && typing ? (
                        <span className="j-agent-live">در حال نوشتن…</span>
                      ) : null}
                    </div>
                    <div className="j-agent-turn-body">
                      {message.text.split('\n').map((line, lineIndex) => (
                        <p key={lineIndex}>{line}</p>
                      ))}
                    </div>
                    {message.steps?.length ? (
                      <details className="j-agent-steps" open>
                        <summary>
                          <span><Sparkles size={13} /> مراحل انجام‌شده</span>
                          <span>{message.steps.length} مرحله</span>
                        </summary>
                        <ol>
                          {message.steps.map((step) => (
                            <li key={step}><Check size={12} /> {step}</li>
                          ))}
                        </ol>
                      </details>
                    ) : null}
                    {message.sources?.length ? (
                      <div className="j-agent-sources">
                        <FileText size={12} />
                        منابع:
                        {message.sources.map((source) => <span key={source}>{source}</span>)}
                      </div>
                    ) : null}
                  </article>
                ))
              )}

              {typing ? (
                <article className="j-agent-turn agent">
                  <div className="j-agent-turn-head">
                    <span className="j-agent-avatar"><JaristCharacter size={26} /></span>
                    <strong>جاریست</strong>
                  </div>
                  <div className="j-agent-typing" aria-label="جاریست در حال نوشتن است">
                    <span /><span /><span />
                  </div>
                </article>
              ) : null}

              {lastPlan ? (
                <div className="j-chat-plan j-agent-plan">
                  <div className="j-chat-plan-head">
                    <span className="j-chat-plan-icon"><Sparkles size={16} /></span>
                    <div>
                      <strong>{lastPlan.title}</strong>
                      <span>{lastPlan.steps.length} مرحله · ریسک {lastPlan.risk} · قابل بازگشت</span>
                    </div>
                    <CostChip credits={lastPlan.credits} />
                  </div>
                  <ol>
                    {lastPlan.steps.map((step) => <li key={step}>{step}</li>)}
                  </ol>
                  <div className="j-chat-plan-actions">
                    <button type="button" className="primary" onClick={approvePlan}>
                      <Check size={14} /> تأیید و اجرا
                    </button>
                    <button type="button" onClick={dismissPlan}>لغو</button>
                  </div>
                </div>
              ) : null}
            </div>
          </div>

          <div className="j-agent-composer">
            <AgentComposer workspaceKey={thread.workspace} label={workspace.label} autoFocus={empty} />
          </div>
        </div>

        {contextOpen ? (
          <aside className="j-agent-context" aria-label="زمینهٔ گفتگو">
            <div className="j-agent-context-head">
              <strong>زمینهٔ گفتگو</strong>
              <button type="button" onClick={() => setContextOpen(false)} aria-label="بستن زمینه">
                <ArrowRight size={14} />
              </button>
            </div>

            <section>
              <span className="j-agent-context-label">فضا</span>
              <div className="j-agent-context-card">
                <strong>{workspace.label}</strong>
                <span>{workspace.description}</span>
              </div>
            </section>

            <section>
              <span className="j-agent-context-label">حالت این گفتگو</span>
              <div className="j-agent-context-card">
                <strong>{threadMode.label}</strong>
                <span>{threadMode.description}</span>
                <Badge tone={threadMode.permission === 'read' ? 'neutral' : 'warning'}>
                  {permissionLabel[threadMode.permission]}
                </Badge>
              </div>
            </section>

            <section>
              <span className="j-agent-context-label"><Brain size={13} /> Brand Brain</span>
              <div className="j-agent-context-chips">
                <span>لحن: آرام و مطمئن</span>
                <span>مخاطب: خریدار خانگی</span>
                <span>پالت: Lime / Graphite</span>
              </div>
            </section>

            <section>
              <span className="j-agent-context-label"><Database size={13} /> دادهٔ متصل</span>
              <div className="j-agent-context-rows">
                <div><span>وردپرس</span><Badge tone="success">متصل</Badge></div>
                <div><span>Search Console</span><Badge tone="info">فایل ۳ آذر</Badge></div>
                <div><span>IndexNow</span><Badge tone="success">فعال</Badge></div>
              </div>
            </section>

            <section>
              <span className="j-agent-context-label"><FileText size={13} /> آخرین آرتیفکت</span>
              <div className="j-agent-context-empty">هنوز آرتیفکتی در این گفتگو ساخته نشده است.</div>
            </section>

            <p className="j-agent-context-note">
              هر تغییر روی سایت فقط با تأیید تو اعمال می‌شود و مسیر بازگشت دارد.
            </p>
          </aside>
        ) : null}
      </div>

      <Modal
        open={renameOpen}
        onClose={() => setRenameOpen(false)}
        title="تغییر نام گفتگو"
        footer={
          <>
            <button
              type="button"
              className="btn btn-primary btn-md"
              onClick={() => {
                renameThread(thread.id, renameValue)
                setRenameOpen(false)
              }}
              disabled={!renameValue.trim()}
            >
              ذخیره
            </button>
            <button type="button" className="btn btn-secondary btn-md" onClick={() => setRenameOpen(false)}>
              انصراف
            </button>
          </>
        }
      >
        <div className="field">
          <label htmlFor="thread-title">عنوان</label>
          <input id="thread-title" value={renameValue} onChange={(event) => setRenameValue(event.target.value)} autoFocus />
        </div>
      </Modal>

      <Modal
        open={deleteOpen}
        onClose={() => setDeleteOpen(false)}
        title="حذف گفتگو"
        footer={
          <>
            <button
              type="button"
              className="btn btn-danger btn-md"
              onClick={() => {
                deleteThread(thread.id)
                setDeleteOpen(false)
                navigate(workspace.to)
              }}
            >
              حذف کن
            </button>
            <button type="button" className="btn btn-secondary btn-md" onClick={() => setDeleteOpen(false)}>
              انصراف
            </button>
          </>
        }
      >
        <p className="muted">
          این گفتگو از تاریخچه حذف می‌شود. اجراها و تأییدهای ثبت‌شده روی سایت باقی می‌مانند.
        </p>
      </Modal>
    </div>
  )
}
