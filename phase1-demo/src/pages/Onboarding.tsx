import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import {
  ArrowLeft,
  CircleCheck,
  Globe,
  LayoutDashboard,
  Loader2,
  Search,
  ShieldCheck,
  Sparkles,
} from 'lucide-react'
import { Badge, Button, Card, Logo } from '../components/ui'
import { useAuth, authErrorMessage } from '../context/AuthContext'
import { useProject } from '../context/ProjectContext'

const modes = [
  { id: 'self', title: 'برای خودم', desc: 'کسب‌وکار یا برند شخصی' },
  { id: 'client', title: 'برای مشتری', desc: 'فریلنسر یا آژانس' },
  { id: 'team', title: 'با تیم', desc: 'چند نفر روی پروژه کار می‌کنند' },
] as const

const goals = [
  { id: 'seo', title: 'رشد سئو', desc: 'دیده شوم و ترافیک بگیرم.', icon: Search },
  { id: 'care', title: 'سلامت سایت', desc: 'سایتم همیشه سالم و امن بماند.', icon: ShieldCheck },
  { id: 'both', title: 'هر دو', desc: 'رشد و مراقبت، با یک حساب.', icon: Sparkles },
]

export function Onboarding() {
  const navigate = useNavigate()
  const { completeOnboarding } = useAuth()
  const { refreshProjects } = useProject()

  const [step, setStep] = useState(0)
  const [mode, setMode] = useState<'self' | 'client' | 'team'>('self')
  const [goal, setGoal] = useState('both')
  const [business, setBusiness] = useState('')
  const [industry, setIndustry] = useState('')
  const [audience, setAudience] = useState('')
  const [site, setSite] = useState('')
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')

  const next = () => setStep((current) => Math.min(3, current + 1))
  const back = () => setStep((current) => Math.max(0, current - 1))

  const enterApp = async () => {
    if (!business.trim()) {
      setError('نام کسب‌وکار را وارد کنید.')
      setStep(1)
      return
    }

    setSaving(true)
    setError('')

    try {
      const result = await completeOnboarding({
        organization_name: business.trim(),
        project_name: business.trim(),
        project_type: mode === 'client' ? 'agency' : 'business',
        industry: industry.trim() || undefined,
        audience: audience.trim() || undefined,
        goals: [goal],
        site_url: site.trim() ? normalizeUrl(site.trim()) : undefined,
        site_name: site.trim() ? business.trim() : undefined,
      })

      await refreshProjects()

      if (site.trim()) {
        try {
          await fetchAudit(result.project_id)
        } catch {
          // audit optional during onboarding
        }
      }

      navigate('/app')
    } catch (err) {
      setError(authErrorMessage(err))
    } finally {
      setSaving(false)
    }
  }

  return (
    <div className="onboarding-page">
      <header className="onboarding-header">
        <Link to="/" className="brand-link"><Logo /></Link>
        <span className="onboarding-step-label">گام {step + 1} از ۴</span>
        <Button size="sm" variant="ghost" onClick={() => navigate('/app')}>رد کردن</Button>
      </header>
      <div className="onboarding-progress">
        {[0, 1, 2, 3].map((item) => <span key={item} className={item <= step ? 'done' : ''} />)}
      </div>

      <main className="onboarding-main">
        {step === 0 ? (
          <div className="onboarding-card">
            <Badge tone="brand">شروع</Badge>
            <h1>می‌خواهید جاریست چه کاری برایتان انجام دهد؟</h1>
            <p className="muted">بعداً می‌توانید ابزارهای دیگر را هم فعال کنید.</p>
            <div className="onboarding-modes">
              {modes.map((item) => (
                <button
                  key={item.id}
                  type="button"
                  className={`onboarding-mode ${mode === item.id ? 'selected' : ''}`}
                  onClick={() => setMode(item.id)}
                >
                  <strong>{item.title}</strong>
                  <span>{item.desc}</span>
                </button>
              ))}
            </div>
            <div className="goal-grid">
              {goals.map((item) => (
                <button
                  key={item.id}
                  className={`goal-card ${goal === item.id ? 'selected' : ''}`}
                  onClick={() => setGoal(item.id)}
                >
                  <span className="goal-icon"><item.icon size={22} /></span>
                  <strong>{item.title}</strong>
                  <span>{item.desc}</span>
                  {goal === item.id ? <CircleCheck size={18} className="goal-check" /> : null}
                </button>
              ))}
            </div>
            <div className="onboarding-actions">
              <Button onClick={next}>ادامه <ArrowLeft size={16} /></Button>
            </div>
          </div>
        ) : null}

        {step === 1 ? (
          <div className="onboarding-card">
            <Badge tone="brand">کسب‌وکار</Badge>
            <h1>کسب‌وکارتان را معرفی کنید</h1>
            <p className="muted">این اطلاعات به ایجنت کمک می‌کند پیشنهادهای دقیق‌تری بدهد.</p>
            <div className="form-grid">
              <div className="field">
                <label htmlFor="business">نام کسب‌وکار</label>
                <input id="business" value={business} onChange={(event) => setBusiness(event.target.value)} placeholder="مثلاً فروشگاه آرام" />
              </div>
              <div className="field">
                <label htmlFor="industry">صنعت</label>
                <input id="industry" value={industry} onChange={(event) => setIndustry(event.target.value)} placeholder="مثلاً لوازم خانگی" />
              </div>
              <div className="field field-full">
                <label htmlFor="audience">مخاطب اصلی</label>
                <input id="audience" value={audience} onChange={(event) => setAudience(event.target.value)} placeholder="مثلاً خریداران آنلاین ۲۵ تا ۴۵ سال" />
              </div>
            </div>
            {error ? <p className="form-error">{error}</p> : null}
            <div className="onboarding-actions">
              <Button variant="secondary" onClick={back}>بازگشت</Button>
              <Button onClick={next}>ادامه <ArrowLeft size={16} /></Button>
            </div>
          </div>
        ) : null}

        {step === 2 ? (
          <div className="onboarding-card">
            <Badge tone="brand">اتصال</Badge>
            <h1>سایت را وصل کنید</h1>
            <p className="muted">با URL شروع می‌کنیم. برای اقدامات عمیق‌تر، افزونهٔ وردپرس را نصب می‌کنید. اگر سایت ندارید، این گام را رد کنید.</p>
            <div className="connect-box">
              <div className="field">
                <label htmlFor="site">آدرس سایت</label>
                <div className="input-with-icon">
                  <Globe size={18} />
                  <input id="site" value={site} onChange={(event) => setSite(event.target.value)} placeholder="example.com" />
                </div>
              </div>
            </div>
            <div className="connect-note">
              <Sparkles size={16} />
              <span>بررسی اولیه پس از ساخت پروژه به‌صورت واقعی روی سایت اجرا می‌شود.</span>
            </div>
            <div className="onboarding-actions">
              <Button variant="secondary" onClick={back}>بازگشت</Button>
              <Button onClick={next}>ادامه <ArrowLeft size={16} /></Button>
            </div>
          </div>
        ) : null}

        {step === 3 ? (
          <div className="onboarding-card onboarding-result">
            <Badge tone="success">آمادهٔ شروع</Badge>
            <h1>پروژهٔ شما آماده است</h1>
            <p className="muted">
              {site.trim()
                ? 'با ورود به پنل، اولین بررسی سئو روی سایت شما اجرا می‌شود و یافته‌ها با شاهد نمایش داده می‌شوند.'
                : 'بدون سایت هم می‌توانید از برندینگ، محتوا و ورک‌فلو شروع کنید. هر وقت خواستید سایت را وصل کنید.'}
            </p>
            {error ? <p className="form-error">{error}</p> : null}
            <div className="result-actions">
              <Button onClick={() => void enterApp()} disabled={saving}>
                {saving ? <><Loader2 size={16} className="spin" /> در حال ساخت…</> : <><LayoutDashboard size={16} /> ورود به پنل</>}
              </Button>
              <Button variant="secondary" onClick={back}>بازگشت</Button>
            </div>
          </div>
        ) : null}
      </main>
    </div>
  )
}

function normalizeUrl(url: string) {
  return /^https?:\/\//i.test(url) ? url : `https://${url}`
}

async function fetchAudit(projectId: string) {
  await fetch(`${(import.meta.env.VITE_API_URL as string | undefined) ?? 'http://127.0.0.1:8000/api/v1'}/projects/${projectId}/seo/audits/run`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Authorization: `Bearer ${localStorage.getItem('jarist-token') ?? ''}`,
    },
    body: '{}',
  })
}
