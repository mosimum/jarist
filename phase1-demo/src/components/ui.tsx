import React, { useEffect, useRef } from 'react'
import { createPortal } from 'react-dom'
import {
  AlertTriangle,
  Check,
  ChevronLeft,
  CircleAlert,
  CircleCheck,
  Clock,
  Info,
  Moon,
  Sun,
  X,
  Zap,
} from 'lucide-react'
import type { Approval, Incident, Run, RunStep, Severity } from '../types'
import { useDemo } from '../context/DemoContext'

type ButtonVariant = 'primary' | 'secondary' | 'ghost' | 'danger' | 'soft'
type ButtonSize = 'sm' | 'md' | 'lg'

export function Button({
  children,
  variant = 'primary',
  size = 'md',
  className = '',
  ...props
}: React.ButtonHTMLAttributes<HTMLButtonElement> & {
  variant?: ButtonVariant
  size?: ButtonSize
}) {
  return (
    <button
      className={`btn btn-${variant} btn-${size} ${className}`}
      {...props}
    >
      {children}
    </button>
  )
}

export function Card({
  children,
  className = '',
  hover = false,
}: {
  children: React.ReactNode
  className?: string
  hover?: boolean
}) {
  return <div className={`card ${hover ? 'card-hover' : ''} ${className}`}>{children}</div>
}

export function CardHeader({
  title,
  subtitle,
  action,
}: {
  title: React.ReactNode
  subtitle?: React.ReactNode
  action?: React.ReactNode
}) {
  return (
    <div className="card-header">
      <div>
        <h3 className="card-title">{title}</h3>
        {subtitle ? <p className="card-sub">{subtitle}</p> : null}
      </div>
      {action}
    </div>
  )
}

export function Badge({
  children,
  tone = 'neutral',
  className = '',
}: {
  children: React.ReactNode
  tone?: 'success' | 'warning' | 'danger' | 'info' | 'neutral' | 'brand'
  className?: string
}) {
  return <span className={`badge badge-${tone} ${className}`}>{children}</span>
}

export function Stat({
  label,
  value,
  change,
  hint,
  tone = 'neutral',
  icon,
}: {
  label: string
  value: React.ReactNode
  change?: string
  hint?: string
  tone?: 'success' | 'danger' | 'neutral' | 'brand'
  icon?: React.ReactNode
}) {
  return (
    <Card className="stat-card">
      <div className="stat-top">
        <span className="stat-label">{label}</span>
        {icon ? <span className="stat-icon">{icon}</span> : null}
      </div>
      <div className="stat-value">{value}</div>
      <div className="stat-foot">
        {change ? <span className={`stat-change stat-${tone}`}>{change}</span> : null}
        {hint ? <span className="stat-hint">{hint}</span> : null}
      </div>
    </Card>
  )
}

export function Progress({ value, tone = 'brand' }: { value: number; tone?: string }) {
  return (
    <div className="progress" role="progressbar" aria-valuenow={value} aria-valuemin={0} aria-valuemax={100}>
      <div className={`progress-bar progress-${tone}`} style={{ width: `${Math.max(0, Math.min(100, value))}%` }} />
    </div>
  )
}

export function Sparkline({
  points,
  tone = '#C7F464',
  width = 160,
  height = 44,
}: {
  points: number[]
  tone?: string
  width?: number
  height?: number
}) {
  const max = Math.max(...points)
  const min = Math.min(...points)
  const range = max - min || 1
  const step = width / (points.length - 1 || 1)
  const path = points
    .map((point, index) => {
      const x = index * step
      const y = height - ((point - min) / range) * (height - 6) - 3
      return `${index === 0 ? 'M' : 'L'}${x.toFixed(1)},${y.toFixed(1)}`
    })
    .join(' ')
  const area = `${path} L${width},${height} L0,${height} Z`
  return (
    <svg width={width} height={height} viewBox={`0 0 ${width} ${height}`} className="sparkline" aria-hidden="true">
      <path d={area} fill={tone} opacity="0.10" />
      <path d={path} fill="none" stroke={tone} strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  )
}

