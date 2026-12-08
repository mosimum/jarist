import React, {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
} from 'react'
import type { ActivityItem, Approval, Finding, Incident, LedgerEntry, Run } from '../types'
import { api } from '../lib/api'
import { useAuth } from './AuthContext'
import { useProject } from './ProjectContext'

type ToastTone = 'success' | 'warning' | 'danger' | 'info'

interface ToastState {
  id: number
  message: string
  tone: ToastTone
}

interface WalletSummary {
  balance: number
  plan: { name: string; credits: number } | null
  plan_key: string | null
  used_this_month: number
  open_invoices: number
  zarinpal_available: boolean
  cards: { id: string; label: string; masked_number: string; holder_name: string; bank_name: string | null; sheba: string | null }[]
}

interface DashboardPayload {
  credits: number
  projects_count: number
  pending_approvals: number
  active_runs: number
  total_runs: number
  credits_used_this_month: number
  recent_runs: ApiRun[]
  recent_activity: { id: string; action: string; title: string; detail: string | null; created_at: string }[]
}

interface ApiRun {
  id: string
  title: string
  workspace: string
  status: string
  progress: number
  credits: number
  created_at: string
}

interface DemoContextValue {
  user: { name: string; phone: string; role: string }
  org: { name: string; industry: string; site: string; plan: string; credits: number }
  credits: number
  findings: Finding[]
  approvals: Approval[]
  runs: Run[]
  incidents: Incident[]
  ledger: LedgerEntry[]
  invoices: { id: string; number: string; title: string; amount: string; status: string; date: string; rawStatus: string }[]
  activities: ActivityItem[]
  wallet: WalletSummary | null
  siteConnected: boolean
  onboardingComplete: boolean
  loading: boolean
  toast: ToastState | null
  theme: 'light' | 'dark'
  setTheme: (theme: 'light' | 'dark') => void
  toggleTheme: () => void
  showToast: (message: string, tone?: ToastTone) => void
  connectSite: () => void
  runAudit: () => Promise<void>
  approve: (id: string) => Promise<void>
  reject: (id: string) => Promise<void>
  resolveIncident: (id: string) => Promise<void>
  fixFinding: (id: string) => Promise<void>
  topUp: (credits: number) => Promise<void>
  refresh: () => Promise<void>
  resetDemo: () => void
  completeOnboarding: () => void
}

const DemoContext = createContext<DemoContextValue | null>(null)

const severityFa: Record<string, string> = {
  critical: 'بحرانی',
  high: 'زیاد',
  medium: 'متوسط',
  low: 'کم',
  info: 'اطلاع',
}

function formatDate(value?: string | null) {
  if (!value) return '—'
  try {
    return new Intl.DateTimeFormat('fa-IR', { dateStyle: 'medium' }).format(new Date(value))
  } catch {
    return value
  }
}

function mapFinding(row: Record<string, unknown>): Finding {
  return {
    id: String(row.id),
    title: String(row.title ?? ''),
    page: String(row.page ?? ''),
    category: (row.category === 'technical' ? 'فنی' : row.category === 'performance' ? 'عملکرد' : row.category === 'index' ? 'ایندکس' : 'محتوا') as Finding['category'],
    severity: (row.severity as Finding['severity']) ?? 'medium',
    impact: Number(row.impact ?? 3),
    effort: Number(row.effort ?? 3),
    status: (row.status as Finding['status']) ?? 'open',
    evidence: String(row.evidence ?? ''),
    recommendation: String(row.recommendation ?? ''),
  }
}

function mapApproval(row: Record<string, unknown>): Approval {
  return {
    id: String(row.id),
    product: (row.workspace === 'care' ? 'care' : 'seo') as Approval['product'],
    title: String(row.title ?? ''),
    description: String(row.description ?? ''),
    reason: String(row.reason ?? ''),
    risk: row.risk === 'high' ? 'بالا' : row.risk === 'medium' ? 'متوسط' : 'کم',
    credits: Number(row.credits ?? 0),
    permissions: Array.isArray(row.permissions) ? (row.permissions as string[]) : [],
    rollback: Boolean(row.rollback_available),
    status: (row.status as Approval['status']) ?? 'pending',
    runId: String(row.run_id ?? ''),
    evidence: String(row.evidence ?? ''),
  }
}

function mapRun(row: ApiRun): Run {
  return {
    id: row.id,
    product: row.workspace === 'care' ? 'care' : 'seo',
    title: row.title,
    status: (row.status as Run['status']) ?? 'queued',
    progress: Number(row.progress ?? 0),
    cost: Number(row.credits ?? 0),
    createdAt: formatDate(row.created_at),
    steps: [],
  }
}

