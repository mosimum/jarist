import { useState } from 'react'
import { Link } from 'react-router-dom'
import { ArrowLeft, CircleAlert, Gauge, Package, RefreshCw, Search, ShieldCheck } from 'lucide-react'
import { Badge, Button, Card, CardHeader, Progress, Stat, StatusBadge } from '../components/ui'
import { OptimizeNav } from '../components/OptimizeNav'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'
import { api } from '../lib/api'

interface OptimizeOverviewPayload {
  site: { id: string; name: string; url: string; health_score: number; status: string } | null
  latest_check: { id: string; type: string; status: string; score: number; issues_count: number; checked_at: string | null } | null
  checks_count: number
  open_findings: number
  products: number
  vitals: { lcp: string | null; cls: string | null; performance_score: number } | null
  monitor_events: { id: string; title: string; detail: string | null; severity: string; occurred_at: string | null }[]
}

export function OptimizeOverview() {
  const { findings, runAudit, showToast, refresh } = useDemo()
  const { activeProject, isAllProjects } = useProject()
  const [running, setRunning] = useState(false)
  const [cwv, setCwv] = useState<{ score: number; lcp: number | null; cls: number | null; inp: number | null; fcp: number | null; ttfb: number | null } | null>(null)

  const measureCwv = async () => {
    if (!activeProject) return
    try {
      const result = await api.post<{ score: number; lcp: number | null; cls: number | null; inp: number | null; fcp: number | null; ttfb: number | null }>(`/projects/${activeProject.id}/optimize/pagespeed`)
      setCwv(result)
      showToast('Core Web Vitals اندازه‌گیری شد.', 'success')
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  const overview = useApiQuery<OptimizeOverviewPayload>(
    activeProject ? `/projects/${activeProject.id}/optimize/overview` : null,
    [activeProject?.id],
  )

  const data = overview.data
  const score = data?.latest_check?.score ?? 0
  const openFindings = findings.filter((item) => item.status === 'open')
  const highFindings = openFindings.filter((item) => item.severity === 'high' || item.severity === 'critical')

  const audit = async () => {
    if (!activeProject) return
    setRunning(true)
    try {
      await api.post(`/projects/${activeProject.id}/optimize/audits`)
      showToast('بررسی فنی انجام شد.', 'success')
      await refresh()
      await overview.refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setRunning(false)
    }
  }

  if (!activeProject) {
    return <div className="page"><Card><CardHeader title="ابتدا پروژه را انتخاب کنید" /><Link to="/app"><Button>بازگشت</Button></Link></Card></div>
  }

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">بهینه‌سازی · نمای کلی</span>
          <h1>سایت را سریع و سالم نگه دارید</h1>
          <p className="muted">{isAllProjects ? 'همهٔ پروژه‌ها' : data?.site?.url ?? activeProject.site ?? 'سایت متصل نیست'}</p>
        </div>
        <div className="page-actions">
          <Button variant="secondary" onClick={() => void audit()} disabled={running}>
            {running ? <><RefreshCw size={16} className="spin" /> در حال بررسی</> : <><RefreshCw size={16} /> بررسی فنی</>}
          </Button>
          <Button variant="secondary" onClick={() => void measureCwv()}><Gauge size={16} /> اندازه‌گیری CWV</Button>
          <Button onClick={() => void runAudit()}><Search size={16} /> بررسی سئو</Button>
        </div>
      </div>

      <OptimizeNav />

      <div className="stat-grid">
        <Stat label="امتیاز فنی" value={data?.latest_check ? String(score) : '—'} change={score >= 80 ? 'خوب' : score > 0 ? 'نیازمند بهبود' : 'بدون بررسی'} tone={score >= 80 ? 'success' : 'danger'} hint="از ۱۰۰" icon={<Gauge size={18} />} />
        <Stat label="LCP" value={data?.vitals?.lcp ? `${data.vitals.lcp}s` : '—'} change={data?.vitals ? 'اندازه‌گیری' : 'بدون داده'} tone="neutral" hint="Core Web Vitals" icon={<CircleAlert size={18} />} />
        <Stat label="یافته‌های باز" value={data?.open_findings?.toLocaleString('fa-IR') ?? '۰'} change={`${highFindings.length} مهم`} tone="danger" hint="نیازمند اقدام" icon={<ShieldCheck size={18} />} />
        <Stat label="محصولات بررسی‌شده" value={(data?.products ?? 0).toLocaleString('fa-IR')} change={data?.products ? 'ووکامرس' : 'متصل نیست'} tone="brand" hint="بهینه‌سازی محصول" icon={<Package size={18} />} />
      </div>

      <div className="dashboard-grid">
        <div className="dashboard-main">
          <Card>
            <CardHeader title="امتیاز و وضعیت" subtitle="نتیجهٔ آخرین بررسی فنی" action={<Badge tone={score >= 80 ? 'success' : 'warning'}>{score}/۱۰۰</Badge>} />
            <div className="j-optimize-score">
              <div className="score-ring">
                <svg viewBox="0 0 120 120" width="148" height="148" aria-hidden="true">
                  <circle cx="60" cy="60" r="50" fill="none" stroke="var(--border)" strokeWidth="9" />
                  <circle cx="60" cy="60" r="50" fill="none" stroke="var(--brand)" strokeWidth="9" strokeLinecap="round" strokeDasharray="314" strokeDashoffset={314 - (314 * score) / 100} transform="rotate(-90 60 60)" />
                </svg>
                <div><strong>{score}</strong><span>/۱۰۰</span></div>
              </div>
              <div className="score-breakdown">
                <div><span>آخرین بررسی</span><Progress value={score} tone="brand" /><strong>{score}</strong></div>
                <div><span>موارد قابل اصلاح</span><Progress value={Math.min(100, (data?.latest_check?.issues_count ?? 0) * 8)} tone="danger" /><strong>{data?.latest_check?.issues_count ?? 0}</strong></div>
                <div><span>تعداد بررسی‌ها</span><Progress value={Math.min(100, (data?.checks_count ?? 0) * 10)} tone="warning" /><strong>{data?.checks_count ?? 0}</strong></div>
              </div>
            </div>
          </Card>

          <Card>
            <CardHeader title="موارد مهم" subtitle="یافته‌های باز با اثر بالا" action={<Link to="/app/optimize/audit" className="inline-link">همه <ArrowLeft size={14} /></Link>} />
            <div className="finding-list">
              {(highFindings.length ? highFindings : openFindings).slice(0, 5).map((finding) => (
                <div className="finding-row" key={finding.id}>
                  <Badge tone={finding.severity === 'critical' ? 'danger' : finding.severity === 'high' ? 'warning' : 'neutral'}>{finding.severity}</Badge>
                  <div className="finding-body"><strong>{finding.title}</strong><span>{finding.page}</span></div>
                  <Link to="/app/optimize/audit" className="icon-btn" aria-label="مشاهده"><ArrowLeft size={16} /></Link>
                </div>
              ))}
              {openFindings.length === 0 ? <p className="muted small">یافتهٔ بازی وجود ندارد. بررسی فنی را اجرا کنید.</p> : null}
            </div>
          </Card>
        </div>

        <div className="dashboard-side">
          <Card>
            <CardHeader title="رخدادهای پایش" />
            <div className="j-monitor-list">
              {(data?.monitor_events ?? []).slice(0, 5).map((event) => (
                <div key={event.id} className="j-monitor-row">
                  <div><strong>{event.title}</strong><span>{event.detail ?? ''}</span></div>
                  <StatusBadge status={event.severity === 'critical' ? 'failed' : event.severity === 'high' ? 'running' : 'completed'} />
                </div>
              ))}
              {(data?.monitor_events ?? []).length === 0 ? <p className="muted small">رخدادی ثبت نشده است.</p> : null}
            </div>
          </Card>
          <Card>
            <CardHeader title="Core Web Vitals" subtitle="PageSpeed Insights" action={<Gauge size={18} />} />
            {cwv ? (
              <div className="j-brand-fields">
                <div><span>امتیاز عملکرد</span><strong>{cwv.score}</strong></div>
                <div><span>LCP</span><strong>{cwv.lcp ?? '—'} ms</strong></div>
                <div><span>CLS</span><strong>{cwv.cls ?? '—'}</strong></div>
                <div><span>TBT/INP</span><strong>{cwv.inp ?? '—'} ms</strong></div>
                <div><span>FCP</span><strong>{cwv.fcp ?? '—'} ms</strong></div>
                <div><span>TTFB</span><strong>{cwv.ttfb ?? '—'} ms</strong></div>
              </div>
            ) : (
              <p className="muted small">با دکمهٔ «اندازه‌گیری CWV» مقادیر واقعی موبایل را بگیرید.</p>
            )}
          </Card>

          <Card>
            <CardHeader title="وضعیت سایت" />
            <p className="muted small">وضعیت اتصال: {data?.site?.status === 'connected' ? 'متصل' : data?.site ? data.site.status : 'بدون سایت'}</p>
            <p className="muted small">سلامت: {data?.site?.health_score ?? 0} از ۱۰۰</p>
            <Link to="/app/optimize/audit" className="text-link">جزئیات بررسی <ArrowLeft size={15} /></Link>
          </Card>
        </div>
      </div>
    </div>
  )
}
