import { FormEvent, useEffect, useRef, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { CloseCircle, MagicStar, Send2 } from 'iconsax-react'
import { toolList } from '../data/tools'

type ChatMessage = {
  id: number
  role: 'agent' | 'user'
  text: string
  action?: { to: string; label: string }
}

const quickPrompts = ['قیمت‌ها چطوره؟', 'برای سئو چه می‌کنید؟', 'از کجا شروع کنم؟']

function buildReply(input: string): Omit<ChatMessage, 'id' | 'role'> {
  const text = input.trim().toLowerCase()

  if (/قیمت|هزینه|تعرفه|پلن|بودجه/.test(text)) {
    return {
      text: 'پلن شروع جاریست ۲٬۵۰۰٬۰۰۰ تومان در ماه است و شامل یک سایت، ۵۰۰ اعتبار ماهانه، ایجنت SEO و audits است. اگر بخواهی، جزئیات کامل پلن‌ها را نشانت می‌دهم.',
      action: { to: '/pricing', label: 'مشاهده پلن‌ها' },
    }
  }
  if (/سئو|seo|گوگل|رتبه/.test(text)) {
    return {
      text: 'در Jarist SEO، تحقیق کلمات کلیدی، تولید محتوا، گزارش شواهد و تأیید تغییرات را با هم پیش می‌بریم. هر پیشنهاد قبل از اجرا برای تو نمایش داده می‌شود.',
      action: { to: '/seo', label: 'ورود به Jarist SEO' },
    }
  }
  if (/پشتیبانی|مراقبت|نگهداری|care|آپدیت/.test(text)) {
    return {
      text: 'Jarist Care سلامت سایت را پایش می‌کند: آپدیت‌ها، بکاپ، سرعت، امنیت و خطاها. کارهای پرریسک فقط با تأیید تو انجام می‌شوند.',
      action: { to: '/care', label: 'ورود به Jarist Care' },
    }
  }
  if (/برند|لوگو|هویت/.test(text)) {
    return {
      text: 'برای برندینگ، از هویت بصری و لحن پیام تا کاربردهای روزمره را با هم می‌سازیم تا برندت یکدست دیده شود.',
      action: { to: '/branding', label: 'ورود به برندینگ' },
    }
  }
  if (/طراحی|سایت|وب|web/.test(text)) {
    return {
      text: 'طراحی وب سایت جاریست، سایت را سریع، ریسپانسیو و آمادهٔ رشد می‌سازد؛ از ساختار محتوا تا انتشار و اتصال به بقیهٔ ابزارها.',
      action: { to: '/web-design', label: 'ورود به طراحی وب' },
    }
  }
  if (/محتوا|مقاله|نوشتن|content/.test(text)) {
    return {
      text: 'تولید محتوا شامل پژوهش، نوشتن، سئو و بازبینی است. می‌توانی متن‌ها را قبل از انتشار تأیید یا ویرایش کنی.',
      action: { to: '/content', label: 'ورود به تولید محتوا' },
    }
  }
  if (/مارکتینگ|تبلیغ|کمپین|marketing/.test(text)) {
    return {
      text: 'مارکتینگ جاریست کمپین‌ها را برنامه‌ریزی، اجرا و اندازه‌گیری می‌کند و نتایج را در یک داشبورد شفاف نشان می‌دهد.',
      action: { to: '/marketing', label: 'ورود به مارکتینگ' },
    }
  }
  if (/ورکفلو|workflow|اتوماسیون|فرایند/.test(text)) {
    return {
      text: 'ورکفلوهای آماده، کارهای تکراری را خودکار می‌کنند؛ مثل پاسخ به سرنخ‌ها، گزارش‌های دوره‌ای و پیگیری کارها.',
      action: { to: '/workflow', label: 'ورود به ورکفلو آماده' },
    }
  }
  if (/انسان|پشتیبان|تماس|contact|کمک/.test(text)) {
    return {
      text: 'اگر ترجیح می‌دهی با تیم انسانی صحبت کنی، از صفحهٔ تماس پیام بگذار؛ در ساعات کاری سریع پاسخ می‌دهیم.',
      action: { to: '/contact', label: 'تماس با تیم' },
    }
  }
  if (/شروع|اول|از کجا|راهنما/.test(text)) {
    return {
      text: 'پیشنهاد می‌کنم اول هدف اصلی‌ات را مشخص کنیم: دیده‌شدن در گوگل، سلامت سایت، یا رشد فروش. بعد از آن یک ابزار مناسب را انتخاب می‌کنیم و اولین کار را با هم اجرا می‌کنیم.',
      action: { to: '/app', label: 'ورود به داشبورد' },
    }
  }

  return {
    text: 'متوجه شدم. می‌خواهی دربارهٔ کدام بخش بیشتر بدانی: سئو، پشتیبانی سایت، طراحی وب، محتوا، مارکتینگ یا ورکفلو؟',
  }
}

export function JaristAgent() {
  const { pathname } = useLocation()
  const [open, setOpen] = useState(false)
  const [draft, setDraft] = useState('')
  const [typing, setTyping] = useState(false)
  const [messages, setMessages] = useState<ChatMessage[]>([
    {
      id: 0,
      role: 'agent',
      text: 'سلام مریم 👋 من ایجنت جاریست هستم. هر سؤالی دربارهٔ ابزارها، قیمت یا شروع کار داری بپرس.',
    },
  ])

  const buttonRef = useRef<HTMLButtonElement>(null)
  const pupilsRef = useRef<SVGGElement>(null)
  const chatBodyRef = useRef<HTMLDivElement>(null)
  const inputRef = useRef<HTMLInputElement>(null)
  const nextId = useRef(1)
  const replyTimer = useRef<ReturnType<typeof setTimeout> | null>(null)

  const hidden =
    pathname.startsWith('/app') ||
    ['/signup', '/login', '/onboarding'].includes(pathname)

  const isHome = pathname === '/'
  const isTool = toolList.some((tool) => tool.path === pathname)

  useEffect(() => {
    setOpen(false)
  }, [pathname])

  useEffect(() => {
    if (!open) return
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setOpen(false)
    }
    document.addEventListener('keydown', onKeyDown)
    return () => document.removeEventListener('keydown', onKeyDown)
  }, [open])

  // Eyes follow the mouse pointer with a soft, natural lag.
  useEffect(() => {
    const button = buttonRef.current
    const pupils = pupilsRef.current
    if (!button || !pupils) return
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return

    let tracking = false

    const onMove = (event: MouseEvent) => {
      const rect = button.getBoundingClientRect()
      const centerX = rect.left + rect.width / 2
      const centerY = rect.top + rect.height / 2
      const dx = event.clientX - centerX
      const dy = event.clientY - centerY
      const distance = Math.hypot(dx, dy)

      if (distance < 1) {
        pupils.style.transform = 'translate3d(0px, 0px, 0)'
      } else {
        const strength = Math.min(1, distance / 160)
        const max = 2
        const x = (dx / distance) * max * strength
        const y = (dy / distance) * max * strength
        pupils.style.transform = `translate3d(${x.toFixed(2)}px, ${y.toFixed(2)}px, 0)`
      }

      if (!tracking) {
        tracking = true
        button.classList.add('is-tracking')
      }
    }

    window.addEventListener('mousemove', onMove, { passive: true })

    return () => {
      window.removeEventListener('mousemove', onMove)
      button.classList.remove('is-tracking')
      pupils.style.transform = ''
    }
  }, [])

  useEffect(() => {
    if (!open) return
    const input = inputRef.current
    const timer = window.setTimeout(() => input?.focus(), 120)
    return () => window.clearTimeout(timer)
  }, [open])

  useEffect(() => {
    const body = chatBodyRef.current
    if (!body) return
    body.scrollTop = body.scrollHeight
  }, [messages, typing, open])

  useEffect(() => {
    return () => {
      if (replyTimer.current) clearTimeout(replyTimer.current)
    }
  }, [])

  if (hidden) return null

  const sendMessage = (raw: string) => {
    const text = raw.trim()
    if (!text || typing) return

    setMessages((current) => [...current, { id: nextId.current++, role: 'user', text }])
    setDraft('')
    setTyping(true)

    if (replyTimer.current) clearTimeout(replyTimer.current)
    replyTimer.current = setTimeout(() => {
      const reply = buildReply(text)
      setMessages((current) => [
        ...current,
        { id: nextId.current++, role: 'agent', ...reply },
      ])
      setTyping(false)
    }, 850)
  }

  const onSubmit = (event: FormEvent) => {
    event.preventDefault()
    sendMessage(draft)
  }

  return (
    <div className={`jarist-agent ${isHome ? 'is-home' : ''} ${isTool ? 'is-tool' : ''}`}>
      {open ? (
        <div className="jarist-chat" role="dialog" aria-label="گفتگو با ایجنت جاریست">
          <div className="jarist-chat-head">
            <span className="jarist-chat-avatar">
              <MagicStar size={18} variant="Broken" />
            </span>
            <div className="jarist-chat-identity">
              <strong>ایجنت جاریست</strong>
              <span>
                <i /> آنلاین · آمادهٔ کمک
              </span>
            </div>
            <button
              type="button"
              className="jarist-chat-close"
              onClick={() => setOpen(false)}
              aria-label="بستن گفتگو"
            >
              <CloseCircle size={19} variant="Broken" />
            </button>
          </div>

          <div className="jarist-chat-body" ref={chatBodyRef} aria-live="polite">
            {messages.map((message) => (
              <div key={message.id} className={`jarist-chat-row ${message.role}`}>
                <div className="jarist-chat-bubble">
                  <p>{message.text}</p>
                  {message.action ? (
                    <Link
                      to={message.action.to}
                      className="jarist-chat-link"
                      onClick={() => setOpen(false)}
                    >
                      {message.action.label}
                    </Link>
                  ) : null}
                </div>
              </div>
            ))}

            {typing ? (
              <div className="jarist-chat-row agent">
                <div className="jarist-chat-bubble jarist-chat-typing" aria-label="در حال نوشتن">
                  <span />
                  <span />
                  <span />
                </div>
              </div>
            ) : null}
          </div>

          {messages.length <= 1 ? (
            <div className="jarist-chat-chips">
              {quickPrompts.map((prompt) => (
                <button
                  key={prompt}
                  type="button"
                  onClick={() => sendMessage(prompt)}
                >
                  {prompt}
                </button>
              ))}
            </div>
          ) : null}

          <form className="jarist-chat-form" onSubmit={onSubmit}>
            <input
              ref={inputRef}
              value={draft}
              onChange={(event) => setDraft(event.target.value)}
              placeholder="پیامت را بنویس…"
              aria-label="متن پیام"
              autoComplete="off"
            />
            <button type="submit" disabled={!draft.trim() || typing} aria-label="ارسال پیام">
              <Send2 size={18} variant="Broken" />
            </button>
          </form>
        </div>
      ) : null}

      <button
        ref={buttonRef}
        type="button"
        className="jarist-agent-button"
        onClick={() => setOpen((value) => !value)}
        aria-label={open ? 'بستن ایجنت جاریست' : 'بازکردن ایجنت جاریست'}
        aria-expanded={open}
      >
        <span className="jarist-agent-halo" />
        <svg className="jarist-agent-svg" viewBox="0 0 72 72" aria-hidden="true">
          <defs>
            <radialGradient id="agent-glow" cx="50%" cy="45%" r="55%">
              <stop offset="0%" stopColor="#C7F464" stopOpacity="0.28" />
              <stop offset="100%" stopColor="#C7F464" stopOpacity="0" />
            </radialGradient>
            <linearGradient id="agent-body" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%" stopColor="#1F2622" />
              <stop offset="100%" stopColor="#0B0F0D" />
            </linearGradient>
          </defs>

          <circle cx="36" cy="36" r="32" fill="url(#agent-glow)" />
          <g className="jarist-agent-character">
            <path d="M18 55 Q36 63 54 55" stroke="#C7F464" strokeOpacity="0.22" strokeWidth="1.5" fill="none" strokeLinecap="round" />
            <rect x="15" y="20" width="42" height="35" rx="14" fill="url(#agent-body)" stroke="#C7F464" strokeOpacity="0.48" strokeWidth="1.2" />
            <rect x="21" y="26" width="30" height="22" rx="9" fill="#0B0F0D" stroke="#A9B5A5" strokeOpacity="0.16" />
            <g className="jarist-agent-eyes">
              <g className="jarist-agent-eye">
                <rect x="27" y="31" width="6" height="9" rx="3" fill="#C7F464" />
              </g>
              <g className="jarist-agent-eye">
                <rect x="39" y="31" width="6" height="9" rx="3" fill="#C7F464" />
              </g>
              <g className="jarist-agent-pupils" ref={pupilsRef}>
                <circle cx="30" cy="35.5" r="1.5" fill="#202522" />
                <circle cx="42" cy="35.5" r="1.5" fill="#202522" />
              </g>
            </g>
            <path d="M29 42 Q36 45 43 42" stroke="#C7F464" strokeOpacity="0.55" strokeWidth="1.2" fill="none" strokeLinecap="round" />
            <path d="M36 20 L36 12" stroke="#C7F464" strokeOpacity="0.55" strokeWidth="1.2" strokeLinecap="round" />
            <circle className="jarist-agent-antenna" cx="36" cy="10" r="2.4" fill="#C7F464" />
            <rect x="30" y="49" width="12" height="2.5" rx="1.25" fill="#C7F464" opacity="0.35" />
          </g>
        </svg>
      </button>
    </div>
  )
}
