import { Link, useParams } from 'react-router-dom'
import { ArrowLeft, CircleAlert } from 'lucide-react'
import { Badge, Button, Card, CardHeader } from '../components/ui'
import { CareNav } from '../components/CareNav'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'

interface IncidentDetail {
  id: string
  title: string
  severity: string
  status: string
  diagnosis: string | null
  evidence: string[] | null
  action: string | null
  risk: string
  rollback_available: boolean
  detected_at: string | null
  resolved_at: string | null
}

export function CareIncident() {
  const { id } = useParams()
  const { resolveIncident } = useDemo()
  const { activeProject } = useProject()
  const incident = useApiQuery<IncidentDetail>(
    activeProject && id ? `/projects/${activeProject.id}/care/incidents/${id}` : null,
    [activeProject?.id, id],
  )

  if (!activeProject || !id) {
    return <div className="page"><Card><CardHeader title="رخداد پیدا نشد" /><Link to="/app/care/incidents"><Button>بازگشت</Button></Link></Card></div>
  }

  const data = incident.data

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">پشتیبانی · رخداد</span>
          <h1>{data?.title ?? 'در حال دریافت…'}</h1>
          <p className="muted">{data?.diagnosis ?? ''}</p>
        </div>
        <div className="page-actions">
          <Link to="/app/care/incidents"><Button variant="secondary"><ArrowLeft size={16} /> رخدادها</Button></Link>
        </div>
      </div>

      <CareNav />

      <div className="dashboard-grid">
        <div className="dashboard-main">
          <Card>
            <CardHeader title="تشخیص و شاهد" subtitle="بر اساس بررسی واقعی" />
            <div className="j-drawer-body">
              <p>{data?.diagnosis ?? 'تشخیصی ثبت نشده است.'}</p>
              <ul>
                {(data?.evidence ?? []).map((item, index) => <li key={index}>{item}</li>)}
              </ul>
            </div>
          </Card>
          <Card>
            <CardHeader title="اقدام پیشنهادی" />
            <p className="muted">{data?.action ?? 'اقدامی ثبت نشده است.'}</p>
            <p className="muted small">ریسک: {data?.risk ?? 'کم'} · بازگشت: {data?.rollback_available ? 'دارد' : 'ندارد'}</p>
          </Card>
        </div>
        <div className="dashboard-side">
          <Card>
            <CardHeader title="وضعیت" />
            <Badge tone={data?.status === 'resolved' ? 'success' : 'danger'}>{data?.status === 'resolved' ? 'حل‌شده' : data?.status}</Badge>
            <p className="muted small">شدت: {data?.severity}</p>
            <p className="muted small">زمان تشخیص: {data?.detected_at ? new Intl.DateTimeFormat('fa-IR', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(data.detected_at)) : '—'}</p>
            {data?.status !== 'resolved' ? (
              <Button className="w-full" onClick={() => void resolveIncident(data!.id)}>
                <CircleAlert size={16} /> پیشنهاد اقدام
              </Button>
            ) : null}
          </Card>
        </div>
      </div>
    </div>
  )
}
