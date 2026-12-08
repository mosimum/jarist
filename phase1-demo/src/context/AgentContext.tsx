import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from 'react'
import { useDemo } from './DemoContext'
import { useAuth } from './AuthContext'
import { useProject } from './ProjectContext'
import type { AppThread } from '../data/threads'
import type { WorkspaceKey } from '../data/workspaces'
import { api, getToken } from '../lib/api'
import {
  defaultModeFor,
  modeOptionFor,
  type AgentModeOption,
} from '../data/agentModes'

export interface AgentMessage {
  id: string
  role: 'agent' | 'user'
  text: string
  steps?: string[]
  sources?: string[]
}

export interface AgentPlan {
  title: string
  steps: string[]
  credits: number
  risk: string
}

export interface AgentThread extends AppThread {
  modeId: string
  messages: AgentMessage[]
  plan?: AgentPlan
}

interface CreateThreadOptions {
  title?: string
  modeId?: string
}

interface AgentContextValue {
  threads: AgentThread[]
  activeThread: AgentThread | null
  activeThreadId: string | null
  messages: AgentMessage[]
  typing: boolean
  mode: string
  modeOption: AgentModeOption
  setMode: (modeId: string) => void
  setActiveThreadId: (id: string | null) => void
  openThread: (id: string) => void
  createThread: (workspace: WorkspaceKey, options?: CreateThreadOptions) => Promise<string>
  sendNewPrompt: (workspace: WorkspaceKey, text: string, contextLabel: string, modeId?: string) => Promise<string>
  sendPrompt: (text: string, contextLabel: string) => void
  renameThread: (id: string, title: string) => void
  togglePinThread: (id: string) => void
  deleteThread: (id: string) => void
  lastPlan: AgentPlan | null
  approvePlan: () => void
  dismissPlan: () => void
  stopReply: () => void
  retryLast: () => void
  loading: boolean
}

const AgentContext = createContext<AgentContextValue | null>(null)

const workspaceGreeting: Record<WorkspaceKey, string> = {
  home: 'سلام! من جاریست هستم. امروز چه کاری مهم است؟ می‌توانم وضعیت را خلاصه کنم یا مستقیم بروم سراغ ابزار درست.',
  seo: 'اینجا روی رشد ارگانیک کار می‌کنیم: کلمات واقعی، شکاف محتوا، تحلیل رقبا، تولید مقاله و رتبه. اول داده را می‌خوانم، بعد برنامه و شاهد را شفاف می‌گویم.',
  optimize: 'اینجا سایت را بهینه می‌کنیم: سرعت، متا، alt، لینک‌های شکسته، ایندکس و محصولات. هر اصلاح را قبل از اعمال نشان می‌دهم و مسیر بازگشت دارد.',
  content: 'اینجا محتوا می‌سازیم. از ایده و بریف تا پیش‌نویس، تصویر و بازبینی، همه با لحن برند.',
  branding: 'اینجا هویت برند را می‌سازیم و یکدست نگه می‌داریم. از کشف تا لوگو، لحن و Brand Kit.',
  web: 'اینجا صفحه می‌سازیم و بازبینی می‌کنیم. از معماری و وایرفریم تا QA و انتشار.',
  care: 'اینجا مراقب سایت هستیم. اول علت را با شاهد پیدا می‌کنم، بعد اقدام کم‌خطر و قابل بازگشت پیشنهاد می‌دهم.',
  marketing: 'اینجا کمپین و رشد را طراحی می‌کنیم. از پژوهش مخاطب تا بودجه، دارایی و گزارش عملکرد.',
  workflow: 'اینجا کارهای تکراری را خودکار می‌کنیم. از انتخاب قالب تا Dry Run و فعال‌سازی با تأیید.',
}

const workspaceToApi: Record<WorkspaceKey, string> = {
  home: 'general',
  seo: 'seo',
  optimize: 'optimize',
  care: 'care',
  content: 'content',
  branding: 'branding',
  web: 'web',
  marketing: 'marketing',
  workflow: 'workflow',
}

const apiToWorkspace: Record<string, WorkspaceKey> = {
  general: 'home',
  seo: 'seo',
  optimize: 'optimize',
  care: 'care',
  content: 'content',
  branding: 'branding',
  web: 'web',
  marketing: 'marketing',
  workflow: 'workflow',
}

