import { useMemo, useState } from 'react'
import { Link } from 'react-router-dom'
import { ArrowLeft, Check, ListChecks, ShieldCheck } from 'lucide-react'
import { ApprovalCard, Badge, Button, Card, EmptyState } from '../components/ui'
import { useDemo } from '../context/DemoContext'
import { useApiQuery } from '../hooks/useApi'
import type { Approval } from '../types'

const tabs = [
  { id: 'pending', label: 'در انتظار' },
  { id: 'approved', label: 'تأییدشده' },
  { id: 'rejected', label: 'ردشده' },
] as const

interface ApprovalRow {
  id: string
  run_id: string | null
  workspace: string
  title: string
  risk: string
  credits: number
  rollback_available: boolean
  status: string
  created_at: string
}

function mapApproval(row: ApprovalRow): Approval {
  return {
    id: row.id,
    product: row.workspace === 'care' ? 'care' : 'seo',
    title: row.title,
    description: '',
    reason: '',
    risk: row.risk === 'high' ? 'بالا' : row.risk === 'medium' ? 'متوسط' : 'کم',
    credits: row.credits,
    permissions: [],
    rollback: row.rollback_available,
    status: (row.status as Approval['status']) ?? 'pending',
    runId: row.run_id ?? '',
    evidence: '',
  }
}

export function Approvals() {
  const { approve, reject } = useDemo()
  const [tab, setTab] = useState<'pending' | 'approved' | 'rejected'>('pending')
  const query = useApiQuery<ApprovalRow[]>('/approvals?status=all&per_page=50')

  const approvals = useMemo(() => (query.data ?? []).map(mapApproval), [query.data])
  const visible = approvals.filter((item) => item.status === tab)
  const pending = approvals.filter((item) => item.status === 'pending').length

  const handleApprove = async (id: string) => {
    await approve(id)
    await query.refresh()
  }

  const handleReject = async (id: string) => {
    await reject(id)
    await query.refresh()
  }

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">صندوق کار</span>
          <h1>تأییدها</h1>
          <p className="muted">قبل از هر تغییر، پلن، هزینه و ریسک را ببین.</p>
        </div>
        <div className="page-actions">
          <Badge tone="warning">{pending} در انتظار</Badge>
        </div>
      </div>

      <div className="segmented approvals-tabs">
        {tabs.map((item) => (
          <button key={item.id} className={tab === item.id ? 'active' : ''} onClick={() => setTab(item.id)}>
            {item.label}
            {item.id === 'pending' && pending > 0 ? <span className="tab-count">{pending}</span> : null}
          </button>
        ))}
      </div>

      {query.loading && approvals.length === 0 ? <Card><p className="muted">در حال دریافت…</p></Card> : null}

      {!query.loading && visible.length === 0 ? (
        <Card>
          <EmptyState
            icon={<Check size={22} />}
            title={tab === 'pending' ? 'چیزی برای تأیید نیست' : 'موردی ثبت نشده'}
            description="کارهای متوسط و پرریسک قبل از اجرا اینجا نمایش داده می‌شوند."
            action={<Link to="/app"><Button variant="secondary">بازگشت به خانه</Button></Link>}
          />
        </Card>
      ) : (
        <div className="approvals-grid">
          {visible.map((approval) => (
            <div key={approval.id}>
              <ApprovalCard approval={approval} onApprove={handleApprove} onReject={handleReject} />
              {approval.runId ? (
                <Link to={`/app/runs/${approval.runId}`} className="text-link approval-run-link">
                  مشاهدهٔ تایم‌لاین اجرا <ArrowLeft size={14} />
                </Link>
              ) : null}
            </div>
          ))}
        </div>
      )}

      <Card className="info-card">
        <ShieldCheck size={18} />
        <div>
          <strong>چرا تأیید لازم است؟</strong>
          <p className="muted small">اقدامات متوسط و بالا قبل از اجرا تأیید می‌گیرند. هر تغییر قابل بازگشت با بکاپ یا revision است.</p>
        </div>
      </Card>

      <Card className="info-card">
        <ListChecks size={18} />
        <div>
          <strong>اقدام بدون اتصال وردپرس</strong>
          <p className="muted small">اگر افزونهٔ جاریست روی سایت متصل نباشد، تأیید با پیام روشن متوقف می‌شود و هیچ تغییری اعمال نمی‌شود.</p>
        </div>
      </Card>
    </div>
  )
}
