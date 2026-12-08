import { Link, useParams } from 'react-router-dom'
import { ArrowLeft, FileText, Sparkles } from 'lucide-react'
import { Badge, Button, Card, CardHeader, EmptyState, Progress, StatusBadge } from '../components/ui'
import { useApiQuery } from '../hooks/useApi'

interface RunStep {
  id: string
  title: string
  detail: string | null
  status: string
  duration_ms: number | null
  cost: number
}

interface Artifact {
  id: string
  type: string
  title: string
  content: string | null
}

interface RunDetail {
  id: string
  title: string
  workspace: string
  status: string
  progress: number
  credits: number
  error: string | null
  created_at: string
  output: { summary?: string } | null
  steps: RunStep[]
  artifacts: Artifact[]
  approvals: { id: string; title: string; status: string; risk: string }[]
}

export function RunTimeline() {
  const { id } = useParams()
  const run = useApiQuery<RunDetail>(id ? `/runs/${id}` : null, [id])

  if (run.loading) {
    return <div className="page"><Card><p className="muted">در حال دریافت اجرا…</p></Card></div>
  }

  if (!run.data) {
    return (
      <div className="page">
        <EmptyState
          title="این اجرا پیدا نشد"
          description="ممکن است اجرا حذف شده یا به حساب شما تعلق نداشته باشد."
          action={<Link to="/app"><Button>بازگشت به داشبورد</Button></Link>}
        />
      </div>
    )
  }

  const data = run.data
  const done = data.steps.filter((step) => step.status === 'done').length

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <Link to="/app/approvals" className="back-link"><ArrowLeft size={15} /> تأییدها</Link>
          <h1>تایم‌لاین اجرا</h1>
          <p className="muted">{data.title} · {new Intl.DateTimeFormat('fa-IR', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(data.created_at))}</p>
        </div>
        <div className="page-actions"><StatusBadge status={data.status} /></div>
      </div>

      <div className="run-layout">
        <div>
          <Card>
            <CardHeader title="خلاصه" subtitle={`${done} از ${data.steps.length} مرحله`} action={<Badge tone="brand">{data.credits} اعتبار</Badge>} />
            <Progress value={data.progress} />
            <p className="muted">{data.output?.summary ?? 'در حال اجرا…'}</p>
            {data.error ? <p className="form-error">{data.error}</p> : null}
          </Card>

          <Card>
            <CardHeader title="مراحل" />
            <div className="j-monitor-list">
              {data.steps.map((step) => (
                <div key={step.id} className="j-monitor-row">
                  <div><strong>{step.title}</strong><span>{step.detail ?? ''}</span></div>
                  <Badge tone={step.status === 'done' ? 'success' : step.status === 'failed' ? 'danger' : step.status === 'running' ? 'warning' : 'neutral'}>{step.status}</Badge>
                </div>
              ))}
            </div>
          </Card>
        </div>

        <div className="dashboard-side">
          <Card>
            <CardHeader title="آرتیفکت‌ها" />
            {data.artifacts.length ? data.artifacts.map((artifact) => (
              <div key={artifact.id} className="j-monitor-row">
                <div><strong><FileText size={14} /> {artifact.title}</strong><span>{artifact.type}</span></div>
              </div>
            )) : <p className="muted small">آرتیفکتی ثبت نشده است.</p>}
          </Card>
          <Card>
            <CardHeader title="تأییدها" />
            {data.approvals.length ? data.approvals.map((approval) => (
              <div key={approval.id} className="j-monitor-row">
                <div><strong>{approval.title}</strong><span>ریسک {approval.risk}</span></div>
                <Link to="/app/approvals" className="j-table-action">بررسی</Link>
              </div>
            )) : <p className="muted small"><Sparkles size={14} /> تأییدی برای این اجرا نیست.</p>}
          </Card>
        </div>
      </div>
    </div>
  )
}
