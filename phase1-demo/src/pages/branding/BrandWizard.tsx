import { useEffect, useMemo, useState } from 'react'
import {
  ArrowLeft,
  ArrowRight,
  Clock,
  CloseCircle,
  MagicStar,
  Save2,
  Send2,
  TickCircle,
} from 'iconsax-react'
import type { BrandQuestion, BrandState, HintPayload } from './types'
import { faNum } from './helpers'

interface AnswerInput {
  key: string
  value: unknown
  skipped?: boolean
}

interface ChatMessage {
  role: 'user' | 'assistant'
  text: string
}

interface ColorPalette {
  name: string
  colors: string[]
  why?: string
}

interface Props {
  state: BrandState
  busy: boolean
  onSave: (answers: AnswerInput[]) => Promise<BrandState | null>
  onSkip: (key: string) => Promise<BrandState | null>
  onHint: (key: string) => Promise<HintPayload | null>
  onChat: (key: string, message: string) => Promise<string | null>
  onColors: (key: string) => Promise<ColorPalette[]>
}

export function BrandWizard({ state, busy, onSave, onSkip, onHint, onChat, onColors }: Props) {
  const [override, setOverride] = useState<string | null>(null)
  const [history, setHistory] = useState<string[]>([])
  const [value, setValue] = useState<unknown>(null)
  const [text, setText] = useState('')
  const [status, setStatus] = useState('')
  const [custom, setCustom] = useState('')
  const [hint, setHint] = useState<HintPayload | null>(null)
  const [hintLoading, setHintLoading] = useState(false)
  const [saving, setSaving] = useState(false)
  const [chatOpen, setChatOpen] = useState(false)
  const [chatInput, setChatInput] = useState('')
  const [chatBusy, setChatBusy] = useState(false)
  const [chatMessages, setChatMessages] = useState<ChatMessage[]>([])
  const [palettes, setPalettes] = useState<ColorPalette[]>([])
  const [paletteLoading, setPaletteLoading] = useState(false)
  const [colors, setColors] = useState<string[]>([])
  const [colorInput, setColorInput] = useState('')
  const [vocab, setVocab] = useState<{ allowed: string; banned: string }>({ allowed: '', banned: '' })
  const [contact, setContact] = useState({ phone: '', email: '', website: '', address: '', socials: '' })

  const questions = useMemo(() => {
    const map = new Map<string, BrandQuestion>()
    for (const question of state.questions ?? []) map.set(question.key, question)
    for (const question of state.ai_questions ?? []) map.set(question.key, question)
    return map
  }, [state.questions, state.ai_questions])

  const key = override ?? state.question?.key ?? null
  const question = key ? questions.get(key) ?? state.question : null
  const chapter = state.chapters.find((item) => item.key === question?.chapter)
  const answer = key ? state.answers[key] : undefined

  useEffect(() => {
    if (!question) return

    const raw = answer?.value
    setCustom('')
    setText('')
    setChatMessages([])
    setHint(null)
    setPalettes([])

    if (question.type === 'text_with_status') {
      const data = (raw && typeof raw === 'object' ? raw : {}) as { status?: string; text?: string }
      setStatus(data.status ?? (question.status_options ? Object.keys(question.status_options)[0] : 'has'))
      setText(data.text ?? '')
      setValue(data)
      return
    }

    if (question.type === 'multi') {
      setValue(Array.isArray(raw) ? raw : [])
      return
    }

    if (question.type === 'color') {
      setColors(Array.isArray(raw) ? (raw as string[]) : [])
      setValue(Array.isArray(raw) ? raw : [])
      return
    }

    if (question.type === 'vocabulary') {
      const data = (raw && typeof raw === 'object' ? raw : {}) as { allowed?: string[]; banned?: string[] }
      setVocab({ allowed: (data.allowed ?? []).join('، '), banned: (data.banned ?? []).join('، ') })
      setValue(data)
      return
    }

    if (question.type === 'contact') {
      const data = (raw && typeof raw === 'object' ? raw : {}) as Record<string, unknown>
      setContact({
        phone: String(data.phone ?? ''),
        email: String(data.email ?? ''),
        website: String(data.website ?? ''),
        address: String(data.address ?? ''),
        socials: Array.isArray(data.socials) ? (data.socials as string[]).join('، ') : String(data.socials ?? ''),
      })
      setValue(data)
      return
    }

    if (question.type === 'single' && raw && typeof raw === 'object') {
      const data = raw as { option?: string; text?: string }
      if (data.option === 'other') {
        setValue('other')
        setCustom(data.text ?? '')
        return
      }
    }

    setValue(typeof raw === 'string' ? raw : '')
    setText(typeof raw === 'string' ? raw : '')
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [question?.key])

  const selectedValues = Array.isArray(value) ? (value as string[]) : []
  const options = question?.options ?? {}
  const isOther = value === 'other' || (typeof value === 'object' && value !== null && (value as { option?: string }).option === 'other')

  const persist = async (nextValue: unknown, advance = true) => {
    if (!question || saving) return
    setSaving(true)
    const next = await onSave([{ key: question.key, value: nextValue }])
    setSaving(false)
    if (!next) return

    if (advance) {
      setHistory((prev) => (prev.includes(question.key) ? prev : [...prev, question.key]))
      setOverride(null)
    }
  }

  const submit = async () => {
    if (!question) return

    if (question.type === 'text_with_status') {
      await persist({ status: status || 'has', text: text.trim() })
      return
    }

    if (question.type === 'multi') {
      await persist(selectedValues)
      return
    }

    if (question.type === 'color') {
      await persist(colors)
      return
    }

    if (question.type === 'vocabulary') {
      await persist({
        allowed: vocab.allowed.split(/[،,\n]/).map((item) => item.trim()).filter(Boolean),
        banned: vocab.banned.split(/[،,\n]/).map((item) => item.trim()).filter(Boolean),
      })
      return
    }

    if (question.type === 'contact') {
      await persist({
        ...contact,
        socials: contact.socials.split(/[،,\n]/).map((item) => item.trim()).filter(Boolean),
      })
      return
    }

    if (question.type === 'single' && isOther) {
      await persist({ option: 'other', text: custom.trim() })
      return
    }

    await persist(typeof value === 'string' ? value.trim() : value)
  }

  const selectSingle = async (optionKey: string) => {
    setValue(optionKey)
    setCustom('')
    if (optionKey === 'other') return
    await persist(optionKey)
  }

  const toggleMulti = (optionKey: string) => {
    if (question?.exclusive?.includes(optionKey)) {
      setValue([optionKey])
      return
    }

    const withoutExclusive = selectedValues.filter((item) => !question?.exclusive?.includes(item))
    const next = withoutExclusive.includes(optionKey)
      ? withoutExclusive.filter((item) => item !== optionKey)
      : [...withoutExclusive, optionKey]
    setValue(question?.max ? next.slice(0, question.max) : next)
  }

  const addCustomMulti = () => {
    const item = custom.trim()
    if (!item) return
    setValue([...selectedValues.filter((value) => !question?.exclusive?.includes(value)), item])
    setCustom('')
  }

  const addColor = (hex: string) => {
    const normalized = hex.toUpperCase()
    if (!/^#[0-9A-F]{6}$/.test(normalized) || colors.includes(normalized) || colors.length >= 5) return
    setColors((prev) => [...prev, normalized])
    setColorInput('')
  }

  const skip = async () => {
    if (!question || saving) return
    setSaving(true)
    const next = await onSkip(question.key)
    setSaving(false)
    if (next) {
      setHistory((prev) => (prev.includes(question.key) ? prev : [...prev, question.key]))
      setOverride(null)
    }
  }

  const back = () => {
    if (history.length === 0) return
    const previous = history[history.length - 1]
    setHistory((prev) => prev.slice(0, -1))
    setOverride(previous)
  }

  const openHint = async () => {
    if (!question) return
    setChatOpen(true)
    setHintLoading(true)
    const result = await onHint(question.key)
    setHintLoading(false)
    if (result) {
      setHint(result)
      setChatMessages([{ role: 'assistant', text: result.explain }])
    }
  }

  const sendChat = async () => {
    if (!question || !chatInput.trim() || chatBusy) return
    const message = chatInput.trim()
    setChatMessages((prev) => [...prev, { role: 'user', text: message }])
    setChatInput('')
    setChatBusy(true)
    const reply = await onChat(question.key, message)
    setChatBusy(false)
    if (reply) setChatMessages((prev) => [...prev, { role: 'assistant', text: reply }])
  }

  const loadPalettes = async () => {
    if (!question) return
    setPaletteLoading(true)
    const result = await onColors(question.key)
    setPaletteLoading(false)
    if (result) setPalettes(result)
  }

  if (!question) {
    return (
      <div className="brand-card">
        <h2>سؤالی باقی نمانده است</h2>
        <p className="brand-muted">همهٔ سؤال‌های لازم پاسخ داده شده‌اند. به مرحلهٔ بازبینی بروید.</p>
      </div>
    )
  }

  return (
    <div className="brand-wizard-layout">
      <aside className="brand-chapters">
        <div className="brand-chapters-head">
          <span>مسیر برند</span>
          <strong>{faNum(state.discovery.progress)}%</strong>
        </div>
        <div className="brand-progress-track">
          <span style={{ width: `${state.discovery.progress}%` }} />
        </div>
        <ol>
          {state.chapters.map((item) => (
            <li key={item.key} className={item.key === question.chapter ? 'active' : item.progress === 100 ? 'done' : ''}>
              <span className="brand-chapter-dot">
                {item.progress === 100 ? <TickCircle size={15} variant="Broken" /> : faNum(item.order).padStart(2, '۰')}
              </span>
              <div>
                <strong>{item.title}</strong>
                <small>{faNum(item.answered)} از {faNum(item.applicable)}</small>
              </div>
            </li>
          ))}
        </ol>
      </aside>

      <div className="brand-question-area">
        <div className="brand-question-topline">
          <span className="brand-chapter-label">{chapter?.title}</span>
          <span className="brand-save-state">
            {saving || busy ? <><Save2 size={14} variant="Broken" /> در حال ذخیره…</> : <><TickCircle size={14} variant="Broken" /> ذخیرهٔ خودکار</>}
          </span>
        </div>

        <div className="brand-question-card">
          <div className="brand-question-index">
            سؤال {faNum(state.discovery.answers_count + 1)} از حدود {faNum(state.discovery.applicable_total)}
          </div>
          <h2>{question.title}</h2>
          {question.why ? <p className="brand-why">{question.why}</p> : null}

          {question.type === 'text_with_status' ? (
            <div className="brand-field">
              <div className="brand-status-options">
                {Object.entries(question.status_options ?? {}).map(([key, label]) => (
                  <button key={key} type="button" className={`brand-status-chip ${status === key ? 'active' : ''}`} onClick={() => setStatus(key)}>
                    {label}
                  </button>
                ))}
              </div>
              <input className="brand-input" value={text} placeholder={question.placeholder} onChange={(event) => setText(event.target.value)} />
            </div>
          ) : null}

          {question.type === 'single' ? (
            <div className="brand-options">
              {Object.entries(options).map(([key, label]) => (
                <button key={key} type="button" className={`brand-option ${value === key ? 'active' : ''}`} onClick={() => void selectSingle(key)} disabled={saving}>
                  <span className="brand-option-radio" />
                  {label}
                </button>
              ))}
              {isOther ? (
                <div className="brand-custom active">
                  <input className="brand-input" placeholder="توضیح کوتاه خودت را بنویس…" value={custom} onChange={(event) => setCustom(event.target.value)} />
                  <button type="button" className="btn btn-secondary" onClick={() => void submit()} disabled={saving}>ثبت پاسخ</button>
                </div>
              ) : null}
            </div>
          ) : null}

          {question.type === 'multi' ? (
            <div className="brand-options">
              {Object.entries(options).map(([key, label]) => (
                <button key={key} type="button" className={`brand-option ${selectedValues.includes(key) ? 'active' : ''}`} onClick={() => toggleMulti(key)}>
                  <span className="brand-option-check" />
                  {label}
                </button>
              ))}
              {question.allow_custom ? (
                <div className="brand-custom">
                  <input className="brand-input" placeholder="افزودن گزینهٔ اختصاصی…" value={custom} onChange={(event) => setCustom(event.target.value)} onKeyDown={(event) => { if (event.key === 'Enter') { event.preventDefault(); addCustomMulti() } }} />
                  <button type="button" className="btn btn-secondary" onClick={addCustomMulti}>افزودن</button>
                </div>
              ) : null}
            </div>
          ) : null}

          {['text', 'long_text', 'url'].includes(question.type) ? (
            <div className="brand-field">
              {question.type === 'long_text' ? (
                <textarea className="brand-input brand-textarea" rows={5} value={typeof value === 'string' ? value : ''} placeholder={question.placeholder} onChange={(event) => setValue(event.target.value)} />
              ) : (
                <input className="brand-input" dir={question.type === 'url' ? 'ltr' : 'rtl'} value={typeof value === 'string' ? value : ''} placeholder={question.placeholder} onChange={(event) => setValue(event.target.value)} />
              )}
            </div>
          ) : null}

          {question.type === 'color' ? (
            <div className="brand-field">
              <div className="brand-color-row">
                <input className="brand-input" placeholder="کد رنگ مثل #C7F464" value={colorInput} onChange={(event) => setColorInput(event.target.value)} dir="ltr" />
                <button type="button" className="btn btn-secondary" onClick={() => addColor(colorInput)}>افزودن رنگ</button>
                <button type="button" className="btn btn-secondary" onClick={() => void loadPalettes()} disabled={paletteLoading}>
                  <MagicStar size={14} variant="Broken" /> {paletteLoading ? 'در حال پیشنهاد…' : 'پیشنهاد رنگ'}
                </button>
              </div>
              <div className="brand-color-picked">
                {colors.map((color) => (
                  <button key={color} type="button" className="brand-color-chip" style={{ background: color }} onClick={() => setColors((prev) => prev.filter((item) => item !== color))} title={`حذف ${color}`} />
                ))}
                {colors.length === 0 ? <span className="brand-muted">هنوز رنگی انتخاب نشده است.</span> : null}
              </div>
              {palettes.length ? (
                <div className="brand-palettes">
                  {palettes.map((palette) => (
                    <button type="button" className="brand-palette-option" key={palette.name} onClick={() => setColors(palette.colors.slice(0, 5))}>
                      <span className="brand-palette-swatches">
                        {palette.colors.map((color) => <i key={color} style={{ background: color }} />)}
                      </span>
                      <strong>{palette.name}</strong>
                      <small>{palette.why}</small>
                    </button>
                  ))}
                </div>
              ) : null}
            </div>
          ) : null}

          {question.type === 'vocabulary' ? (
            <div className="brand-vocabulary">
              <div className="brand-field">
                <label>واژه‌های مجاز و موردعلاقه</label>
                <textarea className="brand-input brand-textarea" rows={3} value={vocab.allowed} onChange={(event) => setVocab((prev) => ({ ...prev, allowed: event.target.value }))} placeholder="مثلاً شفاف، گام‌به‌گام، واقعی" />
                <small className="brand-muted">واژه‌هایی که دوست داری در لحن برند استفاده شوند.</small>
              </div>
              <div className="brand-field">
                <label>واژه‌های ممنوع</label>
                <textarea className="brand-input brand-textarea" rows={3} value={vocab.banned} onChange={(event) => setVocab((prev) => ({ ...prev, banned: event.target.value }))} placeholder="مثلاً معجزه، تضمین صددرصد، بهترین در جهان" />
                <small className="brand-muted">واژه‌هایی که هرگز نباید در ارتباطات برند استفاده شوند.</small>
              </div>
            </div>
          ) : null}

          {question.type === 'contact' ? (
            <div className="brand-contact-grid">
              <label>تلفن<input className="brand-input" dir="ltr" value={contact.phone} onChange={(event) => setContact((prev) => ({ ...prev, phone: event.target.value }))} placeholder="۰۲۱۱۲۳۴۵۶۷۸" /></label>
              <label>ایمیل<input className="brand-input" dir="ltr" value={contact.email} onChange={(event) => setContact((prev) => ({ ...prev, email: event.target.value }))} placeholder="hello@example.com" /></label>
              <label>وب‌سایت<input className="brand-input" dir="ltr" value={contact.website} onChange={(event) => setContact((prev) => ({ ...prev, website: event.target.value }))} placeholder="example.com" /></label>
              <label>آدرس<input className="brand-input" value={contact.address} onChange={(event) => setContact((prev) => ({ ...prev, address: event.target.value }))} placeholder="شهر، خیابان، پلاک" /></label>
              <label className="brand-contact-wide">شبکه‌های اجتماعی<input className="brand-input" value={contact.socials} onChange={(event) => setContact((prev) => ({ ...prev, socials: event.target.value }))} placeholder="اینستاگرام، تلگرام، لینکدین" /></label>
            </div>
          ) : null}

          {question.examples?.length ? (
            <div className="brand-examples">
              <span><MagicStar size={14} variant="Broken" /> ۲ مثال برای همین سؤال</span>
              <ul>
                {question.examples.slice(0, 2).map((example) => <li key={example}>{example}</li>)}
              </ul>
            </div>
          ) : null}

          <div className="brand-question-actions">
            <div className="brand-question-actions-start">
              <button type="button" className="btn btn-ghost" onClick={back} disabled={history.length === 0 || saving}><ArrowRight size={15} variant="Broken" /> قبلی</button>
              <button type="button" className="btn btn-ghost" onClick={() => void skip()} disabled={saving}>فعلاً نمی‌دانم</button>
              <button type="button" className="brand-hint-btn" onClick={() => void openHint()} disabled={hintLoading}>
                <MagicStar size={15} variant="Broken" /> {hintLoading ? 'در حال فکر کردن…' : 'راهنمای هوشمند'}
              </button>
            </div>

            {question.type !== 'single' ? (
              <button type="button" className="btn btn-primary" onClick={() => void submit()} disabled={saving}>
                ثبت و ادامه <ArrowLeft size={16} variant="Broken" />
              </button>
            ) : null}
          </div>
        </div>

        <div className="brand-tip"><Clock size={15} variant="Broken" /> اگر وقت کافی نداری، خارج شو؛ پاسخ‌ها ذخیره شده‌اند.</div>
      </div>

      {chatOpen ? (
        <div className="brand-chat-backdrop" role="presentation" onClick={() => setChatOpen(false)}>
          <div className="brand-chat-modal" role="dialog" aria-modal="true" aria-label="دستیار برند" onClick={(event) => event.stopPropagation()}>
            <div className="brand-chat-head">
              <div className="brand-chat-agent"><span>J</span><div><strong>دستیار برند جاریست</strong><small>فقط دربارهٔ همین سؤال</small></div></div>
              <button type="button" onClick={() => setChatOpen(false)} aria-label="بستن"><CloseCircle size={22} variant="Broken" /></button>
            </div>
            <div className="brand-chat-body">
              {chatMessages.length === 0 ? <p className="brand-muted">سلام! دربارهٔ همین سؤال هر چیزی مبهم است بپرس؛ ساده توضیح می‌دهم.</p> : null}
              {chatMessages.map((message, index) => (
                <div key={`${message.role}-${index}`} className={`brand-chat-message ${message.role}`}>{message.text}</div>
              ))}
              {hint?.suggestions?.length ? (
                <div className="brand-chat-suggestions">
                  {hint.suggestions.map((suggestion) => (
                    <button key={suggestion.label} type="button" onClick={() => { setChatInput(suggestion.value); }}>{suggestion.label}</button>
                  ))}
                </div>
              ) : null}
              {hint?.examples?.length ? (
                <div className="brand-chat-examples">
                  {hint.examples.slice(0, 2).map((example) => <span key={example}>{example}</span>)}
                </div>
              ) : null}
            </div>
            <div className="brand-chat-compose">
              <input className="brand-input" value={chatInput} onChange={(event) => setChatInput(event.target.value)} onKeyDown={(event) => { if (event.key === 'Enter') { event.preventDefault(); void sendChat() } }} placeholder="سؤالت را بنویس…" />
              <button type="button" className="btn btn-primary" onClick={() => void sendChat()} disabled={chatBusy || !chatInput.trim()}>
                <Send2 size={16} variant="Broken" />
              </button>
            </div>
            <small className="brand-chat-note">هر پیام ۱ اعتبار مصرف می‌کند.</small>
          </div>
        </div>
      ) : null}
    </div>
  )
}
