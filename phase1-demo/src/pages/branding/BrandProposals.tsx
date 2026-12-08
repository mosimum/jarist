import { useMemo, useState } from 'react'
import { ArrowLeft, Check, MagicStar, Star1 } from 'iconsax-react'
import type { BrandProposal } from './types'
import { faNum } from './helpers'

interface Props {
  proposals: BrandProposal[]
  busy: boolean
  onSelect: (proposalId: string, optionKey?: string, customValue?: unknown) => void
  onFinalize: () => void
  onBack: () => void
}

export function BrandProposals({ proposals, busy, onSelect, onFinalize, onBack }: Props) {
  const [customs, setCustoms] = useState<Record<string, string>>({})
  const [selected, setSelected] = useState<Record<string, string>>(() => {
    const map: Record<string, string> = {}
    for (const proposal of proposals) {
      const match = proposal.options.find((option) => JSON.stringify(option.value) === JSON.stringify(proposal.selected_value))
      map[proposal.element] = match?.key ?? proposal.recommended_key ?? ''
    }
    return map
  })

  const selectedCount = useMemo(() => Object.values(selected).filter(Boolean).length, [selected])

  const choose = (proposal: BrandProposal, optionKey: string) => {
    setSelected((prev) => ({ ...prev, [proposal.element]: optionKey }))
    onSelect(proposal.id, optionKey)
  }

  const applyCustom = (proposal: BrandProposal) => {
    const text = (customs[proposal.element] ?? '').trim()
    if (!text) return
    setSelected((prev) => ({ ...prev, [proposal.element]: 'custom' }))
    onSelect(proposal.id, undefined, text)
  }

  return (
    <div className="brand-proposals">
      <div className="brand-proposals-head">
        <div>
          <span className="brand-eyebrow"><MagicStar size={15} variant="Broken" /> پیشنهادهای هوشمند</span>
          <h1>هویت برند را انتخاب کنید</h1>
          <p className="brand-muted">
            برای هر عنصر چند گزینه ساخته شده است. پیشنهاد جاریست با ستاره مشخص شده و دلیل انتخاب هم کنار آن آمده است.
          </p>
        </div>
        <div className="brand-proposals-summary">
          <span>{faNum(proposals.length)} پیشنهاد · پیشنهاد جاریست مشخص شده است</span>
          <button type="button" className="btn btn-secondary" onClick={onBack} disabled={busy}>
            بازگشت به بازبینی
          </button>
          <button type="button" className="btn btn-primary" onClick={onFinalize} disabled={busy}>
            ساخت برندبوک
            <ArrowLeft size={16} variant="Broken" />
          </button>
        </div>
      </div>

      <div className="brand-proposal-grid">
        {proposals.map((proposal) => {
          const activeKey = selected[proposal.element] ?? proposal.recommended_key
          return (
            <div className="brand-proposal" key={proposal.id}>
              <div className="brand-proposal-head">
                <div>
                  <span>{proposal.label}</span>
                  {proposal.reason ? <p>{proposal.reason}</p> : null}
                </div>
              </div>

              <div className="brand-proposal-options">
                {proposal.options.map((option) => (
                  <button
                    key={option.key}
                    type="button"
                    className={`brand-proposal-option ${activeKey === option.key ? 'active' : ''}`}
                    onClick={() => choose(proposal, option.key)}
                    disabled={busy}
                  >
                    <span className="brand-option-radio" />
                    <span className="brand-proposal-option-text">
                      {option.label}
                      {option.key === proposal.recommended_key ? (
                        <em><Star1 size={12} variant="Bold" /> پیشنهاد جاریست</em>
                      ) : null}
                    </span>
                  </button>
                ))}
              </div>

              <div className="brand-custom">
                <input
                  className="brand-input"
                  placeholder="متن اختصاصی خودتان…"
                  value={customs[proposal.element] ?? ''}
                  onChange={(event) => setCustoms((prev) => ({ ...prev, [proposal.element]: event.target.value }))}
                />
                <button type="button" className="btn btn-secondary" onClick={() => applyCustom(proposal)} disabled={busy}>
                  ثبت
                </button>
              </div>

              {activeKey === 'custom' ? (
                <span className="brand-custom-badge"><Check size={13} variant="Broken" /> متن اختصاصی شما ثبت شد</span>
              ) : null}
            </div>
          )
        })}
      </div>

      <div className="brand-finalize">
        <div>
          <strong>آمادهٔ ساخت برندبوک هستید؟</strong>
          <p className="brand-muted">پیش‌نویس برندبوک، پروفایل دانش برند و نسخهٔ قابل بازگشت ساخته می‌شود.</p>
        </div>
        <button type="button" className="btn btn-primary btn-lg" onClick={onFinalize} disabled={busy}>
          {busy ? 'در حال ساخت…' : 'ساخت برندبوک'}
          <ArrowLeft size={17} variant="Broken" />
        </button>
      </div>
    </div>
  )
}
