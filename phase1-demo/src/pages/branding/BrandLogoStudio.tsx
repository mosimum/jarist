import { useEffect, useState } from 'react'
import { ArrowLeft, Brush, DocumentDownload, MagicStar, Refresh, TickCircle, Warning2 } from 'iconsax-react'
import { api } from '../../lib/api'
import { useDemo } from '../../context/DemoContext'
import type { BrandKit } from './types'
import { faNum } from './helpers'

interface Candidate {
  id: string
  asset_id: string | null
  style: string
  status: string
  batch: number
  credit_cost: number
  url: string | null
}

interface Props {
  projectId: string
  kit: BrandKit
  onSelected: (kit: BrandKit) => void
}

export function BrandLogoStudio({ projectId, kit, onSelected }: Props) {
  const { showToast } = useDemo()
  const [candidates, setCandidates] = useState<Candidate[]>([])
  const [loading, setLoading] = useState(true)
  const [generating, setGenerating] = useState(false)
  const [selected, setSelected] = useState<string | null>(null)
  const [feedback, setFeedback] = useState('')
  const [feedbackOpen, setFeedbackOpen] = useState(false)
  const [regenerating, setRegenerating] = useState(false)

  useEffect(() => {
    api.get<{ candidates: Candidate[] }>(`/projects/${projectId}/branding/${kit.id}/logo-candidates`)
      .then((data) => setCandidates(data.candidates))
      .catch(() => setCandidates([]))
      .finally(() => setLoading(false))
  }, [projectId, kit.id])

  const generate = async () => {
    setGenerating(true)
    try {
      const result = await api.post<{ candidates: Candidate[] }>(`/projects/${projectId}/branding/${kit.id}/logo-candidates`, {})
      setCandidates(result.candidates)
      showToast('سه کانسپت لوگو ساخته شد.', 'success')
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setGenerating(false)
    }
  }

  const choose = async (candidate: Candidate) => {
    setSelected(candidate.id)
    try {
      const result = await api.post<{ kit: BrandKit; stage: string }>(`/projects/${projectId}/branding/${kit.id}/logo-candidates/${candidate.id}/select`)
      showToast('لوگو انتخاب شد. حالا هویت بصری را کامل کنیم.', 'success')
      onSelected(result.kit)
    } catch (error) {
      showToast((error as Error).message, 'danger')
      setSelected(null)
    }
  }

  const regenerate = async () => {
    if (!feedback.trim()) return
    if (!window.confirm('برای تولید یک لوگوی جدید ۵ اعتبار از حساب شما کسر می‌شود. ادامه می‌دهید؟')) return
    setRegenerating(true)
    try {
      const result = await api.post<{ candidate: Candidate }>(`/projects/${projectId}/branding/${kit.id}/logo-regenerate`, { feedback })
      setCandidates((prev) => [result.candidate, ...prev])
      setFeedback('')
      setFeedbackOpen(false)
      showToast('لوگوی جدید ساخته شد. ۵ اعتبار کسر شد.', 'success')
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setRegenerating(false)
    }
  }

  const latest = candidates.slice(0, 6)

  return (
    <div className="brand-logo-studio">
      <div className="brand-step-head">
        <span className="brand-eyebrow"><Brush size={15} variant="Broken" /> قدم ۲ از ۳</span>
        <h1>لوگوی برند خودت را انتخاب کن</h1>
        <p className="brand-muted">
          سه کانسپت متناسب با شخصیت و پالت برند ساخته می‌شود. لوگو باید ساده، قابل کوچک‌شدن و بدون وابستگی به متن باشد.
        </p>
      </div>

      {!loading && latest.length === 0 ? (
        <div className="brand-logo-empty">
          <MagicStar size={30} variant="Broken" />
          <strong>آمادهٔ ساخت سه کانسپت لوگو هستیم</strong>
          <p>این مرحله ۱۲ اعتبار مصرف می‌کند. بعد از دیدن سه نمونه، می‌توانی یکی را انتخاب کنی یا با توضیح خودت نمونهٔ جدید بگیری.</p>
          <button type="button" className="btn btn-primary btn-lg" onClick={() => void generate()} disabled={generating}>
            {generating ? 'در حال ساخت…' : `ساخت ${faNum(3)} کانسپت لوگو`}
          </button>
        </div>
      ) : null}

      {loading ? <div className="brand-skeleton" /> : null}

      {latest.length > 0 ? (
        <>
          <div className="brand-logo-grid">
            {latest.map((candidate) => (
              <div className={`brand-logo-card ${candidate.status === 'selected' ? 'selected' : ''}`} key={candidate.id}>
                <div className="brand-logo-canvas">
                  {candidate.url ? <img src={candidate.url} alt={`کانسپت ${candidate.style}`} /> : <Brush size={30} variant="Broken" />}
                </div>
                <div className="brand-logo-card-foot">
                  <span>{candidate.style === 'custom-feedback' ? 'بر اساس بازخورد شما' : candidate.style}</span>
                  <div>
                    <a className="btn btn-secondary" href={candidate.url ?? '#'} download={`logo-${candidate.id}.png`}>
                      <DocumentDownload size={14} variant="Broken" /> PNG
                    </a>
                    <button type="button" className="btn btn-primary" onClick={() => void choose(candidate)} disabled={!!selected}>
                      <TickCircle size={14} variant="Broken" /> انتخاب
                    </button>
                  </div>
                </div>
              </div>
            ))}
          </div>

          <div className="brand-logo-standards">
            <strong>استانداردهای لوگو در برندبوک</strong>
            <ul>
              <li>نسخهٔ اصلی، تک‌رنگ، روشن و تیره</li>
              <li>حداقل فضای خالی اطراف لوگو</li>
              <li>حداقل اندازه در چاپ و دیجیتال</li>
              <li>پرهیز از جزئیات ریز و گرادیان‌های غیرقابل چاپ</li>
            </ul>
          </div>

          <div className="brand-logo-regenerate">
            {!feedbackOpen ? (
              <button type="button" className="btn btn-secondary" onClick={() => setFeedbackOpen(true)}>
                <Refresh size={15} variant="Broken" /> از این لوگوها خوشم نیامد
              </button>
            ) : (
              <div className="brand-logo-feedback">
                <label>چه چیزی را در لوگو می‌خواهی تغییر دهی؟</label>
                <textarea className="brand-input" rows={3} value={feedback} onChange={(event) => setFeedback(event.target.value)} placeholder="مثلاً ساده‌تر باشد، فرم هندسی‌تر، رنگ تیره‌تر…" />
                <small><Warning2 size={13} variant="Broken" /> هر بار تولید لوگوی جدید ۵ اعتبار کسر می‌کند.</small>
                <div>
                  <button type="button" className="btn btn-primary" onClick={() => void regenerate()} disabled={regenerating || !feedback.trim()}>
                    {regenerating ? 'در حال ساخت…' : 'ساخت یک لوگوی جدید (۵ اعتبار)'}
                  </button>
                  <button type="button" className="btn btn-ghost" onClick={() => setFeedbackOpen(false)}>انصراف</button>
                </div>
              </div>
            )}
          </div>

          <div className="brand-step-actions">
            <span className="brand-muted">با انتخاب لوگو، وارد مرحلهٔ رنگ سازمانی و موکاپ می‌شوی.</span>
            <ArrowLeft size={16} variant="Broken" />
          </div>
        </>
      ) : null}
    </div>
  )
}
