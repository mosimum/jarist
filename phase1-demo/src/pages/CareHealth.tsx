import { Link } from 'react-router-dom'
import { Database, Download, RefreshCw, ShieldCheck } from 'lucide-react'
import { Badge, Button, Card, CardHeader, Stat } from '../components/ui'
import { CareNav } from '../components/CareNav'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'
import { api } from '../lib/api'

interface CareCheckRow {
  id: string
  type: string
  status: string
  message: string | null
  checked_at: string | null
}

const checkLabels: Record<string, string> = {
  uptime: 'Uptime',
  ssl: 'SSL',
  backup: 'بکاپ',
  security: 'امنیت',
  performance: 'سرعت',
  updates: 'آپدیت‌ها',
}

export function CareHealth() {
  const { activeProject } = useProject()
  const { showToast, refresh } = useDemo()
  const checks = useApiQuery<CareCheckRow[]>(
    activeProject ? `/projects/${activeProject.id}/care/checks?per_page=50` : null,
    [activeProject?.id],
  )
  const backups = useApiQuery<{ id: string; status: string; size_bytes: number | null; created_at: string }[]>(
    activeProject ? `/projects/${activeProject.id}/care/backups` : null,
    [activeProject?.id],
  )

  const createBackup = async () => {
    if (!activeProject) return
    try {
      await api.post(`/projects/${activeProject.id}/care/backups`)
      showToast('بکاپ ایجاد شد.', 'success')
      await backups.refresh()
      await refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  if (!activeProject) {
    return <div className="page"><Card><CardHeader title="ابتدا پروژه را انتخاب کنید" /><Link to="/app"><Button>بازگشت</Button></Link></Card></div>
  }

  const rows = checks.data ?? []
  const ok = rows.filter((row) => row.status === 'ok').length
  const critical = rows.filter((row) => row.status === 'critical').length

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">پشتیبانی · سلامت</span>
          <h1>سابقهٔ بررسی‌ها</h1>
          <p className="muted">هر بررسی با نتیجهٔ واقعی ذخیره می‌شود.</p>
        </div>
      </div>

      <CareNav />

      <div className="stat-grid">
        <Stat label="بررسی‌ها" value={rows.length.toLocaleString('fa-IR')} change="کل" tone="brand" hint="ثبت‌شده" icon={<ShieldCheck size={18} />} />
        <Stat label="سالم" value={ok.toLocaleString('fa-IR')} change="بدون مشکل" tone="success" hint="وضعیت ok" icon={<ShieldCheck size={18} />} />
        <Stat label="بحرانی" value={critical.toLocaleString('fa-IR')} change="نیازمند اقدام" tone="danger" hint="وضعیت critical" icon={<ShieldCheck size={18} />} />
      </div>

      <Card>
        <CardHeader title="آخرین بررسی‌ها" subtitle="uptime، SSL، بکاپ، امنیت و سرعت" />
        <div className="table-wrap">
          <table className="data-table">
            <thead><tr><th>نوع</th><th>وضعیت</th><th>پیام</th><th>زمان</th></tr></thead>
            <tbody>
              {rows.map((row) => (
                <tr key={row.id}>
                  <td><strong>{checkLabels[row.type] ?? row.type}</strong></td>
                  <td><Badge tone={row.status === 'ok' ? 'success' : row.status === 'critical' ? 'danger' : 'warning'}>{row.status}</Badge></td>
                  <td>{row.message ?? '—'}</td>
                  <td className="mono-cell">{row.checked_at ? new Intl.DateTimeFormat('fa-IR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(row.checked_at)) : '—'}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {!checks.loading && rows.length === 0 ? <p className="muted small">هنوز بررسی‌ای ثبت نشده است.</p> : null}
      </Card>

      <Card>
        <CardHeader
          title="بکاپ‌ها"
          subtitle="بکاپ دیتابیس از طریق افزونهٔ وردپرس"
          action={<Button size="sm" onClick={() => void createBackup()}><Database size={15} /> بکاپ تازه</Button>}
        />
        <div className="table-wrap">
          <table className="data-table">
            <thead><tr><th>وضعیت</th><th>حجم</th><th>زمان</th></tr></thead>
            <tbody>
              {(backups.data ?? []).map((backup) => (
                <tr key={backup.id}>
                  <td><Badge tone={backup.status === 'completed' ? 'success' : backup.status === 'failed' ? 'danger' : 'warning'}>{backup.status}</Badge></td>
                  <td className="mono-cell">{backup.size_bytes ? `${Math.round(backup.size_bytes / 1024)} KB` : '—'}</td>
                  <td className="mono-cell">{new Intl.DateTimeFormat('fa-IR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(backup.created_at))}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {!backups.loading && (backups.data ?? []).length === 0 ? <p className="muted small"><Download size={14} /> هنوز بکاپی ثبت نشده است.</p> : null}
      </Card>
    </div>
  )
}
