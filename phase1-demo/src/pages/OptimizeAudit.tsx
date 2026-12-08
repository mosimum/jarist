import { useState } from 'react'
import { Link } from 'react-router-dom'
import { RefreshCw, Wrench } from 'lucide-react'
import { Badge, Button, Card, CardHeader, Stat } from '../components/ui'
import { OptimizeNav } from '../components/OptimizeNav'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'
import { api } from '../lib/api'

interface Issue {
  severity?: string
  title: string
  page?: string
  detail?: string
}

interface IssuesPayload {
  check_id: string | null
  score: number | null
  issues: Issue[]
}

export function OptimizeAudit() {
  const { showToast, fixFinding, findings, refresh } = useDemo()
  const { activeProject } = useProject()
  const [running, setRunning] = useState(false)

  const issues = useApiQuery<IssuesPayload>(
    activeProject ? `/projects/${activeProject.id}/optimize/issues` : null,
    [activeProject?.id],
  )

  const run = async () => {
    if (!activeProject) return
    setRunning(true)
    try {
      await api.post(`/projects/${activeProject.id}/optimize/audits`)
      showToast('بررسی فنی کامل شد.', 'success')
      await Promise.all([issues.refresh(), refresh()])
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setRunning(false)
    }
  }

  if (!activeProject) {
    return <div className="page"><Card><CardHeader title="ابتدا پروژه را انتخاب کنید" /><Link to="/app"><Button>بازگشت</Button></Link></Card></div>
  }

  const rows = issues.data?.issues ?? []
  const fixable = findings.filter((item) => item.status === 'open' && item.category === 'فنی')

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">بهینه‌سازی · بررسی فنی</span>
          <h1>مشکلات فنی با شاهد</h1>
          <p className="muted">نتیجهٔ خزش واقعی سایت؛ هر اصلاح پیش از اعمال، تأیید شما را می‌خواهد.</p>
        </div>
        <div className="page-actions">
          <Button onClick={() => void run()} disabled={running}>
            {running ? <><RefreshCw size={16} className="spin" /> در حال بررسی</> : <><RefreshCw size={16} /> اجرای بررسی</>}
          </Button>
        </div>
      </div>

      <OptimizeNav />

      <div className="stat-grid">
        <Stat label="امتیاز" value={issues.data?.score != null ? String(issues.data.score) : '—'} change="از ۱۰۰" tone="brand" hint="آخرین بررسی" icon={<Wrench size={18} />} />
        <Stat label="مورد یافت‌شده" value={rows.length.toLocaleString('fa-IR')} change="این بررسی" tone="danger" hint="قابل اصلاح" icon={<Wrench size={18} />} />
        <Stat label="قابل اصلاح خودکار" value={fixable.length.toLocaleString('fa-IR')} change="با تأیید" tone="success" hint="یافته‌های سئو" icon={<Wrench size={18} />} />
      </div>

      <Card>
        <CardHeader title="موارد یافت‌شده" subtitle="نتیجهٔ آخرین بررسی فنی" />
        <div className="table-wrap">
          <table className="data-table">
            <thead><tr><th>مورد</th><th>شدت</th><th>صفحه</th><th>جزئیات</th></tr></thead>
            <tbody>
              {rows.map((issue, index) => (
                <tr key={`${issue.title}-${index}`}>
                  <td><strong>{issue.title}</strong></td>
                  <td><Badge tone={issue.severity === 'critical' ? 'danger' : issue.severity === 'high' ? 'warning' : 'neutral'}>{issue.severity ?? 'info'}</Badge></td>
                  <td className="mono-cell" dir="ltr">{issue.page ?? '—'}</td>
                  <td>{issue.detail ?? '—'}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {!issues.loading && rows.length === 0 ? <p className="muted small">موردی ثبت نشده است. بررسی فنی را اجرا کنید.</p> : null}
      </Card>

      <Card>
        <CardHeader title="اصلاح با تأیید" subtitle="یافته‌های قابل اصلاح از بررسی سئو" />
        <div className="finding-list">
          {fixable.slice(0, 8).map((finding) => (
            <div className="finding-row" key={finding.id}>
              <Badge tone={finding.severity === 'critical' ? 'danger' : finding.severity === 'high' ? 'warning' : 'neutral'}>{finding.severity}</Badge>
              <div className="finding-body"><strong>{finding.title}</strong><span>{finding.page}</span></div>
              <Button size="sm" variant="secondary" onClick={() => void fixFinding(finding.id)}>اصلاح</Button>
            </div>
          ))}
          {fixable.length === 0 ? <p className="muted small">یافتهٔ قابل اصلاحی وجود ندارد. ابتدا بررسی سئو را اجرا کنید.</p> : null}
        </div>
      </Card>
    </div>
  )
}
