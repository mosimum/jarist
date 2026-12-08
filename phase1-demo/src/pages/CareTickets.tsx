import { useState } from 'react'
import { Link } from 'react-router-dom'
import { MessageSquare, Plus } from 'lucide-react'
import { Badge, Button, Card, CardHeader } from '../components/ui'
import { CareNav } from '../components/CareNav'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'
import { api } from '../lib/api'

interface TicketRow {
  id: string
  number: string
  subject: string
  status: string
  priority: string
  created_at: string
}

export function CareTickets() {
  const { showToast } = useDemo()
  const { activeProject } = useProject()
  const [subject, setSubject] = useState('')
  const [body, setBody] = useState('')
  const [sending, setSending] = useState(false)

  const tickets = useApiQuery<TicketRow[]>(
    activeProject ? `/projects/${activeProject.id}/care/tickets?per_page=50` : null,
    [activeProject?.id],
  )

  const create = async () => {
    if (!activeProject || !subject.trim() || !body.trim()) {
      showToast('موضوع و متن تیکت را وارد کنید.', 'warning')
      return
    }
    setSending(true)
    try {
      await api.post(`/projects/${activeProject.id}/care/tickets`, { subject: subject.trim(), body: body.trim() })
      setSubject('')
      setBody('')
      showToast('تیکت ثبت شد.', 'success')
      await tickets.refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setSending(false)
    }
  }

  if (!activeProject) {
    return <div className="page"><Card><CardHeader title="ابتدا پروژه را انتخاب کنید" /><Link to="/app"><Button>بازگشت</Button></Link></Card></div>
  }

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">پشتیبانی · تیکت‌ها</span>
          <h1>درخواست پشتیبانی</h1>
          <p className="muted">هر درخواست ثبت و پیگیری می‌شود.</p>
        </div>
      </div>

      <CareNav />

      <Card>
        <CardHeader title="تیکت تازه" subtitle="مشکل یا سؤال خود را بنویسید." />
        <div className="form-grid">
          <div className="field field-full">
            <label htmlFor="ticket-subject">موضوع</label>
            <input id="ticket-subject" value={subject} onChange={(event) => setSubject(event.target.value)} placeholder="مثلاً خطای ورود به پنل" />
          </div>
          <div className="field field-full">
            <label htmlFor="ticket-body">توضیحات</label>
            <textarea id="ticket-body" value={body} onChange={(event) => setBody(event.target.value)} rows={4} placeholder="جزئیات مشکل را بنویسید…" />
          </div>
        </div>
        <Button onClick={() => void create()} disabled={sending}><Plus size={16} /> {sending ? 'در حال ارسال…' : 'ثبت تیکت'}</Button>
      </Card>

      <Card>
        <CardHeader title="تیکت‌ها" subtitle="آخرین درخواست‌ها" />
        <div className="table-wrap">
          <table className="data-table">
            <thead><tr><th>شماره</th><th>موضوع</th><th>اولویت</th><th>وضعیت</th><th>تاریخ</th></tr></thead>
            <tbody>
              {(tickets.data ?? []).map((ticket) => (
                <tr key={ticket.id}>
                  <td className="mono-cell">{ticket.number}</td>
                  <td><strong>{ticket.subject}</strong></td>
                  <td><Badge tone={ticket.priority === 'urgent' ? 'danger' : 'neutral'}>{ticket.priority}</Badge></td>
                  <td><Badge tone={ticket.status === 'open' ? 'warning' : ticket.status === 'closed' ? 'neutral' : 'success'}>{ticket.status}</Badge></td>
                  <td className="mono-cell">{new Intl.DateTimeFormat('fa-IR', { dateStyle: 'short' }).format(new Date(ticket.created_at))}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {!tickets.loading && (tickets.data ?? []).length === 0 ? <p className="muted small"><MessageSquare size={14} /> هنوز تیکتی ثبت نشده است.</p> : null}
      </Card>
    </div>
  )
}
