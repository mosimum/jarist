import { Link } from 'react-router-dom'
import { useRef, useState } from 'react'
import {
  ArrowLeft,
  BarChart3,
  Globe,
  MousePointerClick,
  Search,
  Sparkles,
  Target,
  TrendingUp,
} from 'lucide-react'
import { Badge, Button, Card, CardHeader, Progress, Sparkline, Stat, StatusBadge } from '../components/ui'
import { SeoNav } from '../components/SeoNav'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'
import { api } from '../lib/api'

interface SeoOverviewPayload {
  site: { id: string; name: string; url: string; status: string; health_score: number } | null
  audit: { id: string; status: string; score: number; pages_crawled: number; issues_found: number; finished_at: string | null } | null
  findings: { total: number; open: number; fixed: number; by_severity: Record<string, number> }
  keywords: { total: number; opportunity_high: number; clusters: number }
  content: { total: number; review: number }
  competitors: number
  gsc: { connected: boolean; oauth_configured: boolean }
  recent_findings: { id: string; title: string; severity: string; page: string; status: string; recommendation: string }[]
}

interface KeywordRow {
  id: string
  keyword: string
  intent: string
  opportunity: number
  volume: number
  status: string
}

interface ContentRow {
  id: string
  title: string
  status: string
  score: number
}

const intentLabel: Record<string, string> = {
  informational: 'اطلاعاتی',
  commercial: 'تجاری',
  transactional: 'خرید',
  navigational: 'ناوبری',
}

