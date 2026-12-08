import { useRef, useState } from 'react'
import { Download, FileText, Image as ImageIcon, Play, Plus, Sparkles, Trash2 } from 'lucide-react'
import { Badge, Button, Card, CardHeader } from '../components/ui'
import { useDemo } from '../context/DemoContext'
import { useApiQuery } from '../hooks/useApi'
import { api } from '../lib/api'

interface Asset {
  id: string
  title: string
  type: string
  mime: string | null
  size_bytes: number
  url: string
  created_at: string
}

const filters = [
  { id: 'all', label: 'همه' },
  { id: 'image', label: 'تصاویر' },
  { id: 'video', label: 'ویدیو' },
  { id: 'document', label: 'سند' },
  { id: 'audio', label: 'صدا' },
]

export function Library() {
  const { showToast } = useDemo()
  const [filter, setFilter] = useState('all')
  const [uploading, setUploading] = useState(false)
  const [genType, setGenType] = useState<'image' | 'video' | 'audio'>('image')
  const [genPrompt, setGenPrompt] = useState('')
  const [generating, setGenerating] = useState(false)
  const inputRef = useRef<HTMLInputElement>(null)
  const assets = useApiQuery<Asset[]>('/media?per_page=50')

  const generate = async () => {
    if (!genPrompt.trim()) {
      showToast('توضیح رسانه را بنویسید.', 'warning')
      return
    }
    setGenerating(true)
    try {
      await api.post('/media/generate', { type: genType, prompt: genPrompt.trim() })
      setGenPrompt('')
      showToast('رسانه تولید شد.', 'success')
      await assets.refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setGenerating(false)
    }
  }

  const upload = async (file: File) => {
    const form = new FormData()
    form.append('file', file)
    setUploading(true)
    try {
      await api.upload('/media', form)
      showToast('فایل آپلود شد.', 'success')
      await assets.refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setUploading(false)
    }
  }

  const remove = async (id: string) => {
    try {
      await api.delete(`/media/${id}`)
      showToast('فایل حذف شد.', 'success')
      await assets.refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  const rows = (assets.data ?? []).filter((asset) => filter === 'all' || asset.type === filter)

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">کتابخانه · رسانه</span>
          <h1>همهٔ فایل‌های پروژه، یک‌جا</h1>
          <p className="muted">تصویر، ویدیو، صدا و سند؛ با لینک امن و قابل دانلود.</p>
        </div>
        <div className="page-actions">
          <Button onClick={() => inputRef.current?.click()} disabled={uploading}><Plus size={16} /> {uploading ? 'در حال آپلود…' : 'آپلود فایل'}</Button>
          <input
            ref={inputRef}
            type="file"
            hidden
            onChange={(event) => {
              const file = event.target.files?.[0]
              if (file) void upload(file)
            }}
          />
        </div>
      </div>

      <Card>
        <CardHeader title="تولید رسانه با هوش مصنوعی" subtitle="تصویر یا ویدئو بر اساس توضیح شما" action={<Sparkles size={18} />} />
        <div className="j-inline-form">
          <select value={genType} onChange={(event) => setGenType(event.target.value as 'image' | 'video' | 'audio')}>
            <option value="image">تصویر</option>
            <option value="video">ویدئو</option>
            <option value="audio">صدا (TTS)</option>
          </select>
          <input value={genPrompt} onChange={(event) => setGenPrompt(event.target.value)} placeholder="مثلاً یک بنر مینیمال با رنگ لیمویی" />
          <Button onClick={() => void generate()} disabled={generating}>{generating ? 'در حال تولید…' : 'تولید'}</Button>
        </div>
      </Card>

      <div className="j-library-toolbar">
        <div className="segmented">
          {filters.map((item) => (
            <button key={item.id} type="button" className={filter === item.id ? 'active' : ''} onClick={() => setFilter(item.id)}>{item.label}</button>
          ))}
        </div>
        <span className="muted small">{rows.length} فایل</span>
      </div>

      <div className="j-library-grid">
        {rows.map((asset) => (
          <Card key={asset.id} className="j-asset-card">
            <div className="j-asset-preview">
              <span>{asset.type === 'image' ? <ImageIcon size={26} /> : asset.type === 'video' ? <Play size={26} /> : <FileText size={26} />}</span>
            </div>
            <div className="j-asset-body">
              <strong>{asset.title}</strong>
              <div className="j-asset-meta">
                <span>{asset.type}</span>
                <Badge tone="neutral">{Math.round(asset.size_bytes / 1024)} KB</Badge>
              </div>
            </div>
            <div className="j-asset-actions">
              <a href={asset.url} className="icon-btn" aria-label="دانلود"><Download size={15} /></a>
              <button type="button" className="icon-btn" aria-label="حذف" onClick={() => void remove(asset.id)}><Trash2 size={15} /></button>
            </div>
          </Card>
        ))}
      </div>

      {!assets.loading && rows.length === 0 ? <Card><p className="muted">فایلی در این دسته وجود ندارد.</p></Card> : null}
    </div>
  )
}