export function DemoProvider({ children }: { children: React.ReactNode }) {
  const { user: authUser, organization } = useAuth()
  const { activeProject, refreshProjects } = useProject()

  const [wallet, setWallet] = useState<WalletSummary | null>(null)
  const [dashboard, setDashboard] = useState<DashboardPayload | null>(null)
  const [findings, setFindings] = useState<Finding[]>([])
  const [approvals, setApprovals] = useState<Approval[]>([])
  const [runs, setRuns] = useState<Run[]>([])
  const [incidents, setIncidents] = useState<Incident[]>([])
  const [ledger, setLedger] = useState<LedgerEntry[]>([])
  const [invoices, setInvoices] = useState<DemoContextValue['invoices']>([])
  const [loading, setLoading] = useState(false)
  const [toast, setToast] = useState<ToastState | null>(null)
  const [theme, setThemeState] = useState<'light' | 'dark'>(() => {
    const saved = localStorage.getItem('jarist-theme')
    return saved === 'light' ? 'light' : 'dark'
  })

  useEffect(() => {
    document.documentElement.dataset.theme = theme
    localStorage.setItem('jarist-theme', theme)
  }, [theme])

  useEffect(() => {
    if (!toast) return
    const timer = window.setTimeout(() => setToast(null), 4200)
    return () => window.clearTimeout(timer)
  }, [toast])

  const showToast = useCallback((message: string, tone: ToastTone = 'success') => {
    setToast({ id: Date.now(), message, tone })
  }, [])

  const refresh = useCallback(async () => {
    if (!authUser) return
    setLoading(true)

    const projectId = activeProject?.id

    const settled = await Promise.allSettled([
      api.get<WalletSummary>('/wallet'),
      api.get<DashboardPayload>(`/dashboard${projectId ? `?project_id=${projectId}` : ''}`),
      api.get<Record<string, unknown>[]>('/approvals?status=all&per_page=50'),
      api.get<Run[]>('/runs?per_page=20'),
      api.get<LedgerEntry[]>('/wallet/ledger?per_page=20'),
      api.get<DemoContextValue['invoices']>('/invoices?per_page=10'),
      projectId ? api.get<Finding[]>(`/projects/${projectId}/seo/findings?per_page=50`) : Promise.resolve([]),
      projectId ? api.get<Incident[]>(`/projects/${projectId}/care/incidents?per_page=20`) : Promise.resolve([]),
    ])

    const value = <T,>(index: number, fallback: T): T =>
      settled[index].status === 'fulfilled' ? (settled[index] as PromiseFulfilledResult<T>).value : fallback

    setWallet(value<WalletSummary | null>(0, null))
    setDashboard(value<DashboardPayload | null>(1, null))
    setApprovals((value<Record<string, unknown>[]>(2, []) as Record<string, unknown>[]).map(mapApproval))
    setRuns((value<ApiRun[]>(3, []) as ApiRun[]).map(mapRun))
    setLedger(
      (value<Record<string, unknown>[]>(4, []) as Record<string, unknown>[]).map((entry) => ({
        id: String(entry.id),
        title: String(entry.reason ?? ''),
        amount: Number(entry.amount ?? 0),
        date: formatDate(String(entry.created_at ?? '')),
        type: (entry.type === 'grant' ? 'grant' : entry.type === 'reserve' ? 'reserve' : entry.type === 'release' ? 'refund' : 'settle') as LedgerEntry['type'],
      })),
    )
    setInvoices(
      (value<Record<string, unknown>[]>(5, []) as Record<string, unknown>[]).map((invoice) => ({
        id: String(invoice.id),
        number: String(invoice.number ?? ''),
        title: String(invoice.title ?? ''),
        amount: `${Number(invoice.total_toman ?? 0).toLocaleString('fa-IR')} تومان`,
        status: invoice.status === 'paid' ? 'پرداخت‌شده' : invoice.status === 'open' ? 'باز' : 'منقضی',
        date: formatDate(String(invoice.created_at ?? '')),
        rawStatus: String(invoice.status ?? ''),
      })),
    )
    setFindings((value<Record<string, unknown>[]>(6, []) as Record<string, unknown>[]).map(mapFinding))
    setIncidents(
      (value<Record<string, unknown>[]>(7, []) as Record<string, unknown>[]).map((row) => ({
        id: String(row.id),
        title: String(row.title ?? ''),
        severity: (row.severity as Incident['severity']) ?? 'medium',
        status: (row.status as Incident['status']) ?? 'open',
        detectedAt: formatDate(String(row.detected_at ?? row.created_at ?? '')),
        site: activeProject?.site ?? '',
        diagnosis: String(row.diagnosis ?? ''),
        evidence: Array.isArray(row.evidence) ? (row.evidence as string[]) : [],
        action: String(row.action ?? ''),
        risk: String(row.risk ?? 'کم'),
        rollback: Boolean(row.rollback_available),
      })),
    )
    setLoading(false)
  }, [authUser, activeProject?.id, activeProject?.site])

  useEffect(() => {
    void refresh()
  }, [refresh])

  useEffect(() => {
    if (authUser) return

    setWallet(null)
    setDashboard(null)
    setFindings([])
    setApprovals([])
    setRuns([])
    setIncidents([])
    setLedger([])
    setInvoices([])
    setLoading(false)
  }, [authUser])

  useEffect(() => {
    if (!authUser) return
    const timer = window.setInterval(() => { void refresh() }, 45000)
    const onFocus = () => { void refresh() }
    window.addEventListener('focus', onFocus)
    return () => {
      window.clearInterval(timer)
      window.removeEventListener('focus', onFocus)
    }
  }, [authUser, refresh])

  const connectSite = useCallback(() => {
    void refreshProjects()
    showToast('وضعیت اتصال سایت به‌روز شد.', 'success')
  }, [refreshProjects, showToast])

  const runAudit = useCallback(async () => {
    if (!activeProject) {
      showToast('ابتدا یک پروژه انتخاب کنید.', 'warning')
      return
    }

    try {
      await api.post(`/projects/${activeProject.id}/seo/audits/run`)
      showToast('بررسی سئو شروع شد. نتیجه در تایم‌لاین ثبت می‌شود.', 'info')
      await refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }, [activeProject, refresh, showToast])

  const approve = useCallback(async (id: string) => {
    try {
      await api.post(`/approvals/${id}/approve`)
      showToast('تأیید شد و اقدام اجرا شد.', 'success')
      await refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }, [refresh, showToast])

  const reject = useCallback(async (id: string) => {
    try {
      await api.post(`/approvals/${id}/reject`)
      showToast('پیشنهاد رد شد. چیزی تغییر نکرد.', 'warning')
      await refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }, [refresh, showToast])

  const resolveIncident = useCallback(async (id: string) => {
    if (!activeProject) return
    try {
      await api.post(`/projects/${activeProject.id}/care/incidents/${id}/resolve`)
      showToast('اقدام پیشنهاد شد و در انتظار تأیید است.', 'info')
      await refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }, [activeProject, refresh, showToast])

  const fixFinding = useCallback(async (id: string) => {
    if (!activeProject) return
    try {
      await api.post(`/projects/${activeProject.id}/seo/findings/${id}/fix`)
      showToast('پیشنهاد اصلاح ساخته شد و در انتظار تأیید است.', 'info')
      await refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }, [activeProject, refresh, showToast])

  const topUp = useCallback(async (credits: number) => {
    try {
      const amount = Math.max(50000, credits * 1000)
      const invoice = await api.post<{ id: string }>('/wallet/topup', { amount_toman: amount, credits })
      if (wallet?.zarinpal_available) {
        const payment = await api.post<{ payment_url: string }>(`/invoices/${invoice.id}/pay`)
        window.location.href = payment.payment_url
        return
      }
      showToast('فاکتور ساخته شد. از بخش کیف پول با کارت‌به‌کارت پرداخت کنید.', 'info')
      await refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }, [wallet?.zarinpal_available, refresh, showToast])

  const resetDemo = useCallback(() => {
    showToast('در نسخهٔ واقعی، داده‌ای برای بازنشانی وجود ندارد.', 'info')
  }, [showToast])

  const completeOnboarding = useCallback(() => {
    void refresh()
  }, [refresh])

  const user = {
    name: authUser?.name || 'کاربر جاریست',
    phone: authUser?.phone || '',
    role: organization?.role === 'owner' ? 'Owner' : organization?.role ?? 'Member',
  }

  const org = {
    name: organization?.name ?? 'حساب من',
    industry: activeProject?.industry ?? '',
    site: activeProject?.site?.replace(/^https?:\/\//, '') ?? '',
    plan: wallet?.plan?.name ?? (organization?.plan_key ? organization.plan_key : 'پلن پایه'),
    credits: wallet?.balance ?? organization?.credit_balance ?? 0,
  }

  const value = useMemo<DemoContextValue>(() => ({
    user,
    org,
    credits: wallet?.balance ?? organization?.credit_balance ?? 0,
    findings,
    approvals,
    runs,
    incidents,
    ledger,
    invoices,
    activities: (dashboard?.recent_activity ?? []).map((item) => ({
      id: item.id,
      title: item.title,
      detail: item.detail ?? '',
      time: formatDate(item.created_at),
      product: item.action.startsWith('care') ? 'care' : item.action.startsWith('seo') || item.action.startsWith('site') ? 'seo' : 'core',
      tone: item.action.includes('failed') || item.action.includes('rejected') ? 'warning' : item.action.includes('paid') ? 'success' : 'info',
    })),
    wallet,
    siteConnected: (activeProject?.sites?.length ?? 0) > 0,
    onboardingComplete: Boolean(authUser?.onboarded),
    loading,
    toast,
    theme,
    setTheme: setThemeState,
    toggleTheme: () => setThemeState((current) => (current === 'dark' ? 'light' : 'dark')),
    showToast,
    connectSite,
    runAudit,
    approve,
    reject,
    resolveIncident,
    fixFinding,
    topUp,
    refresh,
    resetDemo,
    completeOnboarding,
  }), [user, org, wallet, organization, findings, approvals, runs, incidents, ledger, invoices, dashboard, activeProject, authUser, loading, toast, theme, showToast, connectSite, runAudit, approve, reject, resolveIncident, fixFinding, topUp, refresh, resetDemo, completeOnboarding])

  return <DemoContext.Provider value={value}>{children}</DemoContext.Provider>
}

export function useDemo() {
  const context = useContext(DemoContext)
  if (!context) throw new Error('useDemo must be used within DemoProvider')
  return context
}
