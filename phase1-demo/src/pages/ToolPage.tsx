import { useEffect, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import {
  ArrowLeft,
  CloseCircle,
  MagicStar,
  Menu,
  TickCircle,
} from 'iconsax-react'
import { Badge, Button, Card, Logo } from '../components/ui'
import { ToolSidebar, type ToolAnchor } from '../components/ToolSidebar'
import { tools, type ToolSlug } from '../data/tools'

const sectionIds: ToolAnchor[] = ['video', 'plans', 'assistant', 'portfolio']

export function ToolPage({ slug }: { slug: ToolSlug }) {
  const tool = tools[slug]
  const Icon = tool.icon
  const contentRef = useRef<HTMLElement>(null)
  const [active, setActive] = useState<ToolAnchor>('video')
  const [mobileOpen, setMobileOpen] = useState(false)
  const [openFaq, setOpenFaq] = useState<number | null>(0)

  useEffect(() => {
    const content = contentRef.current
    if (!content) return

    const onScroll = () => {
      const contentTop = content.getBoundingClientRect().top
      let current: ToolAnchor = 'video'
      sectionIds.forEach((id) => {
        const section = content.querySelector<HTMLElement>(`#${id}`)
        if (!section) return
        const top = section.getBoundingClientRect().top - contentTop + content.scrollTop
        if (content.scrollTop + 140 >= top) current = id
      })
      setActive(current)
    }

    onScroll()
    content.addEventListener('scroll', onScroll, { passive: true })
    return () => content.removeEventListener('scroll', onScroll)
  }, [slug])

  useEffect(() => {
    const content = contentRef.current
    if (!content) return
    content.scrollTo({ top: 0, behavior: 'auto' })
    setActive('video')
    setMobileOpen(false)

    const hash = window.location.hash.replace('#', '')
    if (sectionIds.includes(hash as ToolAnchor)) {
      window.setTimeout(() => scrollToSection(hash as ToolAnchor, false), 60)
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [slug])

  useEffect(() => {
    document.body.style.overflow = mobileOpen ? 'hidden' : ''
    return () => {
      document.body.style.overflow = ''
    }
  }, [mobileOpen])

  const scrollToSection = (id: ToolAnchor, closeMenu = true) => {
    const content = contentRef.current
    if (!content) return
    const section = content.querySelector<HTMLElement>(`#${id}`)
    if (!section) return
    const top =
      section.getBoundingClientRect().top -
      content.getBoundingClientRect().top +
      content.scrollTop -
      22
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    content.scrollTo({ top, behavior: reduced ? 'auto' : 'smooth' })
    setActive(id)
    if (closeMenu) setMobileOpen(false)
    window.history.replaceState(null, '', `#${id}`)
  }

  return (
    <div className="tool-shell">
      <ToolSidebar
        tool={tool}
        active={active}
        onNavigate={scrollToSection}
        mobileOpen={mobileOpen}
        onClose={() => setMobileOpen(false)}
      />

      <header className="tool-mobile-bar">
        <Link to="/" className="brand-link" aria-label="جاریست">
          <Logo />
        </Link>
        <button
          type="button"
          className="icon-btn"
          onClick={() => setMobileOpen((value) => !value)}
          aria-label={mobileOpen ? 'بستن منو' : 'بازکردن منو'}
        >
          {mobileOpen ? <CloseCircle size={22} variant="Broken" /> : <Menu size={22} variant="Broken" />}
        </button>
      </header>

      {mobileOpen ? <button className="tool-overlay" onClick={() => setMobileOpen(false)} aria-label="بستن منو" /> : null}

      <main className="tool-content" ref={contentRef}>
        <div className="tool-content-inner">
          <section id="video" className="tool-section tool-hero">
            <div className="tool-hero-copy">
              <Badge tone="brand">
                <Icon size={14} variant="Broken" /> {tool.eyebrow}
              </Badge>
              <h1>{tool.title}</h1>
              <p>{tool.subtitle}</p>
              <div className="tool-hero-actions">
                <Link to="/signup">
                  <Button size="lg">
                    شروع با این ابزار <ArrowLeft size={17} variant="Broken" />
                  </Button>
                </Link>
                <Button size="lg" variant="secondary" onClick={() => scrollToSection('plans')}>
                  مشاهدهٔ پلن‌ها
                </Button>
              </div>
              <div className="tool-hero-points">
                {tool.assistant.capabilities.slice(0, 3).map((item) => (
                  <span key={item}><TickCircle size={14} variant="Broken" /> {item}</span>
                ))}
              </div>
            </div>

            <div className="tool-video-card">
              <video
                src={tool.video}
                poster={tool.poster}
                controls
                autoPlay
                muted
                loop
                playsInline
                preload="metadata"
              />
            </div>
          </section>

          <section id="plans" className="tool-section">
            <div className="tool-section-head">
              <span className="eyebrow">پلن‌ها</span>
              <h2>پلنی که با مرحلهٔ رشد تو می‌خواند</h2>
              <p>اعتبار شفاف، بدون هزینهٔ پنهان. هر زمان خواستی ارتقا بده.</p>
            </div>
            <div className="tool-plans">
              {tool.plans.map((plan) => (
                <Card key={plan.name} className={`tool-plan ${plan.featured ? 'featured' : ''}`}>
                  {plan.featured ? <Badge tone="brand">پیشنهاد جاریست</Badge> : null}
                  <span className="tool-plan-name">{plan.name}</span>
                  <div className="tool-plan-price">
                    {plan.price} <small>تومان / {plan.period}</small>
                  </div>
                  <span className="tool-plan-credits">{plan.credits}</span>
                  <ul className="check-list">
                    {plan.features.map((feature) => (
                      <li key={feature}><TickCircle size={15} variant="Broken" /> {feature}</li>
                    ))}
                  </ul>
                  <Link to="/signup">
                    <Button variant={plan.featured ? 'primary' : 'secondary'} className="w-full">
                      شروع
                    </Button>
                  </Link>
                </Card>
              ))}
            </div>
          </section>

          <section id="assistant" className="tool-section">
            <div className="tool-section-head">
              <span className="eyebrow">دستیار</span>
              <h2>{tool.assistant.title}</h2>
              <p>{tool.assistant.description}</p>
            </div>

            <div className="tool-assistant-grid">
              <div className="tool-assistant-copy">
                <h3>چه چیزهایی را می‌فهمد</h3>
                <ul className="tool-capability-list">
                  {tool.assistant.capabilities.map((item) => (
                    <li key={item}><TickCircle size={15} variant="Broken" /> {item}</li>
                  ))}
                </ul>

                <h3>نمونه پرسش از ایجنت</h3>
                <div className="tool-prompt-list">
                  {tool.assistant.prompts.map((prompt) => (
                    <span key={prompt}>{prompt}</span>
                  ))}
                </div>

                <h3>مرزها</h3>
                <ul className="check-list">
                  {tool.assistant.guardrails.map((item) => (
                    <li key={item}><TickCircle size={15} variant="Broken" /> {item}</li>
                  ))}
                </ul>
              </div>

              <Card className="tool-agent-card">
                <div className="tool-agent-head">
                  <span className="tool-agent-avatar"><MagicStar size={20} variant="Broken" /></span>
                  <div>
                    <strong>ایجنت جاریست</strong>
                    <span>{tool.name}</span>
                  </div>
                  <Badge tone="success">آماده</Badge>
                </div>
                <div className="tool-agent-chat">
                  <div className="tool-agent-bubble user">می‌خواهم مطمئن شوم بهترین قدم بعدی چیست.</div>
                  <div className="tool-agent-bubble agent">
                    داده‌ها را بررسی کردم. سه اقدام با اثر بالا پیدا شد. پلن و هزینه را نشان می‌دهم؛ با تأیید تو اجرا می‌کنم.
                  </div>
                </div>
                <div className="tool-agent-steps">
                  {tool.assistant.steps.map((step, index) => (
                    <div key={step}>
                      <span>{index + 1}</span>
                      <strong>{step}</strong>
                    </div>
                  ))}
                </div>
                <Button className="w-full" onClick={() => scrollToSection('plans')}>
                  دیدن پلن و شروع
                </Button>
              </Card>
            </div>
          </section>

          <section id="portfolio" className="tool-section">
            <div className="tool-section-head">
              <span className="eyebrow">نمونه کار</span>
              <h2>نتیجه‌ها، نه فقط ادعاها</h2>
              <p>چند نمونه از جریان‌هایی که با همین الگو اجرا شده‌اند.</p>
            </div>
            <div className="tool-portfolio-grid">
              {tool.portfolio.map((item) => (
                <Card key={item.title} className="tool-portfolio-card">
                  <div className="tool-portfolio-thumb">
                    <span>{item.tag}</span>
                  </div>
                  <Badge tone="neutral">{item.tag}</Badge>
                  <h3>{item.title}</h3>
                  <strong>{item.result}</strong>
                  <p>{item.description}</p>
                </Card>
              ))}
            </div>
          </section>

          <section className="tool-section tool-faq-section">
            <div className="tool-section-head">
              <span className="eyebrow">سؤالات</span>
              <h2>چیزهایی که شاید بپرسی</h2>
            </div>
            <div className="faq-list">
              {tool.faq.map((faq, index) => (
                <div className={`faq-item ${openFaq === index ? 'open' : ''}`} key={faq.q}>
                  <button type="button" onClick={() => setOpenFaq(openFaq === index ? null : index)}>
                    <span>{faq.q}</span>
                    <span className="faq-toggle">{openFaq === index ? '−' : '+'}</span>
                  </button>
                  {openFaq === index ? <p>{faq.a}</p> : null}
                </div>
              ))}
            </div>
          </section>

          <section className="tool-final-cta">
            <div>
              <span className="eyebrow">شروع</span>
              <h2>این جریان را برای کسب‌وکارت راه بینداز.</h2>
              <p>اولین قدم، یک گفت‌وگوی کوتاه دربارهٔ هدف و وضعیت فعلی است.</p>
            </div>
            <Link to="/signup"><Button size="lg">شروع رایگان <ArrowLeft size={17} variant="Broken" /></Button></Link>
          </section>

          <footer className="tool-footer">
            <Logo compact />
            <span>© ۱۴۰۵ جاریست</span>
            <div>
              <Link to="/pricing">قیمت</Link>
              <Link to="/contact">تماس</Link>
              <Link to="/security">امنیت</Link>
            </div>
          </footer>
        </div>
      </main>
    </div>
  )
}
