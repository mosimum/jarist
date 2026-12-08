import { useState } from 'react'
import { Link } from 'react-router-dom'
import { ArrowLeft, Sparkles, Wand2 } from 'lucide-react'
import { Badge, Button, Card, CardHeader } from '../components/ui'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'
import { api } from '../lib/api'

interface BrandKit {
  id: string
  name: string
  status: string
  tagline: string | null
  positioning: string | null
  voice: string | null
  palette: Record<string, string> | null
  audience: Record<string, unknown> | null
  values: string[] | null
}

export function BrandBrain() {
  const { showToast } = useDemo()
  const { activeProject } = useProject()
  const [generating, setGenerating] = useState(false)

  const branding = useApiQuery<{ kit: BrandKit | null }>(
    activeProject ? `/projects/${activeProject.id}/branding` : null,
    [activeProject?.id],
  )

  const kit = branding.data?.kit ?? null

  const generate = async () => {
    if (!activeProject) return
    setGenerating(true)
    try {
      await api.post(`/projects/${activeProject.id}/branding/generate`, { prompt: 'هویت برند برای ' + activeProject.name })
      showToast('مغز برند به‌روز شد.', 'success')
      await branding.refresh()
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
          <span className="eyebrow">مغز برند · Brand Brain</span>
          <h1>لحن، مخاطب و پالت برند برای همهٔ ابزارها</h1>
          <p className="muted">هر تولید محتوا و طراحی، با این هویت هماهنگ می‌شود.</p>
        </div>
        <div className="page-actions">
          <Link to="/app/branding"><Button variant="secondary"><ArrowLeft size={16} /> استودیوی برند</Button></Link>
          <Button onClick={() => void generate()} disabled={generating}><Wand2 size={16} /> {generating ? 'در حال ساخت…' : kit ? 'به‌روزرسانی' : 'ساخت هویت'}</Button>
        </div>
      </div>

      {!kit ? (
        <Card>
          <CardHeader title="هنوز هویتی ساخته نشده است" subtitle="با ساخت هویت، مغز برند برای همهٔ ابزارها فعال می‌شود." />
          <Button onClick={() => void generate()} disabled={generating}><Sparkles size={16} /> ساخت هویت</Button>
        </Card>
      ) : (
        <div className="j-brain-grid">
          <Card className="j-brain-main">
            <CardHeader title="هویت برند" subtitle={kit.name} action={<Badge tone={kit.status === 'approved' ? 'success' : 'warning'}>{kit.status}</Badge>} />
            <div className="j-brand-fields">
              <div><span>شعار</span><strong>{kit.tagline ?? '—'}</strong></div>
              <div><span>جایگاه‌یابی</span><strong>{kit.positioning ?? '—'}</strong></div>
              <div><span>لحن</span><strong>{kit.voice ?? '—'}</strong></div>
              <div><span>ارزش‌ها</span><strong>{(kit.values ?? []).join(' · ') || '—'}</strong></div>
            </div>
            <div className="j-brand-block">
              <span className="j-brand-label">پالت رنگ</span>
              <div className="j-palette">
                {Object.entries(kit.palette ?? {}).map(([key, value]) => (
                  <span key={key} style={{ background: value }}><em>{key}</em></span>
                ))}
              </div>
            </div>
          </Card>

          <Card>
            <CardHeader title="مخاطب" subtitle="از اطلاعات پروژه" />
            <div className="j-brand-fields">
              {Object.entries(kit.audience ?? {}).map(([key, value]) => (
                <div key={key}><span>{key}</span><strong>{Array.isArray(value) ? value.join(' · ') : String(value)}</strong></div>
              ))}
            </div>
            <p className="muted small">این هویت به‌صورت خودکار در تولید محتوا، طراحی و کمپین اعمال می‌شود.</p>
          </Card>
        </div>
      )}
    </div>
  )
}
