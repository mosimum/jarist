import { Link } from 'react-router-dom'
import { ArrowLeft, MessageSquare } from 'lucide-react'
import { Badge, Card, CardHeader } from '../components/ui'
import { useAgent } from '../context/AgentContext'
import { useProject } from '../context/ProjectContext'
import { workspaces } from '../data/workspaces'

export function AppThreads() {
  const { threads } = useAgent()
  const { projects } = useProject()

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">Agent OS · گفتگوها</span>
          <h1>تاریخچهٔ گفتگو</h1>
          <p className="muted">همهٔ گفتگوها با context پروژه، سایت و مغز برند.</p>
        </div>
        <Link to="/app/t/new?space=seo"><Badge tone="brand">گفتگوی تازه در سئو</Badge></Link>
      </div>

      <div className="j-thread-page-grid">
        {workspaces.map((workspace) => {
          const workspaceThreads = threads.filter((thread) => thread.workspace === workspace.key)
          if (!workspaceThreads.length) return null
          return (
            <Card key={workspace.key}>
              <CardHeader
                title={workspace.label}
                subtitle={`${workspaceThreads.length} گفتگو`}
                action={<Link to={workspace.to} className="inline-link">ورود <ArrowLeft size={14} /></Link>}
              />
              <div className="j-thread-page-list">
                {workspaceThreads.map((thread) => (
                  <Link key={thread.id} to={`/app/t/${thread.id}`} className="j-thread-page-row">
                    <span className="j-thread-page-icon"><MessageSquare size={16} /></span>
                    <div>
                      <strong>{thread.title}</strong>
                      <span>{thread.snippet}</span>
                      <span>{projects.find((project) => project.id === (thread.projectId ?? ''))?.name ?? 'عمومی'}</span>
                    </div>
                    <span className="j-thread-page-time">{thread.time}</span>
                  </Link>
                ))}
              </div>
            </Card>
          )
        })}
      </div>
    </div>
  )
}
