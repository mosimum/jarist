import { useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { createPortal } from 'react-dom'
import {
  Activity,
  ArrowLeft,
  CircleAlert,
  ListChecks,
  Search,
  ShieldCheck,
  Sparkles,
  Wallet,
  Zap,
} from 'lucide-react'
import { Badge, Button, Card, CardHeader, Progress, Stat, StatusBadge } from '../components/ui'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { useAuth } from '../context/AuthContext'
import './branding/branding.css'
import { PortfolioHome } from './PortfolioHome'
import { workspaces } from '../data/workspaces'

export function AppHome() {
  const { user, org, credits, findings, approvals, incidents, runs, activities, wallet } = useDemo()
  const { activeProject, isAllProjects } = useProject()
  const pendingApprovals = approvals.filter((item) => item.status === 'pending')
  const openFindings = findings.filter((item) => item.status === 'open')
  const openIncidents = incidents.filter((item) => item.status !== 'resolved')
  const lastRuns = runs.slice(0, 3)
  const healthScore = activeProject?.sites?.[0]?.health_score ?? 0
  const usedThisMonth = wallet?.used_this_month ?? 0
  const planCredits = wallet?.plan?.credits ?? Math.max(credits + usedThisMonth, 1)

  if (isAllProjects) return <><PortfolioHome /><BrandWelcomeModal brandComplete={false} /></>

  return (
    <div className="page j-home">
      <div className="j-home-hero">
        <div>
          <span className="j-eyebrow">داشبورد جاریست</span>
          <h1>سلام {user.name}، امروز چه کاری را جلو ببریم؟</h1>
          <p className="muted">
            {activeProject?.name ?? org.name} · {activeProject?.site ?? 'بدون سایت'} · یک حساب، یک کیف پول، هشت ابزار.
          </p>
        </div>
        <div className="j-home-actions">
          <Link to="/app/approvals">
            <Button variant="secondary">
              <ListChecks size={16} /> صندوق تأیید
            </Button>
          </Link>
          <Link to="/app/optimize/audit">
            <Button>
              <Search size={16} /> شروع بررسی سایت
            </Button>
          </Link>
        </div>
      </div>

      <div className="stat-grid j-home-stats">
        <Stat
          label="اعتبار کیف پول"
          value={credits.toLocaleString('fa-IR')}
          change="۶۰٪ مصرف"
          tone="success"
          hint="برای ۳ کار بعدی کافی است"
          icon={<Wallet size={18} />}
        />
        <Stat
          label="یافته‌های باز"
          value={String(openFindings.length)}
          change="۳ اثر بالا"
          tone="danger"
          hint="از آخرین audit"
          icon={<Search size={18} />}
        />
        <Stat
          label="سلامت سایت"
          value={activeProject?.sites?.length ? String(healthScore) : '—'}
          change={healthScore >= 80 ? 'سالم' : healthScore > 0 ? 'نیازمند بهبود' : 'بدون داده'}
          tone={healthScore >= 80 ? 'success' : 'danger'}
          hint="از آخرین بررسی فنی"
          icon={<ShieldCheck size={18} />}
        />
        <Stat
          label="نیازمند تأیید"
          value={String(pendingApprovals.length)}
          change="امروز"
          tone="danger"
          hint="قبل از اجرا یک نگاه بینداز"
          icon={<CircleAlert size={18} />}
        />
      </div>

      <section className="j-section">
        <div className="j-section-head">
          <div>
            <h2>ابزارها</h2>
            <p>هر ابزار، یک اتاق تخصصی؛ همه روی یک مغز برند و یک کیف پول.</p>
          </div>
          <Link to="/app/settings" className="j-text-link">
            مدیریت دسترسی <ArrowLeft size={15} />
          </Link>
        </div>

        <div className="j-ws-grid">
          {workspaces.map((workspace) => {
            const summary = (() => {
              switch (workspace.key) {
                case 'seo':
                  return {
                    label: 'یافتهٔ باز',
                    value: openFindings.length.toLocaleString('fa-IR'),
                    status: openFindings.length ? 'نیازمند بررسی' : 'سالم',
                  }
                case 'optimize':
                  return {
                    label: 'امتیاز سایت',
                    value: activeProject?.sites?.length ? healthScore.toLocaleString('fa-IR') : '—',
                    status: healthScore >= 80 ? 'خوب' : healthScore > 0 ? 'نیازمند بهبود' : 'بدون داده',
                  }
                case 'care':
                  return {
                    label: 'رخداد باز',
                    value: openIncidents.length.toLocaleString('fa-IR'),
                    status: openIncidents.length ? 'نیازمند بررسی' : 'پایدار',
                  }
                case 'branding': {
                  const completeness = Number(activeProject?.brand?.completeness ?? 0)
                  return {
                    label: 'Brand Kit',
                    value: completeness ? `%${completeness.toLocaleString('fa-IR')}` : '—',
                    status: completeness >= 100 ? '۱۰۰٪ کامل' : completeness ? 'در حال تکمیل' : 'شروع کنید',
                  }
                }
                default:
                  return { label: 'وضعیت', value: '—', status: 'شروع کنید' }
              }
            })()

            return (
              <Link key={workspace.key} to={workspace.to} className={`j-ws-card tone-${workspace.tone}${summary.status === '۱۰۰٪ کامل' ? ' complete' : ''}`}>
                <div className="j-ws-card-top">
                  <span className="j-ws-icon">
                    <workspace.icon size={22} variant="Broken" />
                  </span>
                  <span className="j-ws-status">{summary.status}</span>
                </div>
                <strong>{workspace.label}</strong>
                <p>{workspace.description}</p>
                <div className="j-ws-metric">
                  <span>{summary.label}</span>
                  <b>{summary.value}</b>
                </div>
              </Link>
            )
          })}
        </div>
      </section>

      <div className="j-home-grid">
        <div className="j-home-main">
          <Card>
            <CardHeader
              title="کارهای مهم امروز"
              subtitle="بر اساس اثر، ریسک و زمان"
              action={<Link to="/app/approvals" className="inline-link">همه <ArrowLeft size={14} /></Link>}
            />
            <div className="task-list">
              {pendingApprovals.map((approval) => (
                <Link to="/app/approvals" className="task-row" key={approval.id}>
                  <span className={`task-icon ${approval.product === 'seo' ? 'brand' : 'info'}`}>
                    {approval.product === 'seo' ? <Search size={18} /> : <ShieldCheck size={18} />}
                  </span>
                  <div className="task-body">
                    <strong>{approval.title}</strong>
                    <span>{approval.reason}</span>
                  </div>
                  <div className="task-meta">
                    <Badge tone={approval.risk === 'بالا' ? 'danger' : approval.risk === 'متوسط' ? 'warning' : 'success'}>{approval.risk}</Badge>
                    <span>{approval.credits} اعتبار</span>
                  </div>
                  <ArrowLeft size={16} className="task-arrow" />
                </Link>
              ))}
              {openIncidents.map((incident) => (
                <Link to={`/app/care/incidents/${incident.id}`} className="task-row" key={incident.id}>
                  <span className="task-icon danger"><Activity size={18} /></span>
                  <div className="task-body">
                    <strong>{incident.title}</strong>
                    <span>{incident.diagnosis}</span>
                  </div>
                  <div className="task-meta">
                    <StatusBadge status={incident.status} />
                  </div>
                  <ArrowLeft size={16} className="task-arrow" />
                </Link>
              ))}
            </div>
          </Card>

          <Card>
            <CardHeader
              title="آخرین اجراها"
              subtitle="تایم‌لاین و هزینهٔ هر اجرا"
              action={<Link to="/app/seo" className="inline-link">سئو <ArrowLeft size={14} /></Link>}
            />
            <div className="run-list">
              {lastRuns.map((run) => (
                <div className="run-row" key={run.id}>
                  <span className={`run-icon ${run.product === 'seo' ? 'brand' : 'info'}`}><Sparkles size={16} /></span>
                  <div className="run-body">
                    <strong>{run.title}</strong>
                    <span>{run.createdAt} · {run.cost} اعتبار</span>
                    <Progress value={run.progress} />
                  </div>
                  <StatusBadge status={run.status} />
                </div>
              ))}
            </div>
          </Card>
        </div>

        <div className="j-home-side">
          <Card className="j-credit-card">
            <CardHeader title="اعتبار و مصرف" subtitle="این ماه" />
            <div className="j-credit-value">
              <strong>{credits.toLocaleString('fa-IR')}</strong>
              <span>اعتبار باقی‌مانده</span>
            </div>
            <Progress value={Math.min(100, (usedThisMonth / planCredits) * 100)} tone="brand" />
            <div className="j-credit-row">
              <span>مصرف‌شده: {usedThisMonth.toLocaleString('fa-IR')}</span>
              <Link to="/app/wallet" className="inline-link">شارژ</Link>
            </div>
            <div className="j-credit-chips">
              <span>سئو ۳۲۰</span>
              <span>محتوا ۲۴۰</span>
              <span>پشتیبانی ۱۸۰</span>
            </div>
          </Card>

          <Card className="j-brain-card">
            <div className="j-brain-head">
              <span className="j-brain-icon"><Sparkles size={18} /></span>
              <div>
                <strong>مغز برند</strong>
                <span>نسخهٔ ۳ · به‌روزرسانی امروز</span>
              </div>
              <Badge tone="brand">فعال</Badge>
            </div>
            <p className="muted small">
              لحن، پالت و مخاطب برند برای همهٔ ابزارها فعال است. هر تولید قبل از انتشار با برند بررسی می‌شود.
            </p>
            <div className="j-brain-tags">
              <span>Lime / Graphite</span>
              <span>صمیمی و شفاف</span>
              <span>خریداران ۲۵–۴۵</span>
            </div>
            <Link to="/app/brand" className="j-text-link">
              ویرایش مغز برند <ArrowLeft size={15} />
            </Link>
          </Card>

          <Card>
            <CardHeader title="فعالیت اخیر" />
            <div className="activity-list">
              {activities.map((item) => (
                <div className="activity-row" key={item.id}>
                  <span className={`activity-dot ${item.tone}`} />
                  <div>
                    <strong>{item.title}</strong>
                    <span>{item.detail} · {item.time}</span>
                  </div>
                </div>
              ))}
            </div>
          </Card>
        </div>
      </div>

      <Card className="next-step-banner">
        <div className="next-step-icon"><Zap size={22} /></div>
        <div>
          <strong>قدم بعدی پیشنهادی</strong>
          <p>۵ عنوان تکراری را اصلاح کن و بعد مقالهٔ «خرید چای‌ساز» را پیش‌نویس کن. هر دو قابل بازگشت هستند.</p>
        </div>
        <Link to="/app/approvals"><Button size="sm">مشاهده <ArrowLeft size={15} /></Button></Link>
      </Card>
      <BrandWelcomeModal brandComplete={Number(activeProject?.brand?.completeness ?? 0) >= 100} />
    </div>
  )
}

function BrandWelcomeModal({ brandComplete }: { brandComplete: boolean }) {
  const { user } = useAuth()
  const navigate = useNavigate()
  const [open, setOpen] = useState(false)

  useEffect(() => {
    const key = `jarist-brand-welcome-${user?.id ?? 'guest'}`
    if (brandComplete) return
    if (!sessionStorage.getItem(key)) {
      setOpen(true)
      sessionStorage.setItem(key, '1')
    }
  }, [user?.id, brandComplete])

  if (!open) return null

  const go = (path: string) => {
    setOpen(false)
    navigate(path)
  }

  return createPortal(
    <div className="brand-welcome-backdrop" onClick={() => setOpen(false)}>
      <div className="brand-welcome-modal" role="dialog" aria-modal="true" aria-label="خوش آمدگویی" onClick={(event) => event.stopPropagation()}>
        <button type="button" className="brand-welcome-close" onClick={() => setOpen(false)} aria-label="بستن">×</button>
        <div className="brand-welcome-avatar">J</div>
        <span className="brand-welcome-kicker">دستیار هوشمند جاریست</span>
        <h2>سلام{user?.name ? ` ${user.name}` : ''}! من دستیار برند شما هستم.</h2>
        <p>
          قدم اول این است که اطلاعات کسب‌وکار شما را ثبت کنیم. بعد از آن، با هم هویت برند، لوگو، رنگ سازمانی
          و برندبوک را می‌سازیم. هر زمان سؤالی داشتی، من همین‌جا هستم.
        </p>
        <div className="brand-welcome-modal-actions">
          <button type="button" className="btn btn-primary btn-lg" onClick={() => go('/app/branding?mode=wizard')}>
            شروع برندبوک با دستیار
          </button>
          <button type="button" className="btn btn-secondary btn-lg" onClick={() => go('/app/branding?mode=manual')}>
            اطلاعات کسب‌وکار را دستی وارد می‌کنم
          </button>
        </div>
        <button type="button" className="brand-welcome-later" onClick={() => setOpen(false)}>فعلاً بعداً</button>
      </div>
    </div>,
    document.body,
  )
}
