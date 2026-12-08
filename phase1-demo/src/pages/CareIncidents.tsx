import { Link } from 'react-router-dom'
import { CircleAlert } from 'lucide-react'
import { Badge, Button, Card, CardHeader, Stat } from '../components/ui'
import { CareNav } from '../components/CareNav'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'

interface IncidentRow {
  id: string
  title: string
  severity: string
  status: string
  diagnosis: string | null
  detected_at: string | null
  resolved_at: string | null
}

export function CareIncidents() {
  const { activeProject } = useProject()
  const incidents = useApiQuery<IncidentRow[]>(
    activeProject ? `/projects/${activeProject.id}/care/incidents?per_page=50` : null,
    [activeProject?.id],
  )

  if (!activeProject) {
    return <div className="page"><Card><CardHeader title="ابتدا پروژه را انتخاب کنید" /><Link to="/app"><Button>بازگشت</Button></Link></Card></div>
  }

  const rows = incidents.data ?? []
  const open = rows.filter((row) => row.status !== 'resolved').length

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">پشتیبانی · رخدادها</span>
          <h1>رخدادهای سایت</h1>
          <p className="muted">هر رخداد با تشخیص و شاهد ثبت می‌شود.</p>
        </div>
      </div>

      <CareNav />

      <div className="stat-grid">
        <Stat label="باز" value={open.toLocaleString('fa-IR')} change="نیازمند اقدام" tone={open ? 'danger' : 'success'} hint="بدون حل‌شده" icon={<CircleAlert size={18} />} />
        <Stat label="کل" value={rows.length.toLocaleString('fa-IR')} change="ثبت‌شده" tone="brand" hint="همهٔ رخدادها" icon={<CircleAlert size={18} />} />
      </div>

      <Card>
        <CardHeader title="فهرست رخدادها" />
        <div className="table-wrap">
          <table className="data-table">
            <thead><tr><th>عنوان</th><th>شدت</th><th>وضعیت</th><th>تشخیص</th><th /></tr></thead>
            <tbody>
              {rows.map((incident) => (
                <tr key={incident.id}>
                  <td><strong>{incident.title}</strong></td>
                  <td><Badge tone={incident.severity === 'critical' ? 'danger' : 'warning'}>{incident.severity}</Badge></td>
                  <td><Badge tone={incident.status === 'resolved' ? 'success' : 'danger'}>{incident.status === 'resolved' ? 'حل‌شده' : incident.status}</Badge></td>
                  <td>{incident.diagnosis ?? '—'}</td>
                  <td><Link to={`/app/care/incidents/${incident.id}`} className="j-table-action">مشاهده</Link></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {!incidents.loading && rows.length === 0 ? <p className="muted small">رخدادی ثبت نشده است.</p> : null}
      </Card>
    </div>
  )
}
