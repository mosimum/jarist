import { useEffect, useRef, useState } from 'react'
import { useLocation, useNavigate } from 'react-router-dom'
import { ArrowUp, Sparkles, X } from 'lucide-react'
import { useAgent } from '../context/AgentContext'
import { agentContextForPath } from '../data/agentContext'
import { defaultModeFor } from '../data/agentModes'
import { workspaceFromPath } from '../data/workspaces'
import { JaristCharacter } from './JaristCharacter'

export function FloatingAgent() {
  const location = useLocation()
  const navigate = useNavigate()
  const { sendNewPrompt, createThread } = useAgent()
  const [open, setOpen] = useState(false)
  const [draft, setDraft] = useState('')
  const wrapRef = useRef<HTMLDivElement>(null)
  const inputRef = useRef<HTMLTextAreaElement>(null)
  const workspace = workspaceFromPath(location.pathname)
  const pageContext = agentContextForPath(location.pathname)
  const mode = defaultModeFor(workspace.key)

  useEffect(() => {
    setOpen(false)
  }, [location.pathname])

  useEffect(() => {
    const onKeyDown = (event: KeyboardEvent) => {
      const target = event.target as HTMLElement | null
      const typing = target?.tagName === 'INPUT' || target?.tagName === 'TEXTAREA' || target?.isContentEditable
      if (event.key === '/' && !typing && !event.ctrlKey && !event.metaKey) {
        event.preventDefault()
        setOpen(true)
      }
    }
    document.addEventListener('keydown', onKeyDown)
    return () => document.removeEventListener('keydown', onKeyDown)
  }, [])

  useEffect(() => {
    if (!open) return
    const onPointerDown = (event: MouseEvent) => {
      if (!wrapRef.current?.contains(event.target as Node)) setOpen(false)
    }
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setOpen(false)
    }
    document.addEventListener('mousedown', onPointerDown)
    document.addEventListener('keydown', onKeyDown)
    const timer = window.setTimeout(() => inputRef.current?.focus(), 80)
    return () => {
      document.removeEventListener('mousedown', onPointerDown)
      document.removeEventListener('keydown', onKeyDown)
      window.clearTimeout(timer)
    }
  }, [open])

  const start = (text: string) => {
    const trimmed = text.trim()
    if (!trimmed) return
    setDraft('')
    setOpen(false)
    void sendNewPrompt(workspace.key, trimmed, pageContext.label, mode.id).then((id) => {
      navigate(`/app/t/${id}`)
    })
  }

  const startFull = () => {
    setOpen(false)
    void createThread(workspace.key, { modeId: mode.id }).then((id) => {
      navigate(`/app/t/${id}`)
    })
  }

  return (
    <div className={`j-float ${open ? 'is-open' : ''}`} ref={wrapRef}>
      {open ? (
        <div className="j-float-panel" role="dialog" aria-label="پرسش سریع از جاریست">
          <div className="j-float-head">
            <span className="j-float-avatar"><JaristCharacter size={34} /></span>
            <div>
              <strong>از جاریست بپرس</strong>
              <span>{pageContext.workspace} · {pageContext.label}</span>
            </div>
            <button type="button" onClick={() => setOpen(false)} aria-label="بستن">
              <X size={15} />
            </button>
          </div>

          <div className="j-float-mode">
            <Sparkles size={13} />
            حالت: <strong>{mode.label}</strong>
          </div>

          <div className="j-float-suggestions">
            {pageContext.prompts.slice(0, 3).map((prompt) => (
              <button key={prompt} type="button" onClick={() => start(prompt)}>
                {prompt}
              </button>
            ))}
          </div>

          <form
            className="j-float-form"
            onSubmit={(event) => {
              event.preventDefault()
              start(draft)
            }}
          >
            <textarea
              ref={inputRef}
              rows={2}
              value={draft}
              onChange={(event) => setDraft(event.target.value)}
              onKeyDown={(event) => {
                if (event.key === 'Enter' && !event.shiftKey) {
                  event.preventDefault()
                  start(draft)
                }
              }}
              placeholder={`سؤالت از ${pageContext.label}…`}
              aria-label="سؤال سریع"
            />
            <div className="j-float-form-foot">
              <button type="button" className="j-float-full" onClick={startFull}>گفتگوی کامل</button>
              <button type="submit" disabled={!draft.trim()} aria-label="ارسال سؤال">
                <ArrowUp size={16} />
              </button>
            </div>
          </form>
        </div>
      ) : null}

      <button
        type="button"
        className="j-float-btn"
        aria-label="پرسش سریع از جاریست"
        aria-expanded={open}
        onClick={() => setOpen((value) => !value)}
      >
        <JaristCharacter size={46} />
        <span className="j-float-dot" />
      </button>
    </div>
  )
}
