import { useState } from 'react'
import { Link } from 'react-router-dom'
import { Activity, CircleAlert, RefreshCw, ShieldCheck } from 'lucide-react'
import { Badge, Button, Card, CardHeader, Stat } from '../components/ui'
import { CareNav } from '../components/CareNav'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'
import { api } from '../lib/api'

interface CareCheck {
  id: string
  type: string
  status: string
  message: string | null
  checked_at: string | null
}

interface CareOverviewPayload {
  site: { id: string; name: string; url: string; health_score: number } | null
  status: string
  open_incidents: number
  last_checks: CareCheck[]
  incidents: { id: string; title: string; severity: string; status: string; diagnosis: string | null }[]
  uptime_checks: number
  tickets_open: number
}

const checkLabels: Record<string, string> = {
  uptime: 'Uptime',
  ssl: 'SSL',
  backup: 'بکاپ',
  security: 'امنیت',
  performance: 'سرعت',
  updates: 'آپدیت‌ها',
}

export function CareOverview() {
  const { showToast, refresh } = useDemo()
  const { activeProject } = useProject()
  const [running, setRunning] = useState(false)

  const overview = useApiQuery<CareOverviewPayload>(
    activeProject ? `/projects/${activeProject.id}/care/overview` : null,
    [activeProject?.id],
  )

  const run = async () => {
    if (!activeProject) return
    setRunning(true)
    try {
      const report = await api.post<{ summary: string; incidents: number }>(`/projects/${activeProject.id}/care/checks`)
      showToast(report.summary, report.incidents ? 'warning' : 'success')
      await Promise.all([overview.refresh(), refresh()])
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setRunning(false)
    }
  }

  if (!activeProject) {
    return <div className="page"><Card><CardHeader title="ابتدا پروژه را انتخاب کنید" /><Link to="/app"><Button>بازگشت</Button></Link></Card></div>
  }

  const data = overview.data

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">پشتیبانی · نمای کلی</span>
          <h1>سلامت سایت</h1>
          <p className="muted">{data?.site?.url ?? activeProject.site ?? 'سایت متصل نیست'}</p>
        </div>
        <div className="page-actions">
          <Button variant="secondary" onClick={() => void run()} disabled={running}>
            {running ? <><RefreshCw size={16} className="spin" /> در حال بررسی</> : <><RefreshCw size={16} /> اجرای بررسی</>}
          </Button>
          <Link to="/app/care/incidents"><Button><CircleAlert size={16} /> رخدادها</Button></Link>
        </div>
      </div>

      <CareNav />

      <div className="care-hero-card">
        <div className="care-hero-head">
          <div>
            <span className="eyebrow">وضعیت کلی</span>
            <strong className="care-score">{data?.site?.health_score ?? 0}<small>/۱۰۰</small></strong>
            <Badge tone={data?.status === 'healthy' ? 'success' : 'warning'}>{data?.status === 'healthy' ? 'سالم' : 'نیازمند بررسی'}</Badge>
          </div>
          <div className="care-hero-meta">
            <span><Activity size={15} /> {data?.uptime_checks ?? 0} بررسی uptime</span>
            <span><ShieldCheck size={15} /> {data?.open_incidents ?? 0} رخداد باز</span>
          </div>
        </div>
        <div className="care-checks">
          {(data?.last_checks ?? []).map((check) => (
            <div className="care-check" key={check.id}>
              <span className={`check-icon ${check.status === 'ok' ? 'success' : check.status === 'critical' ? 'danger' : 'warning'}`}>
                {check.status === 'ok' ? <ShieldCheck size={16} /> : <CircleAlert size={16} />}
              </span>
              <div><strong>{checkLabels[check.type] ?? check.type}</strong><span>{check.message ?? '—'}</span></div>
              <Badge tone={check.status === 'ok' ? 'success' : check.status === 'critical' ? 'danger' : 'warning'}>{check.status}</Badge>
            </div>
          ))}
          {(data?.last_checks ?? []).length === 0 ? <p className="muted small">هنوز بررسی‌ای انجام نشده است. «اجرای بررسی» را بزنید.</p> : null}
        </div>
      </div>

      <div className="stat-grid">
        <Stat label="رخدادهای باز" value={(data?.open_incidents ?? 0).toLocaleString('fa-IR')} change="نیازمند اقدام" tone={data?.open_incidents ? 'danger' : 'success'} hint="بدون احتساب حل‌شده" icon={<CircleAlert size={18} />} />
        <Stat label="تیکت‌های باز" value={(data?.tickets_open ?? 0).toLocaleString('fa-IR')} change="پشتیبانی" tone="brand" hint="در انتظار پاسخ" icon={<Activity size={18} />} />
        <Stat label="آخرین بررسی" value={data?.last_checks?.[0]?.checked_at ? new Intl.DateTimeFormat('fa-IR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(data.last_checks[0].checked_at)) : '—'} change="زمان" tone="neutral" hint="پایش سلامت" icon={<ShieldCheck size={18} />} />
      </div>

      <Card>
        <CardHeader title="رخدادها" subtitle="آخرین موارد" action={<Link to="/app/care/incidents" className="inline-link">همه</Link>} />
        <div className="j-monitor-list">
          {(data?.incidents ?? []).map((incident) => (
            <Link key={incident.id} to={`/app/care/incidents/${incident.id}`} className="j-monitor-row">
              <div><strong>{incident.title}</strong><span>{incident.diagnosis ?? ''}</span></div>
              <Badge tone={incident.status === 'resolved' ? 'success' : 'danger'}>{incident.status === 'resolved' ? 'حل‌شده' : 'باز'}</Badge>
            </Link>
          ))}
          {(data?.incidents ?? []).length === 0 ? <p className="muted small">رخدادی ثبت نشده است.</p> : null}
        </div>
      </Card>
    </div>
  )
}
