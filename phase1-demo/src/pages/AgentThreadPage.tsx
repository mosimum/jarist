import { useEffect, useRef } from 'react'
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom'
import { ArrowRight } from 'lucide-react'
import { MessageText1 } from 'iconsax-react'
import { useAgent } from '../context/AgentContext'
import { workspaceByKey } from '../data/workspaces'
import { AgentChatView } from '../components/AgentChatView'
import { Card } from '../components/ui'

export function AgentThreadPage() {
  const { threadId } = useParams()
  const [params] = useSearchParams()
  const navigate = useNavigate()
  const { threads, createThread, openThread } = useAgent()
  const created = useRef(false)
  const requestedSpace = workspaceByKey(params.get('space'))
  const thread = threads.find((item) => item.id === threadId) ?? null

  useEffect(() => {
    if (threadId === 'new') {
      if (created.current) return
      created.current = true
      void createThread(requestedSpace.key).then((id) => {
        navigate(`/app/t/${id}`, { replace: true })
      })
      return
    }
    if (threadId && threads.some((item) => item.id === threadId)) {
      openThread(threadId)
    }
  }, [threadId, threads, createThread, openThread, navigate, requestedSpace.key])

  if (thread) return <AgentChatView thread={thread} />

  if (threadId === 'new') {
    return (
      <div className="j-agent-loading" role="status">
        <span className="j-running-dot" />
        در حال آماده‌سازی گفتگوی تازه…
      </div>
    )
  }

  return (
    <div className="j-agent-missing">
      <Card>
        <span className="j-empty-inline">
          <MessageText1 size={26} variant="Broken" />
        </span>
        <h2>این گفتگو پیدا نشد</h2>
        <p className="muted">ممکن است پاک شده باشد یا لینک اشتباه باشد.</p>
        <div className="j-agent-missing-actions">
          <Link to="/app" className="btn btn-primary btn-md">بازگشت به خانه</Link>
          <Link to={`/app/t/new?space=${requestedSpace.key}`} className="btn btn-secondary btn-md">
            گفتگوی تازه <ArrowRight size={15} />
          </Link>
        </div>
      </Card>
    </div>
  )
}
