import { Check, Clock, DocumentText, MagicStar, Refresh, Warning2 } from 'iconsax-react'
import type { AnalysisPayload, BrandState } from './types'
import { displayAnswer, faNum } from './helpers'

interface Props {
  state: BrandState
  analysis: AnalysisPayload['analysis'] | null
  busy: boolean
  onAnalyze: () => void
  onProposals: () => void
  onResume: () => void
}

export function BrandReview({ state, analysis, busy, onAnalyze, onProposals, onResume }: Props) {
  const questions = state.questions ?? []
  const skipped = Object.values(state.answers).filter((answer) => answer.skipped).length
  const total = state.discovery.answers_count

  return (
    <div className="brand-review">
      <div className="brand-review-head">
        <div>
          <span className="brand-eyebrow"><Check size={15} variant="Broken" /> پاسخ‌ها ثبت شدند</span>
          <h1>بازبینی شناخت برند</h1>
          <p className="brand-muted">
            {faNum(total - skipped)} پاسخ ثبت شده و {faNum(skipped)} مورد فعلاً رد شده است. قبل از ساخت پیشنهادها، یک تحلیل سریع انجام می‌دهیم تا نقص یا تناقضی باقی نماند.
          </p>
        </div>
        <div className="brand-review-actions">
          {state.question ? (
            <button type="button" className="btn btn-secondary" onClick={onResume}>
              ادامهٔ پرسش‌ها
            </button>
          ) : null}
          <button type="button" className="btn btn-secondary" onClick={onAnalyze} disabled={busy}>
            <Refresh size={16} variant="Broken" />
            تحلیل پاسخ‌ها
          </button>
          <button type="button" className="btn btn-primary" onClick={onProposals} disabled={busy}>
            <MagicStar size={16} variant="Broken" />
            ساخت پیشنهادهای برند
          </button>
        </div>
      </div>

      {analysis ? (
        <div className={`brand-analysis ${analysis.contradictions.length ? 'warn' : ''}`}>
          <div className="brand-analysis-head">
            <strong>{analysis.contradictions.length ? <Warning2 size={16} variant="Broken" /> : <Check size={16} variant="Broken" />} {analysis.summary}</strong>
            <small><Clock size={13} variant="Broken" /> {new Date(analysis.analyzed_at).toLocaleString('fa-IR')}</small>
          </div>
          {analysis.contradictions.length ? (
            <ul className="brand-analysis-list">
              {analysis.contradictions.map((item) => <li key={item}>{item}</li>)}
            </ul>
          ) : null}
          {analysis.gaps.length ? (
            <div className="brand-gaps">
              <span>موارد قابل تکمیل ({faNum(analysis.gaps.length)})</span>
              <div>
                {analysis.gaps.slice(0, 8).map((gap) => <span className="brand-gap-chip" key={gap.key}>{gap.title}</span>)}
                {analysis.gaps.length > 8 ? <span className="brand-gap-chip">و {faNum(analysis.gaps.length - 8)} مورد دیگر</span> : null}
              </div>
            </div>
          ) : null}
        </div>
      ) : null}

      <div className="brand-review-grid">
        {state.chapters.map((chapter) => {
          const chapterQuestions = questions.filter((question) => question.chapter === chapter.key)
          const rows = chapterQuestions
            .map((question) => ({ question, answer: state.answers[question.key] }))
            .filter((row) => row.answer && (row.answer.skipped || row.answer.value !== null))

          return (
            <div className={`brand-review-card ${chapter.progress === 100 ? 'complete' : ''}`} key={chapter.key}>
              <div className="brand-review-card-head">
                <div>
                  <strong>{chapter.title}</strong>
                  <small>{faNum(chapter.answered)} از {faNum(chapter.applicable)}</small>
                </div>
                <span className="brand-review-progress">{faNum(chapter.progress)}%</span>
              </div>
              <div className="brand-progress-track small"><span style={{ width: `${chapter.progress}%` }} /></div>
              <ul>
                {rows.slice(0, 8).map(({ question, answer }) => (
                  <li key={question.key}>
                    <span>{question.title}</span>
                    <strong>{answer?.skipped ? 'رد شد' : displayAnswer(question, answer?.value)}</strong>
                  </li>
                ))}
                {rows.length === 0 ? <li className="brand-muted">هنوز پاسخی ثبت نشده است.</li> : null}
              </ul>
            </div>
          )
        })}
      </div>

      <div className="brand-review-foot">
        <DocumentText size={18} variant="Broken" />
        <p>
          بعد از ساخت پیشنهادها، برای هر عنصر چند گزینه می‌بینید؛ پیشنهاد جاریست مشخص است و تصمیم نهایی با شماست.
        </p>
        <button type="button" className="btn btn-primary" onClick={onProposals} disabled={busy}>
          ادامه
        </button>
      </div>
    </div>
  )
}