export function MiniBars({ values, tone = 'var(--brand)' }: { values: number[]; tone?: string }) {
  const max = Math.max(...values)
  return (
    <div className="mini-bars" aria-hidden="true">
      {values.map((value, index) => (
        <span key={index} style={{ height: `${Math.max(12, (value / max) * 100)}%`, background: tone }} />
      ))}
    </div>
  )
}

export function SeverityBadge({ severity }: { severity: Severity }) {
  const map: Record<Severity, { label: string; tone: 'danger' | 'warning' | 'info' | 'neutral' }> = {
    critical: { label: 'بحرانی', tone: 'danger' },
    high: { label: 'بالا', tone: 'danger' },
    medium: { label: 'متوسط', tone: 'warning' },
    low: { label: 'پایین', tone: 'info' },
    info: { label: 'اطلاع', tone: 'neutral' },
  }
  const item = map[severity]
  return <Badge tone={item.tone}>{item.label}</Badge>
}

export function StatusBadge({ status }: { status: string }) {
  const map: Record<string, { label: string; tone: 'success' | 'warning' | 'danger' | 'info' | 'neutral' }> = {
    completed: { label: 'تکمیل‌شده', tone: 'success' },
    running: { label: 'در حال اجرا', tone: 'info' },
    queued: { label: 'در صف', tone: 'neutral' },
    awaiting_approval: { label: 'نیازمند تأیید', tone: 'warning' },
    failed: { label: 'ناموفق', tone: 'danger' },
    pending: { label: 'در انتظار', tone: 'warning' },
    approved: { label: 'تأییدشده', tone: 'success' },
    rejected: { label: 'ردشده', tone: 'danger' },
    open: { label: 'باز', tone: 'danger' },
    diagnosing: { label: 'در حال تشخیص', tone: 'info' },
    resolved: { label: 'حل‌شده', tone: 'success' },
    fixed: { label: 'اصلاح‌شده', tone: 'success' },
    ignored: { label: 'نادیده', tone: 'neutral' },
  }
  const item = map[status] ?? { label: status, tone: 'neutral' as const }
  return <Badge tone={item.tone}>{item.label}</Badge>
}

export function Timeline({ steps }: { steps: RunStep[] }) {
  const iconFor = (status: RunStep['status']) => {
    if (status === 'done') return <Check size={14} />
    if (status === 'running') return <Zap size={14} />
    if (status === 'failed') return <X size={14} />
    return <Clock size={14} />
  }
  return (
    <div className="timeline">
      {steps.map((step, index) => (
        <div className={`timeline-item timeline-${step.status}`} key={step.id}>
          <div className="timeline-rail">
            <span className="timeline-dot">{iconFor(step.status)}</span>
            {index < steps.length - 1 ? <span className="timeline-line" /> : null}
          </div>
          <div className="timeline-body">
            <div className="timeline-head">
              <strong>{step.title}</strong>
              <span className="timeline-meta">
                {step.duration ?? '—'}
                {step.cost ? ` · ${step.cost} اعتبار` : ''}
              </span>
            </div>
            <p>{step.detail}</p>
          </div>
        </div>
      ))}
    </div>
  )
}

export function RunSummary({ run }: { run: Run }) {
  return (
    <Card className="run-summary">
      <div className="run-summary-head">
        <div>
          <span className="eyebrow">اجرای ایجنت</span>
          <h3>{run.title}</h3>
          <p className="muted">{run.createdAt} · {run.cost} اعتبار</p>
        </div>
        <StatusBadge status={run.status} />
      </div>
      <Progress value={run.progress} tone={run.status === 'failed' ? 'danger' : 'brand'} />
      <Timeline steps={run.steps} />
    </Card>
  )
}

