import { useState } from 'react'
import { Link } from 'react-router-dom'
import { Clock, GitBranch, Play, Plus, Workflow as WorkflowIcon, Zap } from 'lucide-react'
import { Badge, Button, Card, CardHeader } from '../components/ui'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'
import { api } from '../lib/api'

interface Template {
  id: string
  key: string
  name: string
  category: string
  description: string | null
  definition: { trigger?: { type?: string }; steps?: { type: string; name: string }[] }
}

interface WorkflowRow {
  id: string
  name: string
  status: string
  trigger_type: string
  runs_count: number
  last_run_at: string | null
}

interface RunRow {
  id: string
  status: string
  trigger: string
  created_at: string
  steps: { id: string; name: string; status: string }[]
}

export function WorkflowStudio() {
  const { showToast } = useDemo()
  const { activeProject } = useProject()
  const [selected, setSelected] = useState<string | null>(null)
  const [creating, setCreating] = useState(false)

  const templates = useApiQuery<Template[]>('/workflow/templates')
  const workflows = useApiQuery<WorkflowRow[]>('/workflows?per_page=30', [activeProject?.id])
  const current = workflows.data?.find((item) => item.id === selected) ?? workflows.data?.[0] ?? null
  const runs = useApiQuery<RunRow[]>(current ? `/workflows/${current.id}/runs` : null, [current?.id])

  const createFromTemplate = async (template: Template) => {
    setCreating(true)
    try {
      await api.post('/workflows', {
        name: template.name,
        description: template.description,
        template_key: template.key,
        project_id: activeProject?.id ?? null,
      })
      showToast('ورک‌فلو ساخته شد.', 'success')
      await workflows.refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setCreating(false)
    }
  }

  const activate = async (id: string) => {
    try {
      const result = await api.post<{ approval_id: string }>(`/workflows/${id}/activate`)
      showToast('درخواست فعال‌سازی در صف تأیید ثبت شد.', 'success')
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  const run = async (id: string, dryRun: boolean) => {
    try {
      await api.post(`/workflows/${id}/run`, { dry_run: dryRun })
      showToast(dryRun ? 'اجرای آزمایشی انجام شد.' : 'ورک‌فلو اجرا شد.', 'success')
      await runs.refresh()
      await workflows.refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">ورک‌اسپیس · ورک‌فلو</span>
          <h1>کارهای تکراری را خودکار کنید</h1>
          <p className="muted">قالب، نسخه، اجرای آزمایشی و لاگ کامل.</p>
        </div>
      </div>

      <div className="j-two-col">
        <Card>
          <CardHeader title="قالب‌های آماده" subtitle="با یک کلیک ورک‌فلو بسازید" />
          <div className="j-template-grid">
            {(templates.data ?? []).map((template) => (
              <Card key={template.id} className="j-template-card">
                <div className="j-template-top">
                  <span className="j-template-icon"><WorkflowIcon size={17} /></span>
                  <Badge tone="neutral">{template.category}</Badge>
                </div>
                <strong>{template.name}</strong>
                <p className="muted small">{template.description}</p>
                <p className="muted small"><Clock size={13} /> {template.definition.trigger?.type ?? 'manual'} · {(template.definition.steps ?? []).length} مرحله</p>
                <Button size="sm" onClick={() => void createFromTemplate(template)} disabled={creating}><Plus size={15} /> ساخت</Button>
              </Card>
            ))}
          </div>
        </Card>

        <Card>
          <CardHeader title="ورک‌فلوهای من" subtitle="حساب و پروژه" />
          <div className="j-cluster-list">
            {(workflows.data ?? []).map((workflow) => (
              <button key={workflow.id} type="button" className={`j-cluster-row ${current?.id === workflow.id ? 'active' : ''}`} onClick={() => setSelected(workflow.id)}>
                <span>{workflow.name}</span>
                <strong>{workflow.status} · {workflow.runs_count} اجرا</strong>
              </button>
            ))}
            {(workflows.data ?? []).length === 0 ? <p className="muted small">هنوز ورک‌فلویی نساخته‌اید.</p> : null}
          </div>
        </Card>
      </div>

      {current ? (
        <>
          <Card>
            <CardHeader
              title={current.name}
              subtitle={`تریگر: ${current.trigger_type} · وضعیت: ${current.status}`}
              action={<div className="page-actions"><Button size="sm" variant="secondary" onClick={() => void run(current.id, true)}><Play size={15} /> اجرای آزمایشی</Button><Button size="sm" variant="secondary" onClick={() => void activate(current.id)}><GitBranch size={15} /> فعال‌سازی</Button><Button size="sm" onClick={() => void run(current.id, false)}><Zap size={15} /> اجرا</Button></div>}
            />
            <p className="muted small">هر اجرا با لاگ کامل ثبت می‌شود؛ فعال‌سازی خودکار نیاز به تأیید دارد.</p>
            <Link to="/app/approvals" className="text-link"><GitBranch size={15} /> صندوق تأیید</Link>
          </Card>

          <Card>
            <CardHeader title="اجراها" subtitle="تاریخچه" />
            <div className="table-wrap">
              <table className="data-table">
                <thead><tr><th>وضعیت</th><th>تریگر</th><th>مراحل</th><th>زمان</th></tr></thead>
                <tbody>
                  {(runs.data ?? []).map((runRow) => (
                    <tr key={runRow.id}>
                      <td><Badge tone={runRow.status === 'completed' ? 'success' : runRow.status === 'failed' ? 'danger' : 'warning'}>{runRow.status}</Badge></td>
                      <td>{runRow.trigger}</td>
                      <td>{(runRow.steps ?? []).map((step) => step.name).join(' → ') || '—'}</td>
                      <td className="mono-cell">{new Intl.DateTimeFormat('fa-IR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(runRow.created_at))}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            {!runs.loading && (runs.data ?? []).length === 0 ? <p className="muted small">هنوز اجرایی ثبت نشده است.</p> : null}
          </Card>
        </>
      ) : null}
    </div>
  )
}
