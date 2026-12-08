import { useState } from 'react'
import { Link, Navigate, useNavigate } from 'react-router-dom'
import { ArrowLeft, Check, KeyRound, Phone, Sparkles } from 'lucide-react'
import { Button, Card, Logo } from '../components/ui'
import { useAuth, authErrorMessage } from '../context/AuthContext'

function OtpFlow({ mode }: { mode: 'signup' | 'login' }) {
  const navigate = useNavigate()
  const { sendOtp, verifyOtp, user } = useAuth()
  const [step, setStep] = useState<'phone' | 'otp'>('phone')
  const [phone, setPhone] = useState('')
  const [code, setCode] = useState('')
  const [debugCode, setDebugCode] = useState<string | null>(null)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')

  if (user) {
    return <Navigate to={user.onboarded ? '/app' : '/onboarding'} replace />
  }

  const submitPhone = async (event: React.FormEvent) => {
    event.preventDefault()
    if (phone.replace(/\D/g, '').length < 10) {
      setError('شماره موبایل را کامل وارد کنید.')
      return
    }
    setError('')
    setLoading(true)
    try {
      const result = await sendOtp(phone)
      setDebugCode(result.debug_code ?? null)
      setStep('otp')
    } catch (err) {
      setError(authErrorMessage(err))
    } finally {
      setLoading(false)
    }
  }

  const submitCode = async (event: React.FormEvent) => {
    event.preventDefault()
    if (code.replace(/\D/g, '').length < 5) {
      setError('کد ۵ رقمی را وارد کنید.')
      return
    }
    setError('')
    setLoading(true)
    try {
      const user = await verifyOtp(phone, code)
      navigate(user.onboarded ? '/app' : '/onboarding')
    } catch (err) {
      setError(authErrorMessage(err))
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="auth-page">
      <div className="auth-side">
        <Link to="/" className="brand-link"><Logo /></Link>
        <div className="auth-side-copy">
          <span className="eyebrow">جاریست</span>
          <h2>یک حساب، یک کیف پول، یک ایجنت.</h2>
          <p>هر ۸ ابزار رشد، با تأیید شما و شفافیت کامل.</p>
          <ul className="check-list">
            <li><Check size={16} /> اولین بررسی رایگان</li>
            <li><Check size={16} /> دادهٔ سایت مال خودتان</li>
            <li><Check size={16} /> توقف هر زمان</li>
          </ul>
        </div>
        <div className="auth-side-foot">
          <Sparkles size={16} /> ورود امن با پیامک
        </div>
      </div>
      <div className="auth-main">
        <Card className="auth-card">
          <div className="auth-card-head">
            <span className="auth-icon">{step === 'phone' ? <Phone size={20} /> : <KeyRound size={20} />}</span>
            <h1>{mode === 'signup' ? 'شروع رایگان' : 'ورود به جاریست'}</h1>
            <p className="muted">
              {step === 'phone'
                ? 'شماره موبایل خود را وارد کنید تا کد ورود بفرستیم.'
                : 'کد ۵ رقمی ارسال‌شده را وارد کنید.'}
            </p>
          </div>
          {step === 'phone' ? (
            <form onSubmit={submitPhone} className="auth-form">
              <label htmlFor="phone">شماره موبایل</label>
              <input
                id="phone"
                value={phone}
                onChange={(event) => setPhone(event.target.value)}
                placeholder="۰۹۱۲۳۴۵۶۷۸۹"
                inputMode="tel"
                autoComplete="tel"
                dir="ltr"
                style={{ textAlign: 'right' }}
              />
              {error ? <p className="form-error">{error}</p> : null}
              <Button type="submit" className="w-full" disabled={loading}>
                {loading ? 'در حال ارسال…' : 'دریافت کد'}
              </Button>
            </form>
          ) : (
            <form onSubmit={submitCode} className="auth-form">
              <label htmlFor="code">کد ورود</label>
              <input
                id="code"
                className="otp-input"
                value={code}
                onChange={(event) => setCode(event.target.value)}
                placeholder="۱۲۳۴۵"
                inputMode="numeric"
                maxLength={6}
                dir="ltr"
                style={{ textAlign: 'center' }}
              />
              {debugCode ? (
                <p className="auth-hint">کد محیط توسعه: <strong>{debugCode}</strong></p>
              ) : null}
              {error ? <p className="form-error">{error}</p> : null}
              <Button type="submit" className="w-full" disabled={loading}>
                {loading ? 'در حال بررسی…' : 'ورود'}
              </Button>
              <button type="button" className="auth-back" onClick={() => { setStep('phone'); setCode(''); setError('') }}>
                تغییر شماره
              </button>
            </form>
          )}
          <div className="auth-switch">
            {mode === 'signup' ? (
              <>قبلاً حساب دارید؟ <Link to="/login">ورود</Link></>
            ) : (
              <>حساب ندارید؟ <Link to="/signup">ثبت‌نام رایگان</Link></>
            )}
          </div>
        </Card>
        <Link to="/" className="auth-home"><ArrowLeft size={16} /> بازگشت به سایت</Link>
      </div>
    </div>
  )
}

export function Signup() {
  return <OtpFlow mode="signup" />
}

export function Login() {
  return <OtpFlow mode="login" />
}
