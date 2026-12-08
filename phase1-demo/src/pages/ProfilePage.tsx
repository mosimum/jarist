import { Link } from 'react-router-dom'
import { Bell, Check, Lock, ShieldCheck, Smartphone, User } from 'lucide-react'
import { Badge, Button, Card, CardHeader, Toggle } from '../components/ui'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'

export function ProfilePage() {
  const { user, org, credits, showToast } = useDemo()
  const { projects, activeProject } = useProject()

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">حساب</span>
          <h1>پروفایل و فضای کار</h1>
          <p className="muted">یک حساب، چند پروژه؛ همه با یک کیف پول و یک ایجنت.</p>
        </div>
        <Button variant="secondary" onClick={() => showToast('لینک مدیریت حساب آماده است.', 'info')}>
          <User size={16} /> ویرایش پروفایل
        </Button>
      </div>

      <div className="settings-grid">
        <div className="dashboard-main">
          <Card>
            <div className="j-profile-hero">
              <span className="j-avatar j-profile-avatar">{user.name.slice(0, 1)}</span>
              <div>
                <strong>{user.name}</strong>
                <span>{user.phone}</span>
                <div className="j-profile-badges">
                  <Badge tone="brand">{org.plan}</Badge>
                  <Badge tone="neutral">{credits.toLocaleString('fa-IR')} اعتبار</Badge>
                </div>
              </div>
              <Button size="sm" onClick={() => showToast('آپلود تصویر در نسخهٔ متصل فعال می‌شود.', 'info')}>
                تغییر تصویر
              </Button>
            </div>
          </Card>

          <Card>
            <CardHeader title="پروژه‌ها" subtitle="کسب‌وکار، مشتری یا برند" action={<Badge tone="neutral">{projects.length} پروژه</Badge>} />
            <div className="j-profile-projects">
              {projects.map((project) => (
                <div key={project.id} className={`j-profile-project ${project.id === activeProject?.id ? 'active' : ''}`}>
                  <span className="j-project-avatar" style={{ background: project.color }}>{project.initials}</span>
                  <div>
                    <strong>{project.name}</strong>
                    <span>{project.site ?? 'بدون سایت'} · {project.type}</span>
                  </div>
                  {project.id === activeProject?.id ? <Badge tone="success">فعال</Badge> : <Badge tone="neutral">{project.status}</Badge>}
                </div>
              ))}
            </div>
            <Link to="/app/settings" className="text-link">مدیریت پروژه‌ها</Link>
          </Card>

          <Card>
            <CardHeader title="اعلان‌ها" subtitle="چه چیزی و کجا اطلاع بدهیم" />
            <div className="toggle-list">
              <div><div><strong>تأیید لازم</strong><span>وقتی ایجنت منتظر تأیید است</span></div><Toggle checked onChange={() => {}} /></div>
              <div><div><strong>گزارش ماهانه</strong><span>وقتی گزارش آماده است</span></div><Toggle checked onChange={() => {}} /></div>
              <div><div><strong>هشدار سایت</strong><span>قطعی، SSL و خطاهای مهم</span></div><Toggle checked onChange={() => {}} /></div>
            </div>
          </Card>
        </div>

        <div className="dashboard-side">
          <Card>
            <CardHeader title="نصب روی دستگاه" subtitle="تجربهٔ اپ، بدون مرورگر" />
            <div className="j-install-card">
              <span className="j-install-icon"><Smartphone size={22} /></span>
              <strong>جاریست را نصب کن</strong>
              <p className="muted small">از منوی مرورگر «افزودن به صفحه اصلی» را بزن؛ بعد از نصب تمام‌صفحه و سریع‌تر باز می‌شود.</p>
              <Button size="sm" onClick={() => showToast('راهنمای نصب برای مرورگر فعلی نمایش داده می‌شود.', 'info')}>
                راهنمای نصب
              </Button>
            </div>
          </Card>

          <Card>
            <CardHeader title="امنیت" />
            <div className="security-list">
              <div><ShieldCheck size={16} /><span>نشست‌های فعال</span><Badge tone="success">۱ دستگاه</Badge></div>
              <div><Lock size={16} /><span>تأیید دو مرحله‌ای</span><Badge tone="neutral">به‌زودی</Badge></div>
              <div><Bell size={16} /><span>اعلان امنیتی</span><Badge tone="success">فعال</Badge></div>
            </div>
          </Card>

          <Card className="info-card">
            <Check size={18} />
            <div>
              <strong>حریم خصوصی</strong>
              <p className="muted small">هر پروژه دادهٔ جدا دارد؛ محتوای عمومی در کتابخانهٔ مشترک می‌ماند.</p>
            </div>
          </Card>
        </div>
      </div>
    </div>
  )
}
