import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { KeyRound, LogOut, Save, ShieldCheck } from 'lucide-react'
import { Badge, Button, Card, CardHeader } from '../components/ui'
import { useAuth } from '../context/AuthContext'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { api } from '../lib/api'

export function SettingsPage() {
  const navigate = useNavigate()
  const { user, logout, updateProfile } = useAuth()
  const { org, wallet, showToast } = useDemo()
  const { activeProject } = useProject()

  const [name, setName] = useState(user?.name ?? '')
  const [email, setEmail] = useState(user?.email ?? '')
  const [saving, setSaving] = useState(false)
  const [connector, setConnector] = useState<{ key: string; secret: string } | null>(null)

  const loadConnector = async (siteId: string) => {
    if (!activeProject) return
    try {
      const data = await api.get<{ connector_key: string; connector_secret: string }>(`/projects/${activeProject.id}/sites/${siteId}/connector`)
      setConnector({ key: data.connector_key, secret: data.connector_secret })
      showToast('کلید اتصال ساخته شد؛ آن را در افزونهٔ وردپرس ذخیره کنید.', 'info')
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  const save = async () => {
    setSaving(true)
    try {
      await updateProfile({ name, email: email || null })
      showToast('اطلاعات حساب ذخیره شد.', 'success')
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setSaving(false)
    }
  }

  const doLogout = async () => {
    await logout()
    navigate('/login')
  }

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">تنظیمات</span>
          <h1>حساب و پرداخت</h1>
          <p className="muted">اطلاعات حساب، اتصال سایت و روش پرداخت.</p>
        </div>
      </div>

      <div className="dashboard-grid">
        <div className="dashboard-main">
          <Card>
            <CardHeader title="پروفایل" subtitle="اطلاعات پایهٔ حساب" />
            <div className="form-grid">
              <div className="field">
                <label>نام</label>
                <input value={name} onChange={(event) => setName(event.target.value)} />
              </div>
              <div className="field">
                <label>شماره موبایل</label>
                <input value={user?.phone ?? ''} dir="ltr" readOnly />
              </div>
              <div className="field field-full">
                <label>ایمیل</label>
                <input value={email} onChange={(event) => setEmail(event.target.value)} dir="ltr" />
              </div>
            </div>
            <Button onClick={() => void save()} disabled={saving}><Save size={16} /> {saving ? 'در حال ذخیره…' : 'ذخیره'}</Button>
          </Card>

          <Card>
            <CardHeader title="اتصال وردپرس" subtitle="برای اعمال اصلاح‌ها و انتشار محتوا" action={<KeyRound size={18} />} />
            <p className="muted small">
              افزونهٔ «Jarist Connector» را روی سایت نصب کنید، سپس کلید اتصال را بسازید و در تنظیمات افزونه ذخیره کنید.
            </p>
            <div className="j-cluster-list">
              {(activeProject?.sites ?? []).map((site) => (
                <div key={site.id} className="j-cluster-row">
                  <span dir="ltr">{site.url}</span>
                  <Button size="sm" variant="secondary" onClick={() => void loadConnector(site.id)}>ساخت/چرخش کلید</Button>
                </div>
              ))}
              {(activeProject?.sites ?? []).length === 0 ? <p className="muted small">سایتی به پروژه متصل نیست.</p> : null}
            </div>
            {connector ? (
              <div className="j-brand-fields">
                <div><span>Site Key</span><strong dir="ltr">{connector.key}</strong></div>
                <div><span>Secret (یک‌بار نمایش)</span><strong dir="ltr">{connector.secret}</strong></div>
              </div>
            ) : null}
          </Card>

          <Card>
            <CardHeader title="امنیت" subtitle="نشست‌ها و خروج" />
            <div className="j-brand-fields">
              <div><span>وضعیت حساب</span><strong>فعال</strong></div>
              <div><span>ورود</span><strong>کد یک‌بارمصرف پیامکی</strong></div>
            </div>
            <Button variant="danger" onClick={() => void doLogout()}><LogOut size={16} /> خروج از حساب</Button>
          </Card>
        </div>

        <div className="dashboard-side">
          <Card>
            <CardHeader title="حساب" subtitle={org.name} action={<Badge tone="brand">{wallet?.plan?.name ?? 'پایه'}</Badge>} />
            <div className="j-brand-fields">
              <div><span>اعتبار</span><strong>{org.credits.toLocaleString('fa-IR')}</strong></div>
              <div><span>پروژهٔ فعال</span><strong>{activeProject?.name ?? '—'}</strong></div>
              <div><span>سایت</span><strong dir="ltr">{activeProject?.site ?? '—'}</strong></div>
            </div>
            <Link to="/app/wallet" className="text-link">مدیریت کیف پول</Link>
          </Card>

          <Card>
            <CardHeader title="پرداخت" subtitle="درگاه و کارت‌به‌کارت" action={<ShieldCheck size={18} />} />
            <p className="muted small">درگاه آنلاین: {wallet?.zarinpal_available ? 'فعال' : 'غیرفعال'}</p>
            <div className="j-conn-list">
              {(wallet?.cards ?? []).map((card) => (
                <div key={card.id}><span><b dir="ltr">{card.masked_number}</b></span><Badge tone="neutral">{card.bank_name ?? card.label}</Badge></div>
              ))}
              {(wallet?.cards ?? []).length === 0 ? <p className="muted small">کارتی از طرف مدیریت ثبت نشده است.</p> : null}
            </div>
          </Card>
        </div>
      </div>
    </div>
  )
}
