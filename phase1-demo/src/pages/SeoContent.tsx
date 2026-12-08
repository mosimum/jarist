import { useState } from 'react'
import { Link } from 'react-router-dom'
import { FileText, Plus, Sparkles, Upload } from 'lucide-react'
import { Badge, Button, Card, CardHeader, Drawer, Progress } from '../components/ui'
import { SeoNav } from '../components/SeoNav'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'
import { api } from '../lib/api'

interface ContentRow {
  id: string
  title: string
  status: string
  score: number
  body: string | null
  meta_title: string | null
  meta_description: string | null
  created_at: string
  type: string
}

const statusLabel: Record<string, string> = {
  suggested: 'پیشنهادی',
  in_progress: 'در تولید',
  review: 'بازبینی',
  approved: 'تأییدشده',
  published: 'منتشرشده',
  archived: 'بایگانی',
}

export function SeoContent() {
  const { showToast } = useDemo()
  const { activeProject } = useProject()
  const [prompt, setPrompt] = useState('')
  const [generating, setGenerating] = useState(false)
  const [selected, setSelected] = useState<ContentRow | null>(null)

  const items = useApiQuery<ContentRow[]>(
    activeProject ? `/projects/${activeProject.id}/seo/content?per_page=50` : null,
    [activeProject?.id],
  )

  const generate = async () => {
    if (!activeProject || !prompt.trim()) {
      showToast('موضوع محتوا را وارد کنید.', 'warning')
      return
    }
    setGenerating(true)
    try {
      await api.post('/content/items', { prompt: prompt.trim(), project_id: activeProject.id })
      setPrompt('')
      showToast('محتوای جدید تولید شد و در بازبینی قرار گرفت.', 'success')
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
      showToast('درخواست انتشار ساخته شد و در صندوق تأیید است.', 'success')
      await items.refresh()
      setSelected(null)
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  if (!activeProject) {
    return <div className="page"><Card><CardHeader title="ابتدا پروژه را انتخاب کنید" /><Link to="/app"><Button>بازگشت</Button></Link></Card></div>
  }

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">سئو · محتوا</span>
          <h1>محتوایی که می‌نویسیم و منتشر می‌کنیم</h1>
          <p className="muted">هر پیش‌نویس با بریف، ساختار سئو و بازبینی کیفیت ساخته می‌شود.</p>
        </div>
        <div className="page-actions">
          <Link to="/app/seo/keywords"><Button variant="secondary"><Sparkles size={16} /> کلمات کلیدی</Button></Link>
        </div>
      </div>

      <SeoNav />

      <Card>
        <CardHeader title="تولید محتوای تازه" subtitle="موضوع یا کلمهٔ کلیدی را بنویسید؛ پیش‌نویس کامل ساخته می‌شود." />
        <div className="j-inline-form">
          <input value={prompt} onChange={(event) => setPrompt(event.target.value)} placeholder="مثلاً راهنمای خرید چای‌ساز" />
          <Button onClick={() => void generate()} disabled={generating}>
            <Plus size={16} /> {generating ? 'در حال تولید…' : 'تولید محتوا'}
          </Button>
        </div>
      </Card>

      <div className="content-list">
        {(items.data ?? []).map((item) => (
          <Card key={item.id}>
            <div className="content-row">
              <span className="content-icon"><FileText size={17} /></span>
              <div className="content-body">
                <strong>{item.title}</strong>
                <span>{statusLabel[item.status] ?? item.status} · {item.meta_title ?? 'بدون متا'}</span>
              </div>
              <div className="content-score">
                <Progress value={item.score} tone={item.score > 85 ? 'success' : 'brand'} />
                <span>{item.score}</span>
              </div>
              <Badge tone={item.status === 'published' ? 'success' : item.status === 'review' ? 'warning' : 'info'}>
                {statusLabel[item.status] ?? item.status}
              </Badge>
              <Button size="sm" variant="secondary" onClick={() => setSelected(item)}>مشاهده</Button>
            </div>
          </Card>
        ))}
        {!items.loading && (items.data ?? []).length === 0 ? (
          <Card><p className="muted">هنوز محتوایی تولید نشده است. اولین موضوع را بنویسید.</p></Card>
        ) : null}
      </div>

      <Drawer open={Boolean(selected)} onClose={() => setSelected(null)} title={selected?.title ?? ''}>
        {selected ? (
          <div className="j-drawer-body">
            <div className="j-drawer-meta">
              <Badge tone="brand">امتیاز {selected.score}</Badge>
              <Badge tone="neutral">{statusLabel[selected.status] ?? selected.status}</Badge>
            </div>
            <p className="muted small">متای پیشنهادی: {selected.meta_description ?? '—'}</p>
            <div className="j-article-preview" dir="rtl">
              {(selected.body ?? '').split('\n').map((line, index) => (
                <p key={`${selected.id}-${index}`}>{line || '\u00A0'}</p>
              ))}
            </div>
            <div className="j-drawer-actions">
              <Button onClick={() => void publish(selected)}><Upload size={16} /> درخواست انتشار</Button>
              <Button variant="secondary" onClick={() => setSelected(null)}>بستن</Button>
            </div>
          </div>
        ) : null}
      </Drawer>
    </div>
  )
}