interface ApiThread {
  id: string
  project_id: string | null
  workspace: string
  mode: string
  title: string
  pinned: boolean
  last_message_at: string | null
  updated_at: string
  messages?: { id: string; role: string; content: string; status: string; created_at: string }[]
  runs?: ApiRun[]
}

interface ApiRun {
  id: string
  status: string
  progress: number
  approvals?: { id: string; title: string; status: string; risk: string; credits: number }[]
  steps?: { id: string; title: string; status: string }[]
}

function formatTime(value?: string | null) {
  if (!value) return 'همین حالا'
  try {
    const date = new Date(value)
    const now = new Date()
    if (date.toDateString() === now.toDateString()) {
      return new Intl.DateTimeFormat('fa-IR', { hour: '2-digit', minute: '2-digit' }).format(date)
    }
    return new Intl.DateTimeFormat('fa-IR', { month: 'short', day: 'numeric' }).format(date)
  } catch {
    return 'همین حالا'
  }
}

export function AgentProvider({ children }: { children: React.ReactNode }) {
  const { showToast } = useDemo()
  const { user: authUser } = useAuth()
  const { activeProjectId } = useProject()

  const [threads, setThreads] = useState<AgentThread[]>([])
  const [loading, setLoading] = useState(true)
  const [activeThreadId, setActiveThreadIdState] = useState<string | null>(null)
  const [typingThreadId, setTypingThreadId] = useState<string | null>(null)
  const polling = useRef<Record<string, ReturnType<typeof setInterval>>>({})
  const planApproval = useRef<Record<string, string>>({})

  const refreshThreads = useCallback(async () => {
    if (!getToken()) {
      setThreads([])
      setLoading(false)
      return
    }

    try {
      const list = await api.get<ApiThread[]>('/threads?per_page=50')
      setThreads((current) =>
        list.map((thread) => {
          const existing = current.find((item) => item.id === thread.id)
          const workspace = apiToWorkspace[thread.workspace] ?? 'home'
          return {
            id: thread.id,
            workspace,
            projectId: thread.project_id,
            title: thread.title,
            snippet: existing?.snippet ?? 'برای دیدن پیام‌ها گفت‌وگو را باز کنید.',
            time: formatTime(thread.last_message_at ?? thread.updated_at),
            pinned: thread.pinned,
            modeId: existing?.modeId ?? defaultModeFor(workspace).id,
            messages: existing?.messages ?? [],
            plan: existing?.plan,
          }
        }),
      )
    } catch {
      setThreads([])
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    if (!authUser) {
      setThreads([])
      setLoading(false)
      return
    }

    void refreshThreads()
  }, [authUser?.id, activeProjectId, refreshThreads])

  useEffect(() => {
    return () => {
      Object.values(polling.current).forEach((timer) => clearInterval(timer))
    }
  }, [])

  const loadThread = useCallback(async (id: string) => {
    try {
      const thread = await api.get<ApiThread & { messages: NonNullable<ApiThread['messages']>; runs: ApiRun[] }>(`/threads/${id}`)
      const workspace = apiToWorkspace[thread.workspace] ?? 'home'

      const messages: AgentMessage[] = thread.messages.map((message) => ({
        id: message.id,
        role: message.role === 'user' ? 'user' : 'agent',
        text: message.content,
      }))

      if (messages.length === 0) {
        messages.push({ id: `greeting-${thread.id}`, role: 'agent', text: workspaceGreeting[workspace] })
      }

      const latestRun = thread.runs?.[0]
      const pending = latestRun?.approvals?.find((approval) => approval.status === 'pending')

      if (pending) {
        planApproval.current[thread.id] = pending.id
      }

      setThreads((current) =>
        current.map((item) =>
          item.id === id
            ? {
                ...item,
                workspace,
                title: thread.title,
                pinned: thread.pinned,
                messages,
                snippet: messages[messages.length - 1]?.text.slice(0, 80) ?? item.snippet,
                time: formatTime(thread.last_message_at ?? thread.updated_at),
                plan: pending
                  ? {
                      title: pending.title,
                      steps: (latestRun?.steps ?? []).map((step) => step.title),
                      credits: pending.credits,
                      risk: pending.risk === 'high' ? 'بالا' : pending.risk === 'medium' ? 'متوسط' : 'کم',
                    }
                  : undefined,
              }
            : item,
        ),
      )
    } catch {
      // thread not found
    }
  }, [])

  const activeThread = threads.find((thread) => thread.id === activeThreadId) ?? null
  const modeOption = activeThread
    ? modeOptionFor(activeThread.workspace, activeThread.modeId)
    : defaultModeFor('home')

  const setActiveThreadId = useCallback((id: string | null) => {
    setActiveThreadIdState(id)
  }, [])

  const openThread = useCallback((id: string) => {
    setActiveThreadIdState(id)
    void loadThread(id)
  }, [loadThread])

  useEffect(() => {
    if (activeThreadId) void loadThread(activeThreadId)
  }, [activeThreadId, loadThread])

  const createThread = useCallback(async (workspace: WorkspaceKey, options?: CreateThreadOptions) => {
    const apiWorkspace = workspaceToApi[workspace]
    const mode = options?.modeId ? modeOptionFor(workspace, options.modeId) : defaultModeFor(workspace)
    const projectId = workspace === 'content' || workspace === 'workflow' || workspace === 'home' ? null : activeProjectId

    const created = await api.post<ApiThread>('/threads', {
      workspace: apiWorkspace,
      project_id: projectId,
      title: options?.title ?? 'گفتگوی تازه',
      mode: mode.permission === 'read' ? 'ask' : 'agent',
    })

    const thread: AgentThread = {
      id: created.id,
      workspace,
      projectId: created.project_id,
      title: created.title,
      snippet: 'هنوز پیامی نیست؛ اولین قدم را بنویس.',
      time: 'همین حالا',
      modeId: mode.id,
      messages: [{ id: `greeting-${created.id}`, role: 'agent', text: workspaceGreeting[workspace] }],
    }

    setThreads((current) => [thread, ...current])
    setActiveThreadIdState(created.id)
    return created.id
  }, [activeProjectId])

  const pollRun = useCallback((threadId: string, runId: string) => {
    if (polling.current[threadId]) clearInterval(polling.current[threadId])

    polling.current[threadId] = setInterval(async () => {
      try {
        const run = await api.get<ApiRun>(`/runs/${runId}`)
        if (['completed', 'failed', 'cancelled'].includes(run.status)) {
          clearInterval(polling.current[threadId])
          delete polling.current[threadId]
          setTypingThreadId((current) => (current === threadId ? null : current))
          await loadThread(threadId)
          await refreshThreads()
          if (run.status === 'failed') {
            showToast('اجرا کامل نشد. جزئیات را در تایم‌لاین ببینید.', 'danger')
          }
        }
      } catch {
        clearInterval(polling.current[threadId])
        delete polling.current[threadId]
        setTypingThreadId(null)
      }
    }, 1500)
  }, [loadThread, refreshThreads, showToast])

  const submitMessage = useCallback(async (threadId: string, text: string) => {
    setTypingThreadId(threadId)
    setThreads((current) =>
      current.map((thread) =>
        thread.id === threadId
          ? {
              ...thread,
              title: thread.messages.filter((message) => message.role === 'user').length === 0 ? text.slice(0, 60) : thread.title,
              snippet: text.slice(0, 80),
              messages: [...thread.messages, { id: `local-${Date.now()}`, role: 'user', text }],
            }
          : thread,
      ),
    )

    try {
      const result = await api.post<{ run_id: string; status: string }>(`/threads/${threadId}/messages`, { content: text })
      pollRun(threadId, result.run_id)
    } catch (error) {
      setTypingThreadId(null)
      showToast((error as Error).message, 'danger')
    }
  }, [pollRun, showToast])

  const sendPrompt = useCallback((text: string, _contextLabel: string) => {
    const trimmed = text.trim()
    if (!trimmed || !activeThreadId) return
    void submitMessage(activeThreadId, trimmed)
  }, [activeThreadId, submitMessage])

  const sendNewPrompt = useCallback(async (workspace: WorkspaceKey, text: string, _contextLabel: string, modeId?: string) => {
    const trimmed = text.trim()
    const id = await createThread(workspace, { title: trimmed ? trimmed.slice(0, 52) : undefined, modeId })
    if (trimmed) await submitMessage(id, trimmed)
    return id
  }, [createThread, submitMessage])

  const setMode = useCallback((modeId: string) => {
    if (!activeThreadId) return
    setThreads((current) => current.map((thread) => (thread.id === activeThreadId ? { ...thread, modeId } : thread)))
  }, [activeThreadId])

  const renameThread = useCallback((id: string, title: string) => {
    const clean = title.trim()
    if (!clean) return
    setThreads((current) => current.map((thread) => (thread.id === id ? { ...thread, title: clean.slice(0, 80) } : thread)))
    void api.patch(`/threads/${id}`, { title: clean.slice(0, 160) }).catch(() => undefined)
  }, [])

  const togglePinThread = useCallback((id: string) => {
    const thread = threads.find((item) => item.id === id)
    const next = !thread?.pinned
    setThreads((current) => current.map((item) => (item.id === id ? { ...item, pinned: next } : item)))
    void api.patch(`/threads/${id}`, { pinned: next }).catch(() => undefined)
  }, [threads])

  const deleteThread = useCallback((id: string) => {
    setThreads((current) => current.filter((thread) => thread.id !== id))
    setActiveThreadIdState((current) => (current === id ? null : current))
    if (polling.current[id]) {
      clearInterval(polling.current[id])
      delete polling.current[id]
    }
    void api.delete(`/threads/${id}`).catch(() => showToast('حذف گفت‌وگو ناموفق بود.', 'danger'))
  }, [showToast])

  const approvePlan = useCallback(() => {
    if (!activeThreadId) return
    const approvalId = planApproval.current[activeThreadId]
    if (!approvalId) return

    setThreads((current) => current.map((thread) => (thread.id === activeThreadId ? { ...thread, plan: undefined } : thread)))

    void api.post(`/approvals/${approvalId}/approve`).then(async () => {
      showToast('پلن تأیید شد و اجرا انجام شد.', 'success')
      await loadThread(activeThreadId)
    }).catch((error) => {
      showToast((error as Error).message, 'danger')
    })
  }, [activeThreadId, loadThread, showToast])

  const dismissPlan = useCallback(() => {
    if (!activeThreadId) return
    setThreads((current) => current.map((thread) => (thread.id === activeThreadId ? { ...thread, plan: undefined } : thread)))
  }, [activeThreadId])

  const stopReply = useCallback(() => {
    if (!typingThreadId) return
    if (polling.current[typingThreadId]) {
      clearInterval(polling.current[typingThreadId])
      delete polling.current[typingThreadId]
    }
    setTypingThreadId(null)
    showToast('پیگیری متوقف شد؛ اجرا در سرور ادامه دارد.', 'info')
  }, [typingThreadId, showToast])

  const retryLast = useCallback(() => {
    if (!activeThreadId) return
    const thread = threads.find((item) => item.id === activeThreadId)
    const lastUser = [...(thread?.messages ?? [])].reverse().find((message) => message.role === 'user')
    if (lastUser) void submitMessage(activeThreadId, lastUser.text)
  }, [activeThreadId, threads, submitMessage])

  const value = useMemo<AgentContextValue>(() => ({
    threads,
    activeThread,
    activeThreadId,
    messages: activeThread?.messages ?? [],
    typing: typingThreadId === activeThreadId,
    mode: activeThread?.modeId ?? defaultModeFor('home').id,
    modeOption,
    setMode,
    setActiveThreadId,
    openThread,
    createThread,
    sendNewPrompt,
    sendPrompt,
    renameThread,
    togglePinThread,
    deleteThread,
    lastPlan: activeThread?.plan ?? null,
    approvePlan,
    dismissPlan,
    stopReply,
    retryLast,
    loading,
  }), [threads, activeThread, activeThreadId, typingThreadId, modeOption, setMode, setActiveThreadId, openThread, createThread, sendNewPrompt, sendPrompt, renameThread, togglePinThread, deleteThread, approvePlan, dismissPlan, stopReply, retryLast, loading])

  return <AgentContext.Provider value={value}>{children}</AgentContext.Provider>
}

export function useAgent() {
  const context = useContext(AgentContext)
  if (!context) throw new Error('useAgent must be used inside AgentProvider')
  return context
}
