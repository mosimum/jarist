import { Link } from 'react-router-dom'
import { Activity } from 'lucide-react'
import { Badge, Button, Card, CardHeader, Stat } from '../components/ui'
import { OptimizeNav } from '../components/OptimizeNav'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'

interface MonitorRow {
  id: string
  type: string
  severity: string
  title: string
  detail: string | null
  occurred_at: string | null
  workspace: string
}

export function OptimizeMonitor() {
  const { activeProject } = useProject()
  const events = useApiQuery<MonitorRow[]>(
    activeProject ? `/projects/${activeProject.id}/optimize/monitor?per_page=50` : null,
    [activeProject?.id],
  )

  if (!activeProject) {
    return <div className="page"><Card><CardHeader title="ابتدا پروژه را انتخاب کنید" /><Link to="/app"><Button>بازگشت</Button></Link></Card></div>
  }

  const rows = events.data ?? []
  const high = rows.filter((row) => row.severity === 'high' || row.severity === 'critical').length

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">بهینه‌سازی · پایش</span>
          <h1>رخدادهای سایت</h1>
          <p className="muted">هر تغییر و بررسی، در این تایم‌لاین ثبت می‌شود.</p>
        </div>
      </div>

      <OptimizeNav />

      <div className="stat-grid">
        <Stat label="رخدادها" value={rows.length.toLocaleString('fa-IR')} change="کل" tone="brand" hint="ثبت‌شده" icon={<Activity size={18} />} />
        <Stat label="هشدارهای مهم" value={high.toLocaleString('fa-IR')} change="نیازمند بررسی" tone={high ? 'danger' : 'success'} hint="severity بالا" icon={<Activity size={18} />} />
      </div>

      <Card>
        <CardHeader title="تایم‌لاین" subtitle="آخرین رخدادهای پایش" />
        <div className="j-monitor-list">
          {rows.map((row) => (
            <div key={row.id} className="j-monitor-row">
              <div>
                <strong>{row.title}</strong>
                <span>{row.detail ?? row.type} · {row.occurred_at ? new Intl.DateTimeFormat('fa-IR', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(row.occurred_at)) : '—'}</span>
              </div>
              <Badge tone={row.severity === 'critical' ? 'danger' : row.severity === 'high' ? 'warning' : 'neutral'}>{row.severity}</Badge>
            </div>
          ))}
        </div>
        {!events.loading && rows.length === 0 ? <p className="muted small">هنوز رخدادی ثبت نشده است. بررسی فنی را اجرا کنید.</p> : null}
      </Card>
    </div>
  )
}
