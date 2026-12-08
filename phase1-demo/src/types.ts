export type ProductKey = 'seo' | 'care'

export type Severity = 'critical' | 'high' | 'medium' | 'low' | 'info'

export type FindingStatus = 'open' | 'fixing' | 'fixed' | 'ignored'

export type ApprovalStatus = 'pending' | 'approved' | 'rejected'

export type RunStatus =
  | 'queued'
  | 'running'
  | 'awaiting_approval'
  | 'completed'
  | 'failed'

export type IncidentStatus = 'open' | 'diagnosing' | 'awaiting_approval' | 'resolved'

export interface Finding {
  id: string
  title: string
  page: string
  category: 'فنی' | 'محتوا' | 'عملکرد' | 'ایندکس'
  severity: Severity
  impact: number
  effort: number
  status: FindingStatus
  evidence: string
  recommendation: string
}

export interface Keyword {
  id: string
  keyword: string
  intent: 'اطلاعاتی' | 'تجاری' | 'خرید' | 'ناوبری'
  volume: string
  competition: number
  opportunity: number
  cluster: string
}

export interface ContentItem {
  id: string
  title: string
  keyword: string
  status: 'پیشنهادی' | 'در تولید' | 'بازبینی' | 'منتشرشده'
  score: number
}

export interface Approval {
  id: string
  product: ProductKey
  title: string
  description: string
  reason: string
  risk: 'کم' | 'متوسط' | 'بالا'
  credits: number
  permissions: string[]
  rollback: boolean
  status: ApprovalStatus
  runId: string
  evidence: string
}

export interface RunStep {
  id: string
  title: string
  detail: string
  status: 'pending' | 'running' | 'done' | 'failed'
  duration?: string
  cost?: number
}

export interface Run {
  id: string
  product: ProductKey
  title: string
  status: RunStatus
  progress: number
  cost: number
  createdAt: string
  steps: RunStep[]
}

export interface Incident {
  id: string
  title: string
  severity: 'critical' | 'high' | 'medium'
  status: IncidentStatus
  detectedAt: string
  site: string
  diagnosis: string
  evidence: string[]
  action: string
  risk: string
  rollback: boolean
}

export interface Invoice {
  id: string
  number: string
  title: string
  amount: string
  status: 'پرداخت‌شده' | 'باز' | 'منقضی'
  date: string
}

export interface LedgerEntry {
  id: string
  title: string
  amount: number
  date: string
  type: 'grant' | 'settle' | 'reserve' | 'refund'
}

export interface ActivityItem {
  id: string
  title: string
  detail: string
  time: string
  product: ProductKey | 'core'
  tone: 'success' | 'warning' | 'danger' | 'info'
}

export interface AgentMessage {
  id: string
  role: 'agent' | 'user'
  text: string
  time?: string
}