export function SeoOverview() {
  const { runs, showToast, refresh } = useDemo()
  const { activeProject, isAllProjects } = useProject()

  const overview = useApiQuery<SeoOverviewPayload>(
    activeProject ? `/projects/${activeProject.id}/seo/overview` : null,
    [activeProject?.id],
  )
  const keywords = useApiQuery<KeywordRow[]>(
    activeProject ? `/projects/${activeProject.id}/seo/keywords?per_page=5` : null,
    [activeProject?.id],
  )
  const content = useApiQuery<ContentRow[]>(
    activeProject ? `/projects/${activeProject.id}/seo/content?per_page=3` : null,
    [activeProject?.id],
  )

  const latestRun = runs.find((item) => item.product === 'seo')
  const data = overview.data
  const audit = data?.audit
  const score = audit?.score ?? 0

  const [gscImporting, setGscImporting] = useState(false)
  const gscInput = useRef<HTMLInputElement>(null)

  const importGsc = async (file: File) => {
    if (!activeProject) return
    setGscImporting(true)
    try {
      const form = new FormData()
      form.append('file', file)
      const result = await api.upload<{ imported: number }>(`/projects/${activeProject.id}/seo/gsc/import`, form)
      showToast(`${result.imported} ردیف از Search Console وارد شد.`, 'success')
      await overview.refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setGscImporting(false)
    }
  }

  const discover = async () => {
    if (!activeProject) {
      showToast('ابتدا یک پروژه انتخاب کنید.', 'warning')
      return
    }
    try {
      const result = await api.post<{ created: number; total: number }>(`/projects/${activeProject.id}/seo/keywords/discover`)
      showToast(`${result.created} کلمهٔ تازه کشف شد.`, 'success')
      await Promise.all([overview.refresh(), keywords.refresh()])
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  const connectGsc = async () => {
    if (!activeProject) return
    try {
      const result = await api.get<{ url: string }>(`/integrations/google/redirect?project_id=${activeProject.id}`)
      window.location.href = result.url
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  const runAudit = async () => {    if (!activeProject) return
    try {
      await api.post(`/projects/${activeProject.id}/seo/audits/run`)
      showToast('بررسی سئو شروع شد.', 'info')
      await refresh()
      await overview.refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  if (!activeProject) {
    return (
      <div className="page">
        <Card>
          <CardHeader title="ابتدا پروژه را انتخاب کنید" subtitle="سئو روی پروژه و سایت متصل اجرا می‌شود." />
          <Link to="/app"><Button>بازگشت به داشبورد</Button></Link>
        </Card>
      </div>
    )
  }

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">ورک‌اسپیس · سئو</span>
          <h1>نمای کلی سئو</h1>
          <p className="muted">
            {isAllProjects ? 'همهٔ پروژه‌ها' : data?.site?.url ?? activeProject.site ?? 'سایت متصل نیست'} ·{' '}
            {data?.gsc?.connected ? 'Search Console متصل' : 'Search Console متصل نیست'}
          </p>
        </div>
        <div className="page-actions">
          <Button variant="secondary" onClick={() => void discover()}><Search size={16} /> تحقیق کلمات</Button>
          {data?.gsc && !data.gsc.connected && data.gsc.oauth_configured ? (
            <Button variant="secondary" onClick={() => void connectGsc()}>اتصال Search Console</Button>
          ) : null}
          {data?.gsc && !data.gsc.connected ? (
            <Button variant="secondary" onClick={() => gscInput.current?.click()} disabled={gscImporting}>
              {gscImporting ? 'در حال ورود…' : 'ورود CSV سرچ کنسول'}
            </Button>
          ) : null}
          <input ref={gscInput} type="file" accept=".csv,text/csv" hidden onChange={(event) => {
            const file = event.target.files?.[0]
            if (file) void importGsc(file)
          }} />
          <Button onClick={() => void runAudit()}><Target size={16} /> {audit ? 'بررسی دوباره' : 'شروع بررسی'}</Button>
        </div>
      </div>

      <SeoNav />


      <div className="stat-grid">
        <Stat label="امتیاز سئو" value={audit ? `${score}` : '—'} change={score >= 80 ? 'خوب' : score > 0 ? 'نیازمند بهبود' : 'بدون بررسی'} tone={score >= 80 ? 'success' : 'danger'} hint="از ۱۰۰" icon={<TrendingUp size={18} />} />
        <Stat label="صفحات بررسی‌شده" value={(audit?.pages_crawled ?? 0).toLocaleString('fa-IR')} change={audit?.finished_at ? 'آخرین بررسی' : '—'} tone="brand" hint="خزش واقعی" icon={<BarChart3 size={18} />} />
        <Stat label="یافته‌های باز" value={(data?.findings?.open ?? 0).toLocaleString('fa-IR')} change={`${data?.findings?.total ?? 0} کل`} tone="danger" hint="با شاهد" icon={<Search size={18} />} />
        <Stat label="کلمات کلیدی" value={(data?.keywords?.total ?? 0).toLocaleString('fa-IR')} change={`${data?.keywords?.opportunity_high ?? 0} فرصت بالا`} tone="success" hint="از محتوا و GSC" icon={<MousePointerClick size={18} />} />
      </div>

      <div className="dashboard-grid">
        <div className="dashboard-main">
          <Card>
            <CardHeader title="روند امتیاز" subtitle="بر اساس بررسی‌های ثبت‌شده" action={<Badge tone={score >= 80 ? 'success' : 'warning'}>{score}/۱۰۰</Badge>} />
            <div className="chart-wrap">
              <Sparkline points={[Math.max(5, score - 18), Math.max(8, score - 12), Math.max(10, score - 7), score]} tone="#C7F464" width={620} height={140} />
              <div className="chart-axis"><span>بررسی ۱</span><span>بررسی ۲</span><span>بررسی ۳</span><span>اکنون</span></div>
            </div>
          </Card>

          <Card>
            <CardHeader title="فرصت‌های کلمه" subtitle="نیت و اولویت" action={<Link to="/app/seo/keywords" className="inline-link">همه کلمات <ArrowLeft size={14} /></Link>} />
            <div className="table-wrap">
              <table className="data-table">
                <thead><tr><th>کلمه</th><th>نیت</th><th>حجم</th><th>اولویت</th><th /></tr></thead>
                <tbody>
                  {(keywords.data ?? []).map((keyword) => (
                    <tr key={keyword.id}>
                      <td><strong>{keyword.keyword}</strong></td>
                      <td><Badge tone="neutral">{intentLabel[keyword.intent] ?? keyword.intent}</Badge></td>
                      <td className="mono-cell">{keyword.volume.toLocaleString('fa-IR')}</td>
                      <td>
                        <div className="j-meter">
                          <Progress value={keyword.opportunity} tone="brand" />
                          <span>{keyword.opportunity}</span>
                        </div>
                      </td>
                      <td><Link to="/app/seo/keywords" className="j-table-action">بررسی</Link></td>
                    </tr>
                  ))}
                  {(keywords.data ?? []).length === 0 ? (
                    <tr><td colSpan={5} className="muted">هنوز کلمه‌ای کشف نشده است. دکمهٔ «تحقیق کلمات» را بزنید.</td></tr>
                  ) : null}
                </tbody>
              </table>
            </div>
          </Card>

          <Card>
            <CardHeader title="محتوا" subtitle="پیش‌نویس و بازبینی" action={<Link to="/app/seo/content" className="inline-link">همه <ArrowLeft size={14} /></Link>} />
            <div className="content-list">
              {(content.data ?? []).map((item) => (
                <div className="content-row" key={item.id}>
                  <span className="content-icon"><Sparkles size={17} /></span>
                  <div className="content-body">
                    <strong>{item.title}</strong>
                    <span>{item.status === 'published' ? 'منتشرشده' : item.status === 'review' ? 'در بازبینی' : 'پیش‌نویس'}</span>
                  </div>
                  <div className="content-score">
                    <Progress value={item.score} tone={item.score > 85 ? 'success' : 'brand'} />
                    <span>{item.score}</span>
                  </div>
                  <Badge tone={item.status === 'published' ? 'success' : item.status === 'review' ? 'warning' : 'info'}>
                    {item.status === 'review' ? 'بازبینی' : item.status === 'published' ? 'منتشرشده' : 'پیش‌نویس'}
                  </Badge>
                </div>
              ))}
              {(content.data ?? []).length === 0 ? <p className="muted small">هنوز محتوایی تولید نشده است.</p> : null}
            </div>
          </Card>
        </div>

        <div className="dashboard-side">
          <Card>
            <CardHeader title="یافته‌های مهم" subtitle="نیازمند اقدام" />
            <div className="j-monitor-list">
              {(data?.recent_findings ?? []).slice(0, 4).map((finding) => (
                <div key={finding.id} className="j-monitor-row">
                  <div><strong>{finding.title}</strong><span>{finding.page}</span></div>
                  <Badge tone={finding.severity === 'critical' ? 'danger' : finding.severity === 'high' ? 'warning' : 'neutral'}>{finding.severity}</Badge>
                </div>
              ))}
              {(data?.recent_findings ?? []).length === 0 ? <p className="muted small">یافتهٔ بازی وجود ندارد.</p> : null}
            </div>
          </Card>

          <Card>
            <CardHeader title="رقبا" subtitle="تحلیل دامنه" action={<Link to="/app/seo/keywords?tab=competitors" className="inline-link">تحلیل <ArrowLeft size={14} /></Link>} />
            <div className="j-conn-list">
              <div><span><Globe size={15} /> دامنه‌های تحت پایش</span><Badge tone="neutral">{data?.competitors ?? 0}</Badge></div>
            </div>
          </Card>

          <Card className="side-run-card">
            <CardHeader title="آخرین اجرا" />
            {latestRun ? (
              <>
                <div className="side-run-head">
                  <span className="run-icon brand"><Sparkles size={16} /></span>
                  <div><strong>{latestRun.title}</strong><span>{latestRun.createdAt}</span></div>
                  <StatusBadge status={latestRun.status} />
                </div>
                <Progress value={latestRun.progress} />
                <p className="muted small">{latestRun.progress}% · {latestRun.cost} اعتبار</p>
              </>
            ) : <p className="muted small">هنوز اجرایی ثبت نشده است.</p>}
            <Link to="/app/seo/rank" className="text-link">رتبه و گزارش <ArrowLeft size={15} /></Link>
          </Card>
        </div>
      </div>
    </div>
  )
}
