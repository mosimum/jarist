import { useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { ArrowLeft, MagicStar, Refresh } from 'iconsax-react'
import { api } from '../../lib/api'
import { useProject } from '../../context/ProjectContext'
import { useDemo } from '../../context/DemoContext'
import { Button, Card, CardHeader } from '../../components/ui'
import type {
  AnalysisPayload,
  BrandAudit,
  BrandKit,
  BrandProposal,
  BrandState,
  BrandVersion,
  BrandingPayload,
  HintPayload,
} from './types'
import { BrandWelcome } from './BrandWelcome'
import { BrandWizard } from './BrandWizard'
import { BrandReview } from './BrandReview'
import { BrandProposals } from './BrandProposals'
import { BrandRoom } from './BrandRoom'
import { BrandLogoStudio } from './BrandLogoStudio'
import { BrandVisual } from './BrandVisual'
import { BrandManualForm } from './BrandManualForm'
import './branding.css'

type View = 'welcome' | 'wizard' | 'review' | 'proposals' | 'manual' | 'logo' | 'visual' | 'room'

interface AnswerInput {
  key: string
  value: unknown
  skipped?: boolean
}

export function BrandingStudio() {
  const { activeProject } = useProject()
  const { showToast } = useDemo()
  const [payload, setPayload] = useState<BrandingPayload | null>(null)
  const [loading, setLoading] = useState(true)
  const [busy, setBusy] = useState(false)
  const [view, setView] = useState<View>('welcome')
  const [analysis, setAnalysis] = useState<AnalysisPayload['analysis'] | null>(null)
  const [audit, setAudit] = useState<BrandAudit | null>(null)

  const decideView = useCallback((data: BrandingPayload): View => {
    const discovery = data.discovery
    if (data.kit && (!discovery || discovery.discovery.status === 'completed')) {
      const stage = discovery?.discovery.stage
      if (stage === 'logo') return 'logo'
      if (stage === 'visual') return 'visual'
      return 'room'
    }
    if (discovery) {
      if (discovery.question) return 'wizard'
      if (data.proposals.length > 0 && discovery.discovery.status === 'proposals') return 'proposals'
      return 'review'
    }
    return 'welcome'
  }, [])

  const load = useCallback(async (silent = false) => {
    if (!activeProject) {
      setLoading(false)
      return
    }

    if (!silent) setLoading(true)
    try {
      const data = await api.get<BrandingPayload>(`/projects/${activeProject.id}/branding`)
      setPayload(data)
      const requestedMode = new URLSearchParams(window.location.search).get('mode')
      if (requestedMode === 'manual' && !data.kit) {
        setView('manual')
        setLoading(false)
        return
      }
      setView((current) => {
        if (current === 'wizard' && data.discovery?.question) return 'wizard'
        if (current === 'proposals' && data.proposals.length > 0 && !data.discovery?.question) return 'proposals'
        return decideView(data)
      })
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setLoading(false)
    }
  }, [activeProject, decideView, showToast])

  useEffect(() => {
    void load()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [activeProject?.id])

  if (!activeProject) {
    return (
      <div className="page">
        <Card>
          <CardHeader title="ابتدا یک پروژه انتخاب کنید" subtitle="دستیار برندینگ روی پروژهٔ فعال کار می‌کند." />
          <Link to="/app"><Button>بازگشت به داشبورد</Button></Link>
        </Card>
      </div>
    )
  }

  if (loading && !payload) {
    return (
      <div className="page">
        <div className="brand-skeleton large" />
      </div>
    )
  }

  const updateState = (state: BrandState) => {
    setPayload((prev) => (prev ? { ...prev, discovery: state } : prev))
  }

  const start = async (mode: 'new' | 'existing') => {
    setBusy(true)
    try {
      const result = await api.post<{ state: BrandState }>(`/projects/${activeProject.id}/branding/discovery`, { mode })
      updateState(result.state)
      setView('wizard')
      await load(true)
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setBusy(false)
    }
  }

  const saveAnswers = async (answers: AnswerInput[]): Promise<BrandState | null> => {
    if (!payload?.discovery) return null
    setBusy(true)
    try {
      const result = await api.patch<{ state: BrandState }>(
        `/projects/${activeProject.id}/branding/discovery/${payload.discovery.discovery.id}/answers`,
        { answers },
      )
      updateState(result.state)
      if (!result.state.question) setView('review')
      return result.state
    } catch (error) {
      showToast((error as Error).message, 'danger')
      return null
    } finally {
      setBusy(false)
    }
  }

  const skipQuestion = async (key: string): Promise<BrandState | null> => {
    if (!payload?.discovery) return null
    setBusy(true)
    try {
      const result = await api.post<{ state: BrandState }>(
        `/projects/${activeProject.id}/branding/discovery/${payload.discovery.discovery.id}/skip`,
        { question_key: key },
      )
      updateState(result.state)
      if (!result.state.question) setView('review')
      return result.state
    } catch (error) {
      showToast((error as Error).message, 'danger')
      return null
    } finally {
      setBusy(false)
    }
  }

  const hint = async (key: string): Promise<HintPayload | null> => {
    if (!payload?.discovery) return null
    try {
      return await api.post<HintPayload>(
        `/projects/${activeProject.id}/branding/discovery/${payload.discovery.discovery.id}/hint`,
        { question_key: key },
      )
    } catch (error) {
      showToast((error as Error).message, 'danger')
      return null
    }
  }

  const chat = async (key: string, message: string): Promise<string | null> => {
    if (!payload?.discovery) return null
    try {
      const result = await api.post<{ reply: string }>(`/projects/${activeProject.id}/branding/discovery/${payload.discovery.discovery.id}/chat`, { question_key: key, message })
      return result.reply
    } catch (error) {
      showToast((error as Error).message, 'danger')
      return null
    }
  }

  const colorIdeas = async (key: string) => {
    if (!payload?.discovery) return []
    try {
      const result = await api.post<{ palettes: Array<{ name: string; colors: string[]; why?: string }> }>(`/projects/${activeProject.id}/branding/discovery/${payload.discovery.discovery.id}/colors`, { question_key: key })
      return result.palettes
    } catch (error) {
      showToast((error as Error).message, 'danger')
      return []
    }
  }

  const analyze = async () => {
    if (!payload?.discovery) return
    setBusy(true)
    try {
      const result = await api.post<AnalysisPayload>(
        `/projects/${activeProject.id}/branding/discovery/${payload.discovery.discovery.id}/analyze`,
      )
      setAnalysis(result.analysis)
      updateState(result.state)
      if (result.state.question) {
        setView('wizard')
        showToast('تحلیل انجام شد؛ چند سؤال تکمیلی اضافه شد.', 'info')
      } else {
        showToast('تحلیل انجام شد.', 'success')
      }
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setBusy(false)
    }
  }

  const generateProposals = async () => {
    if (!payload?.discovery) return
    setBusy(true)
    try {
      const result = await api.post<{ proposals: BrandProposal[]; state: BrandState }>(
        `/projects/${activeProject.id}/branding/discovery/${payload.discovery.discovery.id}/proposals`,
      )
      setPayload((prev) => (prev ? { ...prev, proposals: result.proposals, discovery: result.state } : prev))
      setView('proposals')
      showToast('پیشنهادهای برند آماده شدند.', 'success')
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setBusy(false)
    }
  }

  const selectProposal = async (proposalId: string, optionKey?: string, customValue?: unknown) => {
    setBusy(true)
    try {
      const result = await api.post<{ proposal: BrandProposal }>(`/projects/${activeProject.id}/branding/proposals/${proposalId}/select`, {
        option_key: optionKey ?? null,
        custom_value: customValue ?? null,
      })
      setPayload((prev) => prev ? {
        ...prev,
        proposals: prev.proposals.map((proposal) => proposal.id === proposalId ? result.proposal : proposal),
      } : prev)
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setBusy(false)
    }
  }

  const finalize = async () => {
    if (!payload?.discovery) return
    setBusy(true)
    try {
      const result = await api.post<{ kit: BrandKit; audit: BrandAudit; versions: BrandVersion[] }>(
        `/projects/${activeProject.id}/branding/discovery/${payload.discovery.discovery.id}/finalize`,
      )
      setPayload((prev) => prev ? { ...prev, kit: result.kit, versions: result.versions } : prev)
      setAudit(result.audit)
      setView('logo')
      showToast('استراتژی برند ثبت شد. حالا لوگو را انتخاب کنیم.', 'success')
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setBusy(false)
    }
  }

  const approve = async () => {
    if (!payload?.kit) return
    setBusy(true)
    try {
      const result = await api.post<{ kit: BrandKit; audit: BrandAudit; versions: BrandVersion[] }>(
        `/projects/${activeProject.id}/branding/${payload.kit.id}/approve`,
      )
      setPayload((prev) => prev ? { ...prev, kit: result.kit, versions: result.versions } : prev)
      setAudit(result.audit)
      showToast('برندبوک تأیید و نسخه‌گذاری شد.', 'success')
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setBusy(false)
    }
  }

  const qa = async () => {
    if (!payload?.kit) return
    try {
      const result = await api.post<{ audit: BrandAudit; kit: BrandKit }>(
        `/projects/${activeProject.id}/branding/${payload.kit.id}/qa`,
      )
      setAudit(result.audit)
      setPayload((prev) => prev ? { ...prev, kit: result.kit } : prev)
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  const restore = async (version: number) => {
    if (!payload?.kit) return
    setBusy(true)
    try {
      const result = await api.post<{ kit: BrandKit; versions: BrandVersion[] }>(
        `/projects/${activeProject.id}/branding/${payload.kit.id}/versions/restore`,
        { version },
      )
      setPayload((prev) => prev ? { ...prev, kit: result.kit, versions: result.versions } : prev)
      showToast(`نسخهٔ ${version} بازگردانی شد.`, 'success')
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setBusy(false)
    }
  }

  const newDiscovery = async () => {
    if (!window.confirm('یک بازبینی جدید شروع شود؟ نسخهٔ فعلی حفظ می‌شود.')) return
    await start('new')
  }

  const resume = () => setView(payload?.discovery?.question ? 'wizard' : 'review')

  return (
    <div className="page brand-page">
      <div className="brand-topbar">
        <div>
          <span className="eyebrow">Branding Studio</span>
          <strong>{activeProject.name}</strong>
        </div>
        <button type="button" className="brand-refresh" onClick={() => void load(true)}>
          <Refresh size={15} variant="Broken" /> بروزرسانی
        </button>
      </div>

      {view === 'welcome' ? (
        <BrandWelcome projectName={activeProject.name} busy={busy} onStart={start} />
      ) : null}

      {view === 'wizard' && payload?.discovery ? (
        <BrandWizard
          state={payload.discovery}
          busy={busy}
          onSave={saveAnswers}
          onSkip={skipQuestion}
          onHint={hint}
          onChat={chat}
          onColors={colorIdeas}
        />
      ) : null}

      {view === 'review' && payload?.discovery ? (
        <BrandReview
          state={payload.discovery}
          analysis={analysis}
          busy={busy}
          onAnalyze={() => void analyze()}
          onProposals={() => void generateProposals()}
          onResume={resume}
        />
      ) : null}

      {view === 'proposals' ? (
        <BrandProposals
          proposals={payload?.proposals ?? []}
          busy={busy}
          onSelect={(id, key, custom) => void selectProposal(id, key, custom)}
          onFinalize={() => void finalize()}
          onBack={() => setView('review')}
        />
      ) : null}

      {view === 'manual' ? (
        <BrandManualForm
          projectId={activeProject.id}
          onCreated={(kit) => {
            setPayload((prev) => prev ? { ...prev, kit } : prev)
            setView('logo')
          }}
          onUseAgent={() => { setView('welcome'); void start('new') }}
        />
      ) : null}

      {view === 'logo' && payload?.kit ? (
        <BrandLogoStudio
          projectId={activeProject.id}
          kit={payload.kit}
          onSelected={(kit) => {
            setPayload((prev) => prev ? { ...prev, kit } : prev)
            setView('visual')
          }}
        />
      ) : null}

      {view === 'visual' && payload?.kit ? (
        <BrandVisual
          projectId={activeProject.id}
          discoveryId={payload.discovery?.discovery.id ?? null}
          kit={payload.kit}
          onDone={(kit) => {
            setPayload((prev) => prev ? { ...prev, kit } : prev)
            setView('room')
          }}
        />
      ) : null}

      {view === 'room' && payload?.kit ? (
        <BrandRoom
          projectId={activeProject.id}
          projectName={activeProject.name}
          kit={payload.kit}
          versions={payload.versions}
          assets={payload.assets}
          audit={audit}
          busy={busy}
          onApprove={() => void approve()}
          onQa={() => void qa()}
          onRestore={(version) => void restore(version)}
          onNewDiscovery={() => void newDiscovery()}
          onRefresh={() => void load(true)}
        />
      ) : null}

      <Link to="/app" className="brand-back-link">
        <ArrowLeft size={15} variant="Broken" /> بازگشت به داشبورد
      </Link>

      {payload?.kit ? (
        <div className="brand-fab-hint">
          <MagicStar size={14} variant="Broken" />
          پیشنهاد: پروفایل دانش برند را بعد از هر تغییر دوباره تأیید کنید.
        </div>
      ) : null}
    </div>
  )
}
