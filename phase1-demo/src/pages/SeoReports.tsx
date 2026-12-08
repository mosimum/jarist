import { Download, FileText, RefreshCw, Send, Sparkles } from 'lucide-react'
import { Badge, Button, Card, CardHeader, Stat } from '../components/ui'
import { SeoNav } from '../components/SeoNav'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'
import { api } from '../lib/api'

interface ArtifactRow {
  id: string
  title: string
  type: string
  content: string | null
  created_at: string
}

export function SeoReports() {
  const { showToast, refresh } = useDemo()
  const { activeProject } = useProject()

  const reports = useApiQuery<ArtifactRow[]>(
    activeProject ? `/projects/${activeProject.id}/seo/reports?per_page=20` : null,
    [activeProject?.id],
  )

  const run = async () => {
    if (!activeProject) return
    try {
      await api.post(`/projects/${activeProject.id}/seo/audits/run`)
      showToast('بررسی سئو اجرا شد و گزارش ساخته می‌شود.', 'info')
      await refresh()
      await reports.refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  const submitIndexNow = async () => {
    if (!activeProject) return
    try {
      const result = await api.post<{ status: string; count: number; response_status: number }>(`/projects/${activeProject.id}/seo/indexnow`)
      showToast(
        result.status === 'submitted'
          ? `${result.count} آدرس به IndexNow ارسال شد.`
          : `IndexNow پاسخ ${result.response_status} داد؛ در محیط لوکال طبیعی است.`,
        result.status === 'submitted' ? 'success' : 'warning',
      )
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  const download = (report: ArtifactRow) => {
    const blob = new Blob([report.content ?? report.title], { type: 'text/markdown;charset=utf-8' })
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = `${report.title}.md`
    link.click()
    URL.revokeObjectURL(url)
  }

  const rows = reports.data ?? []

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">سئو · گزارش‌ها</span>
          <h1>گزارش‌های واقعی از اجراهای شما</h1>
          <p className="muted">هر گزارش از دادهٔ خزش و بررسی همان پروژه ساخته شده است.</p>
        </div>
        <div className="page-actions">
          <Button variant="secondary" onClick={() => void submitIndexNow()}><Send size={16} /> ارسال به IndexNow</Button>
          <Button onClick={() => void run()}><RefreshCw size={16} /> اجرای گزارش تازه</Button>
        </div>
      </div>

      <SeoNav />

      <div className="stat-grid">
        <Stat label="گزارش‌ها" value={rows.length.toLocaleString('fa-IR')} change="ذخیره‌شده" tone="brand" hint="مخصوص همین پروژه" icon={<FileText size={18} />} />
        <Stat label="آخرین گزارش" value={rows[0] ? new Intl.DateTimeFormat('fa-IR', { dateStyle: 'medium' }).format(new Date(rows[0].created_at)) : '—'} change="تاریخ" tone="neutral" hint="آخرین اجرا" icon={<Sparkles size={18} />} />
        <Stat label="نوع" value="بررسی سئو" change="خودکار" tone="success" hint="قابل دانلود" icon={<Download size={18} />} />
      </div>

      <Card>
        <CardHeader title="آرشیو گزارش‌ها" subtitle="قابل دانلود به‌صورت Markdown" />
        <div className="table-wrap">
          <table className="data-table">
            <thead><tr><th>عنوان</th><th>نوع</th><th>تاریخ</th><th /></tr></thead>
            <tbody>
              {rows.map((report) => (
                <tr key={report.id}>
                  <td><strong>{report.title}</strong></td>
                  <td><Badge tone={report.type === 'report' ? 'brand' : 'info'}>{report.type === 'report' ? 'گزارش' : 'مقاله'}</Badge></td>
                  <td className="mono-cell">{new Intl.DateTimeFormat('fa-IR', { dateStyle: 'medium' }).format(new Date(report.created_at))}</td>
                  <td><Button size="sm" variant="secondary" onClick={() => download(report)}><Download size={15} /> دانلود</Button></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {!reports.loading && rows.length === 0 ? <p className="muted small">هنوز گزارشی ساخته نشده است. «اجرای گزارش تازه» را بزنید.</p> : null}
      </Card>
    </div>
  )
}