export function ApprovalCard({
  approval,
  onApprove,
  onReject,
  compact = false,
}: {
  approval: Approval
  onApprove: (id: string) => void
  onReject: (id: string) => void
  compact?: boolean
}) {
  const isPending = approval.status === 'pending'
  return (
    <Card className={`approval-card ${compact ? 'approval-compact' : ''}`}>
      <div className="approval-head">
        <Badge tone={approval.product === 'seo' ? 'brand' : 'info'}>
          {approval.product === 'seo' ? 'سئو' : 'مراقبت'}
        </Badge>
        <StatusBadge status={approval.status} />
      </div>
      <h3>{approval.title}</h3>
      <p className="muted">{approval.description}</p>
      <div className="approval-meta">
        <span>ریسک: <strong>{approval.risk}</strong></span>
        <span>هزینه: <strong>{approval.credits} اعتبار</strong></span>
        <span>بازگشت: <strong>{approval.rollback ? 'دارد' : 'ندارد'}</strong></span>
      </div>
      <div className="approval-perms">
        {approval.permissions.map((permission) => (
          <span key={permission} className="pill">{permission}</span>
        ))}
      </div>
      <p className="approval-evidence">
        <Info size={14} /> {approval.evidence}
      </p>
      {isPending ? (
        <div className="approval-actions">
          <Button size="sm" onClick={() => onApprove(approval.id)}>
            <Check size={16} /> تأیید و اجرا
          </Button>
          <Button size="sm" variant="secondary" onClick={() => onReject(approval.id)}>
            رد
          </Button>
        </div>
      ) : (
        <div className="approval-done">
          {approval.status === 'approved' ? (
            <>
              <CircleCheck size={18} /> اجرا شد و در تایم‌لاین ثبت شد.
            </>
          ) : (
            <>
              <CircleAlert size={18} /> رد شد؛ تغییری اعمال نشد.
            </>
          )}
        </div>
      )}
    </Card>
  )
}

export function IncidentCard({ incident, onOpen }: { incident: Incident; onOpen: (id: string) => void }) {
  const tone = incident.severity === 'critical' ? 'danger' : incident.severity === 'high' ? 'warning' : 'info'
  return (
    <Card className="incident-card" hover>
      <div className="incident-head">
        <Badge tone={tone}>{incident.severity === 'critical' ? 'بحرانی' : incident.severity === 'high' ? 'بالا' : 'متوسط'}</Badge>
        <StatusBadge status={incident.status} />
      </div>
      <h3>{incident.title}</h3>
      <p className="muted">{incident.detectedAt} · {incident.site}</p>
      <p className="incident-diag">{incident.diagnosis}</p>
      <Button size="sm" variant="secondary" onClick={() => onOpen(incident.id)}>
        <ChevronLeft size={16} /> بررسی
      </Button>
    </Card>
  )
}

export function Modal({
  open,
  onClose,
  title,
  children,
  footer,
}: {
  open: boolean
  onClose: () => void
  title: string
  children: React.ReactNode
  footer?: React.ReactNode
}) {
  const dialogRef = useRef<HTMLDivElement>(null)
  const onCloseRef = useRef(onClose)
  onCloseRef.current = onClose

  useEffect(() => {
    if (!open) return
    const previous = document.activeElement as HTMLElement | null
    const timer = window.setTimeout(() => {
      const focusables = dialogRef.current?.querySelectorAll<HTMLElement>(
        'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])',
      )
      focusables?.[0]?.focus()
    }, 30)
    const onKey = (event: KeyboardEvent) => {
      if (event.key === 'Escape') onCloseRef.current()
      if (event.key !== 'Tab') return
      const focusables = dialogRef.current?.querySelectorAll<HTMLElement>(
        'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])',
      )
      if (!focusables?.length) return
      const first = focusables[0]
      const last = focusables[focusables.length - 1]
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault()
        last.focus()
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault()
        first.focus()
      }
    }
    document.addEventListener('keydown', onKey)
    document.body.style.overflow = 'hidden'
    return () => {
      window.clearTimeout(timer)
      document.removeEventListener('keydown', onKey)
      document.body.style.overflow = ''
      previous?.focus?.()
    }
  }, [open])

  if (!open) return null
  return createPortal(
    <div className="modal-backdrop" role="presentation" onMouseDown={onClose}>
      <div ref={dialogRef} className="modal" role="dialog" aria-modal="true" aria-label={title} onMouseDown={(e) => e.stopPropagation()}>
        <div className="modal-head">
          <h3>{title}</h3>
          <button className="icon-btn" onClick={onClose} aria-label="بستن">
            <X size={18} />
          </button>
        </div>
        <div className="modal-body">{children}</div>
        {footer ? <div className="modal-foot">{footer}</div> : null}
      </div>
    </div>,
    document.body,
  )
}

