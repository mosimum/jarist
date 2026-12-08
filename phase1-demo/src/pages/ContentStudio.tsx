import { useState } from 'react'
import { Link } from 'react-router-dom'
import { CalendarDays, FileText, Plus, Sparkles, Upload } from 'lucide-react'
import { Badge, Button, Card, CardHeader, Drawer, Progress } from '../components/ui'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'
import { api } from '../lib/api'

interface ContentRow {
  id: string
  title: string
  type: string
  status: string
  score: number
  body: string | null
  meta_title: string | null
  meta_description: string | null
  project_id: string | null
  created_at: string
}

interface CalendarRow {
  id: string
  title: string
  channel: string
  scheduled_for: string
  status: string
}

const statusLabel: Record<string, string> = {
  suggested: 'پیشنهادی',
  in_progress: 'در تولید',
  review: 'بازبینی',
  approved: 'تأییدشده',
  published: 'منتشرشده',
  archived: 'بایگانی',
  planned: 'برنامه‌ریزی‌شده',
}

export function ContentStudio() {
  const { showToast } = useDemo()
  const { activeProject } = useProject()
  const [prompt, setPrompt] = useState('')
  const [generating, setGenerating] = useState(false)
  const [selected, setSelected] = useState<ContentRow | null>(null)

  const items = useApiQuery<ContentRow[]>('/content/items?per_page=50', [activeProject?.id])
  const calendar = useApiQuery<CalendarRow[]>('/content/calendar?per_page=50', [activeProject?.id])

  const generate = async () => {
    if (!prompt.trim()) {
      showToast('موضوع یا بریف محتوا را بنویسید.', 'warning')
      return
    }
    setGenerating(true)
    try {
      await api.post('/content/items', { prompt: prompt.trim(), project_id: activeProject?.id ?? null })
      setPrompt('')
      showToast('محتوا تولید شد.', 'success')
      await items.refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setGenerating(false)
    }
  }

  const publish = async (item: ContentRow) => {
    try {
      await api.post(`/content/items/${item.id}/publish`)
      showToast('درخواست انتشار در صندوق تأیید ثبت شد.', 'success')
      await items.refresh()
      setSelected(null)
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  const schedule = async (item: ContentRow) => {
    const date = window.prompt('تاریخ انتشار (YYYY-MM-DD)', new Date().toISOString().slice(0, 10))
    if (!date) return
    try {
      await api.post('/content/calendar', {
        title: item.title,
        channel: 'blog',
        scheduled_for: date,
        project_id: item.project_id,
        content_item_id: item.id,
      })
      showToast('به تقویم محتوا اضافه شد.', 'success')
      await calendar.refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">ورک‌اسپیس · محتوا</span>
          <h1>محتوا با لحن برند و ساختار سئو</h1>
          <p className="muted">از بریف تا پیش‌نویس، بازبینی و انتشار.</p>
        </div>
        <div className="page-actions">
          <Link to="/app/library"><Button variant="secondary"><FileText size={16} /> کتابخانه</Button></Link>
        </div>
      </div>

      <Card>
        <CardHeader title="تولید محتوای تازه" subtitle="موضوع یا بریف را بنویسید؛ پیش‌نویس کامل ساخته می‌شود." />
        <div className="j-inline-form">
          <input value={prompt} onChange={(event) => setPrompt(event.target.value)} placeholder="مثلاً ۵ ایدهٔ پست اینستاگرام برای یلدا" />
          <Button onClick={() => void generate()} disabled={generating}><Sparkles size={16} /> {generating ? 'در حال تولید…' : 'تولید'}</Button>
        </div>
      </Card>

      <div className="j-two-col">
        <Card>
          <CardHeader title="محتوا" subtitle="آخرین آیتم‌ها" />
          <div className="content-list">
            {(items.data ?? []).map((item) => (
              <div className="content-row" key={item.id}>
                <span className="content-icon"><FileText size={17} /></span>
                <div className="content-body"><strong>{item.title}</strong><span>{item.type} · {statusLabel[item.status] ?? item.status}</span></div>
                <div className="content-score"><Progress value={item.score} tone={item.score > 85 ? 'success' : 'brand'} /><span>{item.score}</span></div>
                <Button size="sm" variant="secondary" onClick={() => setSelected(item)}>مشاهده</Button>
              </div>
            ))}
            {!items.loading && (items.data ?? []).length === 0 ? <p className="muted small">هنوز محتوایی تولید نشده است.</p> : null}
          </div>
        </Card>

        <Card>
          <CardHeader title="تقویم محتوا" subtitle="زمان‌بندی انتشار" action={<CalendarDays size={18} />} />
          <div className="j-cluster-list">
            {(calendar.data ?? []).map((entry) => (
              <div key={entry.id} className="j-cluster-row">
                <span>{entry.title}</span>
                <strong>{entry.channel} · {entry.scheduled_for}</strong>
              </div>
            ))}
            {(calendar.data ?? []).length === 0 ? <p className="muted small">تقویم خالی است. از آیتم‌های محتوا زمان‌بندی کنید.</p> : null}
          </div>
        </Card>
      </div>

      <Drawer open={Boolean(selected)} onClose={() => setSelected(null)} title={selected?.title ?? ''}>
        {selected ? (
          <div className="j-drawer-body">
            <div className="j-drawer-meta">
              <Badge tone="brand">امتیاز {selected.score}</Badge>
              <Badge tone="neutral">{statusLabel[selected.status] ?? selected.status}</Badge>
            </div>
            <p className="muted small">{selected.meta_description ?? '—'}</p>
            <div className="j-article-preview" dir="rtl">
              {(selected.body ?? '').split('\n').map((line, index) => <p key={index}>{line || '\u00A0'}</p>)}
            </div>
            <div className="j-drawer-actions">
              <Button onClick={() => void publish(selected)}><Upload size={16} /> درخواست انتشار</Button>
              <Button variant="secondary" onClick={() => void schedule(selected)}><Plus size={16} /> افزودن به تقویم</Button>
            </div>
          </div>
        ) : null}
      </Drawer>
    </div>
  )
}
