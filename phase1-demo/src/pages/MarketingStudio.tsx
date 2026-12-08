import { useState } from 'react'
import { Link } from 'react-router-dom'
import { BarChart3, CalendarDays, Megaphone, RefreshCw } from 'lucide-react'
import { Badge, Button, Card, CardHeader, Stat } from '../components/ui'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'
import { api } from '../lib/api'

interface Campaign {
  id: string
  name: string
  objective: string | null
  status: string
  budget_toman: number
  channels: { key: string; name: string; share: number; role: string }[] | null
  plan: { calendar?: { week: number; focus: string; actions: string[] }[]; kpis?: { label: string; target: string }[] } | null
}

interface Report {
  totals: { impressions: number; clicks: number; leads: number; conversions: number; spend_toman: number; revenue_toman: number; ctr: number; roas: number | null }
  by_channel: { channel: string; impressions: number; clicks: number; leads: number }[]
}

export function MarketingStudio() {
  const { showToast } = useDemo()
  const { activeProject } = useProject()
  const [generating, setGenerating] = useState(false)
  const [selected, setSelected] = useState<string | null>(null)

  const campaigns = useApiQuery<Campaign[]>(
    activeProject ? `/projects/${activeProject.id}/campaigns?per_page=30` : null,
    [activeProject?.id],
  )

  const current = campaigns.data?.find((item) => item.id === selected) ?? campaigns.data?.[0] ?? null
  const report = useApiQuery<Report>(
    activeProject && current ? `/projects/${activeProject.id}/campaigns/${current.id}/report` : null,
    [activeProject?.id, current?.id],
  )

  const generate = async () => {
    if (!activeProject) return
    setGenerating(true)
    try {
      await api.post(`/projects/${activeProject.id}/campaigns`, { prompt: 'کمپین رشد برای ' + activeProject.name })
      showToast('پلن کمپین ساخته شد.', 'success')
      await campaigns.refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setGenerating(false)
    }
  }

  if (!activeProject) {
    return <div className="page"><Card><CardHeader title="ابتدا پروژه را انتخاب کنید" /><Link to="/app"><Button>بازگشت</Button></Link></Card></div>
  }

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">ورک‌اسپیس · مارکتینگ</span>
          <h1>کمپین با داده، اجرا با تأیید</h1>
          <p className="muted">پلن، کانال‌ها، تقویم و گزارش عملکرد.</p>
        </div>
        <div className="page-actions">
          <Button variant="secondary" onClick={() => void report.refresh()}><RefreshCw size={16} /> به‌روزرسانی گزارش</Button>
          <Button onClick={() => void generate()} disabled={generating}><Megaphone size={16} /> {generating ? 'در حال طراحی…' : 'کمپین تازه'}</Button>
        </div>
      </div>

      {(campaigns.data ?? []).length === 0 ? (
        <Card>
          <CardHeader title="هنوز کمپینی ساخته نشده است" subtitle="با یک کلیک، پلن کمپین با هدف، مخاطب، کانال، تقویم و شاخص‌ها ساخته می‌شود." />
          <Button onClick={() => void generate()} disabled={generating}>طراحی کمپین</Button>
        </Card>
      ) : (
        <>
          <div className="j-content-tabs">
            {(campaigns.data ?? []).map((campaign) => (
              <button key={campaign.id} type="button" className={current?.id === campaign.id ? 'active' : ''} onClick={() => setSelected(campaign.id)}>
                {campaign.name}
              </button>
            ))}
          </div>

          {current ? (
            <>
              <div className="stat-grid">
                <Stat label="هدف" value={current.objective ?? 'رشد'} change="کمپین" tone="brand" hint={current.name} icon={<Megaphone size={18} />} />
                <Stat label="وضعیت" value={current.status} change="چرخه" tone={current.status === 'active' ? 'success' : 'neutral'} hint="برنامه‌ریزی‌شده" icon={<CalendarDays size={18} />} />
                <Stat label="بودجه" value={`${current.budget_toman.toLocaleString('fa-IR')}`} change="تومان" tone="danger" hint="قابل تنظیم" icon={<BarChart3 size={18} />} />
              </div>

              <div className="j-two-col">
                <Card>
                  <CardHeader title="کانال‌ها" subtitle="سهم پیشنهادی" />
                  <div className="j-cluster-list">
                    {(current.channels ?? []).map((channel) => (
                      <div key={channel.key} className="j-cluster-row">
                        <span>{channel.name}</span>
                        <strong>{channel.share}٪ · {channel.role}</strong>
                      </div>
                    ))}
                  </div>
                </Card>
                <Card>
                  <CardHeader title="تقویم اجرا" subtitle="چهار هفته" />
                  <div className="j-cluster-list">
                    {(current.plan?.calendar ?? []).map((week) => (
                      <div key={week.week} className="j-cluster-row">
                        <span>هفتهٔ {week.week} — {week.focus}</span>
                        <strong>{week.actions.join(' · ')}</strong>
                      </div>
                    ))}
                  </div>
                </Card>
              </div>

              <Card>
                <CardHeader title="شاخص‌ها" subtitle="هدف‌گذاری" />
                <div className="j-brand-fields">
                  {(current.plan?.kpis ?? []).map((kpi) => (
                    <div key={kpi.label}><span>{kpi.label}</span><strong>{kpi.target}</strong></div>
                  ))}
                </div>
              </Card>

              <Card>
                <CardHeader title="عملکرد واقعی" subtitle="از متریک‌های ثبت‌شده" />
                <div className="table-wrap">
                  <table className="data-table">
                    <thead><tr><th>شاخص</th><th>مقدار</th></tr></thead>
                    <tbody>
                      <tr><td>نمایش</td><td className="mono-cell">{report.data?.totals.impressions.toLocaleString('fa-IR') ?? '۰'}</td></tr>
                      <tr><td>کلیک</td><td className="mono-cell">{report.data?.totals.clicks.toLocaleString('fa-IR') ?? '۰'}</td></tr>
                      <tr><td>سرنخ</td><td className="mono-cell">{report.data?.totals.leads.toLocaleString('fa-IR') ?? '۰'}</td></tr>
                      <tr><td>تبدیل</td><td className="mono-cell">{report.data?.totals.conversions.toLocaleString('fa-IR') ?? '۰'}</td></tr>
                      <tr><td>هزینه</td><td className="mono-cell">{report.data?.totals.spend_toman.toLocaleString('fa-IR') ?? '۰'} تومان</td></tr>
                      <tr><td>درآمد</td><td className="mono-cell">{report.data?.totals.revenue_toman.toLocaleString('fa-IR') ?? '۰'} تومان</td></tr>
                    </tbody>
                  </table>
                </div>
                {(report.data?.totals.impressions ?? 0) === 0 ? <p className="muted small">هنوز متریکی ثبت نشده است. پس از اجرای کمپین، داده‌ها اینجا نمایش داده می‌شوند.</p> : null}
              </Card>
            </>
          ) : null}
        </>
      )}
    </div>
  )
}
