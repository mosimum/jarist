import { useState } from 'react'
import { Link } from 'react-router-dom'
import { Eye, LayoutGrid, Rocket, Wand2 } from 'lucide-react'
import { Badge, Button, Card, CardHeader } from '../components/ui'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'
import { api } from '../lib/api'

interface WebPage {
  id: string
  title: string
  slug: string
  status: string
  content: string | null
}

interface WebProject {
  id: string
  name: string
  status: string
  brief: string | null
  sitemap: { title: string; slug: string; purpose: string }[] | null
  pages?: WebPage[]
  pages_count?: number
}

export function WebDesignStudio() {
  const { showToast } = useDemo()
  const { activeProject } = useProject()
  const [generating, setGenerating] = useState(false)
  const [selectedPage, setSelectedPage] = useState<WebPage | null>(null)

  const projects = useApiQuery<WebProject[]>(
    activeProject ? `/projects/${activeProject.id}/web-projects` : null,
    [activeProject?.id],
  )

  const current = (projects.data ?? [])[0] ?? null

  const generate = async () => {
    if (!activeProject) return
    setGenerating(true)
    try {
      await api.post(`/projects/${activeProject.id}/web-projects`, { prompt: 'طراحی سایت ' + activeProject.name })
      showToast('ساختار سایت ساخته شد.', 'success')
      await projects.refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setGenerating(false)
    }
  }

  const detail = useApiQuery<WebProject>(
    activeProject && current ? `/projects/${activeProject.id}/web-projects/${current.id}` : null,
    [activeProject?.id, current?.id],
  )

  const publish = async () => {
    if (!activeProject || !current) return
    try {
      await api.post(`/projects/${activeProject.id}/web-projects/${current.id}/publish`, { status: 'draft' })
      showToast('درخواست انتشار در صف تأیید قرار گرفت.', 'success')
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  if (!activeProject) {
    return <div className="page"><Card><CardHeader title="ابتدا پروژه را انتخاب کنید" /><Link to="/app"><Button>بازگشت</Button></Link></Card></div>
  }

  const project = detail.data ?? current

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">ورک‌اسپیس · طراحی سایت</span>
          <h1>از بریف تا ساختار قابل اجرا</h1>
          <p className="muted">نقشهٔ سایت، پیش‌نویس صفحات و آمادهٔ بازبینی.</p>
        </div>
        <div className="page-actions">
          {project ? <Button variant="secondary" onClick={() => void publish()}><Rocket size={16} /> انتشار روی وردپرس</Button> : null}
          <Button onClick={() => void generate()} disabled={generating}><Wand2 size={16} /> {generating ? 'در حال ساخت…' : project ? 'ساخت دوباره' : 'شروع طراحی'}</Button>
        </div>
      </div>

      {!project ? (
        <Card>
          <CardHeader title="هنوز پروژهٔ طراحی ساخته نشده است" subtitle="با یک کلیک، نقشهٔ سایت و صفحات پیش‌نویس بر اساس نوع کسب‌وکار ساخته می‌شود." />
          <Button onClick={() => void generate()} disabled={generating}><LayoutGrid size={16} /> ساخت ساختار</Button>
        </Card>
      ) : (
        <>
          <div className="stat-grid">
            <Card><CardHeader title="وضعیت" subtitle={project.name} action={<Badge tone="warning">{project.status}</Badge>} /></Card>
            <Card><CardHeader title="صفحات" subtitle={`${(detail.data?.pages ?? []).length} صفحه`} action={<Eye size={18} />} /></Card>
            <Card><CardHeader title="آمادهٔ انتشار" subtitle="پس از QA" action={<Rocket size={18} />} /></Card>
          </div>

          <div className="j-two-col">
            <Card>
              <CardHeader title="نقشهٔ سایت" subtitle="ساختار پیشنهادی" />
              <div className="j-cluster-list">
                {(project.sitemap ?? []).map((page) => (
                  <div key={page.slug} className="j-cluster-row">
                    <span>{page.title}</span>
                    <strong>{page.purpose}</strong>
                  </div>
                ))}
              </div>
            </Card>

            <Card>
              <CardHeader title="صفحات" subtitle="پیش‌نویس‌ها" />
              <div className="j-cluster-list">
                {(detail.data?.pages ?? []).map((page) => (
                  <button key={page.id} className="j-cluster-row" type="button" onClick={() => setSelectedPage(page)}>
                    <span>{page.title}</span>
                    <strong>/{page.slug} · {page.status}</strong>
                  </button>
                ))}
              </div>
            </Card>
          </div>

          {selectedPage ? (
            <Card>
              <CardHeader title={`پیش‌نمایش: ${selectedPage.title}`} subtitle={`/${selectedPage.slug}`} action={<Button size="sm" variant="secondary" onClick={() => setSelectedPage(null)}>بستن</Button>} />
              <div className="j-article-preview">
                <div dangerouslySetInnerHTML={{ __html: selectedPage.content ?? '' }} />
              </div>
            </Card>
          ) : null}
        </>
      )}
    </div>
  )
}
