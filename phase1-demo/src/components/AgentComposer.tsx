import { useEffect, useRef, useState } from 'react'
import { ArrowUp, Check, ChevronDown, Paperclip, X } from 'lucide-react'
import { useAgent } from '../context/AgentContext'
import { modesForWorkspace, permissionLabel } from '../data/agentModes'
import type { WorkspaceKey } from '../data/workspaces'

export function AgentComposer({
  workspaceKey,
  label,
  autoFocus = false,
}: {
  workspaceKey: WorkspaceKey
  label: string
  autoFocus?: boolean
}) {
  const { mode, modeOption, setMode, sendPrompt } = useAgent()
  const [draft, setDraft] = useState('')
  const [focused, setFocused] = useState(false)
  const [attachment, setAttachment] = useState<string | null>(null)
  const [menuOpen, setMenuOpen] = useState(false)
  const inputRef = useRef<HTMLTextAreaElement>(null)
  const fileRef = useRef<HTMLInputElement>(null)
  const modeWrapRef = useRef<HTMLDivElement>(null)
  const modes = modesForWorkspace(workspaceKey)

  useEffect(() => {
    if (!autoFocus || window.innerWidth < 820) return
    const timer = window.setTimeout(() => inputRef.current?.focus(), 120)
    return () => window.clearTimeout(timer)
  }, [autoFocus])

  useEffect(() => {
    if (!menuOpen) return
    const onPointerDown = (event: MouseEvent) => {
      if (!modeWrapRef.current?.contains(event.target as Node)) setMenuOpen(false)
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

  useEffect(() => {
    const onKeyDown = (event: KeyboardEvent) => {
      const target = event.target as HTMLElement | null
      const typing = target?.tagName === 'INPUT' || target?.tagName === 'TEXTAREA' || target?.isContentEditable
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') return
      if (event.key === '/' && !typing && !menuOpen) {
        event.preventDefault()
        inputRef.current?.focus()
      }
    }
    window.addEventListener('keydown', onKeyDown)
    return () => window.removeEventListener('keydown', onKeyDown)
  }, [menuOpen])

  const autoSize = () => {
    const input = inputRef.current
    if (!input) return
    input.style.height = 'auto'
    input.style.height = `${Math.min(input.scrollHeight, 180)}px`
  }

  const submit = () => {
    const text = draft.trim()
    if (!text) return
    const payload = attachment ? `${text}\n📎 پیوست: ${attachment}` : text
    sendPrompt(payload, label)
    setDraft('')
    setAttachment(null)
    setFocused(false)
    setMenuOpen(false)
    if (inputRef.current) inputRef.current.style.height = 'auto'
  }

  const pickMode = (id: string) => {
    setMode(id)
    setMenuOpen(false)
    inputRef.current?.focus()
  }

  return (
    <div className={`j-composer j-composer-inline ${focused ? 'is-focused' : ''}`}>
      {attachment ? (
        <div className="j-composer-attachment">
          <Paperclip size={13} />
          <span>{attachment}</span>
          <button type="button" onClick={() => setAttachment(null)} aria-label="حذف پیوست">
            <X size={13} />
          </button>
        </div>
      ) : null}

      <form
        className="j-composer-bar"
        onSubmit={(event) => {
          event.preventDefault()
          submit()
        }}
      >
        <div className="j-composer-input-wrap">
          <div className="j-composer-meta">
            <span className="j-composer-context">{label}</span>
          </div>
          <textarea
            ref={inputRef}
            rows={1}
            value={draft}
            onChange={(event) => { setDraft(event.target.value); autoSize() }}
            onFocus={() => setFocused(true)}
            onBlur={() => setFocused(false)}
            onKeyDown={(event) => {
              if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault()
                submit()
              }
            }}
            placeholder={`پیامت را برای ${label} بنویس…`}
            aria-label="پرامپت به جاریست"
          />
          <div className="j-composer-toolbar">
            <div className="j-mode-wrap" ref={modeWrapRef}>
              <button
                type="button"
                className="j-mode-trigger"
                aria-haspopup="listbox"
                aria-expanded={menuOpen}
                aria-label={`حالت کار: ${modeOption.label}`}
                title="نوع کار این پیام"
                onClick={() => setMenuOpen((value) => !value)}
              >
                <span>{modeOption.label}</span>
                <ChevronDown size={13} />
              </button>
              {menuOpen ? (
                <div className="j-mode-menu" role="listbox" aria-label="نوع کار">
                  <div className="j-mode-menu-head">
                    <strong>این پیام چه نوع کاری باشد؟</strong>
                    <span>حالت را هر زمان می‌توانی عوض کنی.</span>
                  </div>
                  {modes.options.map((option) => (
                    <button
                      key={option.id}
                      type="button"
                      role="option"
                      aria-selected={option.id === mode}
                      className={`j-mode-option ${option.id === mode ? 'active' : ''}`}
                      onClick={() => pickMode(option.id)}
                    >
                      <span className="j-mode-option-body">
                        <strong>{option.label}</strong>
                        <span>{option.description}</span>
                      </span>
                      <span className={`j-mode-perm ${option.permission}`}>{permissionLabel[option.permission]}</span>
                      {option.id === mode ? <Check size={14} className="j-mode-check" /> : null}
                    </button>
                  ))}
                </div>
              ) : null}
            </div>

            <div className="j-composer-actions">
              <button
                type="button"
                className="j-composer-attach"
                onClick={() => fileRef.current?.click()}
                aria-label="پیوست"
              >
                <Paperclip size={17} />
              </button>
              <input
                ref={fileRef}
                type="file"
                className="j-composer-file"
                onChange={(event) => {
                  const file = event.target.files?.[0]
                  if (file) setAttachment(file.name)
                  event.target.value = ''
                }}
              />
              <button type="submit" className="j-composer-send" disabled={!draft.trim()} aria-label="ارسال">
                <ArrowUp size={18} />
              </button>
            </div>
          </div>
        </div>
      </form>

      <div className="j-composer-hint">
        <span>Enter ارسال · Shift+Enter خط جدید</span>
        <span><kbd>Ctrl</kbd> + <kbd>K</kbd> جست‌وجو · <kbd>/</kbd> فوکوس</span>
      </div>
    </div>
  )
}
