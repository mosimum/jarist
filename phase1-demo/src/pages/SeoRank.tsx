import { Link } from 'react-router-dom'
import { Search, TrendingUp } from 'lucide-react'
import { Badge, Button, Card, CardHeader, Stat } from '../components/ui'
import { SeoNav } from '../components/SeoNav'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'

interface Snapshot {
  id: string
  date: string
  position: number | null
  url: string | null
  impressions: number
  clicks: number
  keyword?: { id: string; keyword: string }
}

export function SeoRank() {
  const { activeProject } = useProject()
  const snapshots = useApiQuery<Snapshot[]>(
    activeProject ? `/projects/${activeProject.id}/seo/rank` : null,
    [activeProject?.id],
  )

  const rows = snapshots.data ?? []
  const top10 = rows.filter((row) => (row.position ?? 999) <= 10).length
  const avg = rows.length ? Math.round(rows.reduce((sum, row) => sum + (row.position ?? 100), 0) / rows.length) : 0

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">سئو · رتبه</span>
          <h1>رتبه‌ها را با داده ببینید</h1>
          <p className="muted">رتبه از Search Console و snapshotهای ثبت‌شده می‌آید.</p>
        </div>
      </div>

      <SeoNav />

      <div className="stat-grid">
        <Stat label="کلمات top 10" value={top10.toLocaleString('fa-IR')} change="از دادهٔ ثبت‌شده" tone="success" hint="رتبهٔ ۱ تا ۱۰" icon={<TrendingUp size={18} />} />
        <Stat label="میانگین رتبه" value={rows.length ? avg.toLocaleString('fa-IR') : '—'} change={rows.length ? 'محاسبه‌شده' : 'بدون داده'} tone="brand" hint="کل snapshotها" icon={<Search size={18} />} />
        <Stat label="نمایش‌ها" value={rows.reduce((sum, row) => sum + row.impressions, 0).toLocaleString('fa-IR')} change="جمع" tone="neutral" hint="در snapshotها" icon={<Search size={18} />} />
      </div>

      <Card>
        <CardHeader
          title="جدول رتبه"
          subtitle="آخرین snapshotها"
          action={<Link to="/app/seo/content"><Button size="sm" variant="secondary">ساخت محتوا</Button></Link>}
        />
        <div className="table-wrap">
          <table className="data-table">
            <thead><tr><th>کلمه</th><th>رتبه</th><th>تاریخ</th><th>نمایش</th><th>کلیک</th><th>صفحه</th></tr></thead>
            <tbody>
              {rows.map((row) => (
                <tr key={row.id}>
                  <td><strong>{row.keyword?.keyword ?? '—'}</strong></td>
                  <td><Badge tone={(row.position ?? 100) <= 3 ? 'success' : (row.position ?? 100) <= 10 ? 'brand' : 'warning'}>{row.position ?? '—'}</Badge></td>
                  <td className="mono-cell">{row.date}</td>
                  <td className="mono-cell">{row.impressions.toLocaleString('fa-IR')}</td>
                  <td className="mono-cell">{row.clicks.toLocaleString('fa-IR')}</td>
                  <td className="mono-cell" dir="ltr">{row.url ?? '—'}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {!snapshots.loading && rows.length === 0 ? (
          <p className="muted small">هنوز snapshot رتبه‌ای ثبت نشده است. پس از اتصال Search Console و همگام‌سازی، رتبه‌ها اینجا نمایش داده می‌شوند.</p>
        ) : null}
      </Card>
    </div>
  )
}
