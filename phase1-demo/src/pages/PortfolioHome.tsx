import { Link, useNavigate } from 'react-router-dom'
import { ArrowLeft, Check, CircleAlert, Layers3, Package, Plus, Sparkles, Wallet } from 'lucide-react'
import { Badge, Button, Card, CardHeader, Stat } from '../components/ui'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { workspaces } from '../data/workspaces'

export function PortfolioHome() {
  const navigate = useNavigate()
  const { credits, approvals, findings, showToast } = useDemo()
  const { projects, selectProject } = useProject()
  const pending = approvals.filter((item) => item.status === 'pending')
  const openFindings = findings.filter((item) => item.status === 'open')

  const enterProject = (id: string) => {
    selectProject(id)
    navigate('/app')
  }

  return (
    <div className="page j-home">
      <div className="j-home-hero">
        <div>
          <span className="j-eyebrow">نمای کلی کسب‌وکار</span>
          <h1>همهٔ پروژه‌ها، یک نگاه</h1>
          <p className="muted">
            {projects.length} پروژه فعال · یک حساب، یک کیف پول، یک ایجنت.
          </p>
        </div>
        <div className="j-home-actions">
          <Link to="/app/approvals">
            <Button variant="secondary"><Check size={16} /> صندوق تأیید</Button>
          </Link>
          <Button onClick={() => showToast('از منوی پروژه در بالای صفحه، «پروژهٔ تازه» را بزن.', 'info')}>
            <Plus size={16} /> پروژهٔ تازه
          </Button>
        </div>
      </div>

      <div className="stat-grid j-home-stats">
        <Stat label="اعتبار کیف پول" value={credits.toLocaleString('fa-IR')} change="مشترک" tone="success" hint="بین همهٔ پروژه‌ها" icon={<Wallet size={18} />} />
        <Stat label="پروژه‌ها" value={String(projects.length)} change="فعال" tone="brand" hint="کسب‌وکار و مشتری" icon={<Layers3 size={18} />} />
        <Stat label="یافته‌های باز" value={String(openFindings.length)} change="اولویت" tone="danger" hint="در همهٔ پروژه‌ها" icon={<CircleAlert size={18} />} />
        <Stat label="نیازمند تأیید" value={String(pending.length)} change="امروز" tone="danger" hint="قبل از اجرا" icon={<Check size={18} />} />
      </div>

      <section className="j-section">
        <div className="j-section-head">
          <div>
            <h2>پروژه‌ها</h2>
            <p>هر پروژه یک کسب‌وکار، برند یا مشتری است؛ داده‌ها جدا می‌مانند.</p>
          </div>
        </div>
        <div className="j-portfolio-grid">
          {projects.map((project) => (
            <article className="j-portfolio-card" key={project.id}>
              <div className="j-portfolio-head">
                <span className="j-project-avatar" style={{ background: project.color }}>{project.initials}</span>
                <div>
                  <strong>{project.name}</strong>
                  <span>{project.site ?? 'بدون سایت'} · {project.type}</span>
                </div>
                <Badge tone={project.status === 'فعال' ? 'success' : 'warning'}>{project.status}</Badge>
              </div>
              <div className="j-portfolio-metrics">
                <div><span>سایت‌ها</span><strong>{project.sites.length.toLocaleString('fa-IR')}</strong></div>
                <div><span>سلامت سایت</span><strong>{project.sites[0]?.health_score ? project.sites[0].health_score.toLocaleString('fa-IR') : '—'}</strong></div>
                <div><span>تأیید باز</span><strong>{pending.length}</strong></div>
              </div>
              <div className="j-portfolio-tags">
                <span>{project.industry}</span>
                <span>{project.type}</span>
              </div>
              <Button size="sm" onClick={() => enterProject(project.id)}>
                ورود به پروژه <ArrowLeft size={14} />
              </Button>
            </article>
          ))}
        </div>
      </section>

      <div className="j-portfolio-bottom">
        <Card>
          <CardHeader title="ابزارهای مشترک" subtitle="بدون پروژه هم کار می‌کنند" />
          <div className="j-global-links">
            <Link to="/app/content"><Package size={16} /> کارگاه محتوای عمومی</Link>
            <Link to="/app/workflows"><Sparkles size={16} /> ورک‌فلوهای عمومی</Link>
            <Link to="/app/library"><Layers3 size={16} /> کتابخانهٔ مشترک</Link>
          </div>
        </Card>
        <Card>
          <CardHeader title="ابزارهای پروژه" subtitle="پس از انتخاب پروژه فعال می‌شوند" />
          <div className="j-global-links">
            {workspaces.slice(0, 5).map((workspace) => (
              <span key={workspace.key} className="j-global-muted">
                <workspace.icon size={15} variant="Broken" /> {workspace.label}
              </span>
            ))}
          </div>
        </Card>
      </div>
    </div>
  )
}