export function Drawer({
  open,
  onClose,
  title,
  children,
}: {
  open: boolean
  onClose: () => void
  title: string
  children: React.ReactNode
}) {
  const dialogRef = useRef<HTMLElement>(null)

  useEffect(() => {
    if (!open) return
    const previous = document.activeElement as HTMLElement | null
    const timer = window.setTimeout(() => {
      const focusables = dialogRef.current?.querySelectorAll<HTMLElement>(
        'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])',
      )
      focusables?.[0]?.focus()
    }, 30)
    const onKey = (event: KeyboardEvent) => {
      if (event.key === 'Escape') onClose()
      if (event.key !== 'Tab') return
      const focusables = dialogRef.current?.querySelectorAll<HTMLElement>(
        'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])',
      )
      if (!focusables?.length) return
      const first = focusables[0]
      const last = focusables[focusables.length - 1]
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault()
        last.focus()
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault()
        first.focus()
      }
    }
    document.addEventListener('keydown', onKey)
    document.body.style.overflow = 'hidden'
    return () => {
      window.clearTimeout(timer)
      document.removeEventListener('keydown', onKey)
      document.body.style.overflow = ''
      previous?.focus?.()
    }
  }, [open])

  if (!open) return null
  return (
    <div className="drawer-backdrop" role="presentation" onMouseDown={onClose}>
      <aside ref={dialogRef} className="drawer" role="dialog" aria-modal="true" aria-label={title} onMouseDown={(e) => e.stopPropagation()}>
        <div className="modal-head">
          <h3>{title}</h3>
          <button className="icon-btn" onClick={onClose} aria-label="بستن">
            <X size={18} />
          </button>
        </div>
        <div className="drawer-body">{children}</div>
      </aside>
    </div>
  )
}

export function ToastHost() {
  const { toast } = useDemo()
  if (!toast) return null
  return (
    <div className={`toast toast-${toast.tone}`} role="status">
      {toast.tone === 'success' ? <CircleCheck size={18} /> : toast.tone === 'danger' ? <CircleAlert size={18} /> : <AlertTriangle size={18} />}
      <span>{toast.message}</span>
    </div>
  )
}

export function EmptyState({
  icon,
  title,
  description,
  action,
}: {
  icon?: React.ReactNode
  title: string
  description?: string
  action?: React.ReactNode
}) {
  return (
    <div className="empty">
      <div className="empty-icon">{icon ?? <Info size={22} />}</div>
      <h3>{title}</h3>
      {description ? <p className="muted">{description}</p> : null}
      {action}
    </div>
  )
}

export function Logo({ compact = false }: { compact?: boolean }) {
  return (
    <span className={`logo ${compact ? 'logo-compact' : ''}`}>
      <img
        src="/logo/jarist-symbol.png"
        alt=""
        className="logo-mark"
        width={30}
        height={30}
        draggable={false}
      />
      {!compact ? <strong>جاریست</strong> : null}
    </span>
  )
}

export function ThemeToggle() {
  const { theme, toggleTheme } = useDemo()
  return (
    <button className="icon-btn" onClick={toggleTheme} aria-label={theme === 'dark' ? 'حالت روشن' : 'حالت تیره'}>
      {theme === 'dark' ? <Sun size={18} /> : <Moon size={18} />}
    </button>
  )
}

export function CostChip({ credits }: { credits: number }) {
  return (
    <span className="cost-chip">
      <Zap size={14} /> {credits} اعتبار
    </span>
  )
}

export function Toggle({
  checked,
  onChange,
}: {
  checked: boolean
  onChange: (checked: boolean) => void
}) {
  return (
    <button
      type="button"
      role="switch"
      aria-checked={checked}
      className={`toggle ${checked ? 'on' : ''}`}
      onClick={() => onChange(!checked)}
    >
      <span />
    </button>
  )
}
