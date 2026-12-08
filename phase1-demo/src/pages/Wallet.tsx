import { useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import { ArrowLeft, Check, CreditCard, Download, Plus, Sparkles, Wallet, Zap } from 'lucide-react'
import { Badge, Button, Card, CardHeader, Progress, Stat } from '../components/ui'
import { useDemo } from '../context/DemoContext'
import { api } from '../lib/api'

const packs = [500, 1000, 2500, 5000]

export function WalletPage() {
  const { credits, ledger, invoices, wallet, topUp, showToast, refresh } = useDemo()
  const [busyId, setBusyId] = useState<string | null>(null)
  const [instructions, setInstructions] = useState<{ number: string; holder: string; bank: string | null; reference: string; amount: number } | null>(null)
  const fileInputs = useRef<Record<string, HTMLInputElement | null>>({})

  const used = wallet?.used_this_month ?? 0
  const planCredits = wallet?.plan?.credits ?? Math.max(credits, 1)

  const pay = async (invoiceId: string) => {
    setBusyId(invoiceId)
    try {
      const result = await api.post<{ payment_url: string }>(`/invoices/${invoiceId}/pay`)
      window.location.href = result.payment_url
    } catch (error) {
      showToast((error as Error).message, 'danger')
      setBusyId(null)
    }
  }

  const showInstructions = async (invoiceId: string) => {
    try {
      const data = await api.get<{ reference: string; invoice: { total_toman: number }; cards: { number: string; holder_name: string; bank_name: string | null }[] }>(`/invoices/${invoiceId}/payment-instructions`)
      const card = data.cards[0]
      if (!card) {
        showToast('کارت فعالی برای کارت‌به‌کارت ثبت نشده است.', 'warning')
        return
      }
      setInstructions({ number: card.number, holder: card.holder_name, bank: card.bank_name, reference: data.reference, amount: data.invoice.total_toman })
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  const uploadReceipt = async (invoiceId: string, file: File, amount: number) => {
    const form = new FormData()
    form.append('file', file)
    form.append('claimed_amount_toman', String(amount))

    setBusyId(invoiceId)
    try {
      await api.upload(`/invoices/${invoiceId}/receipt`, form)
      showToast('رسید ارسال شد و پس از بررسی تأیید می‌شود.', 'success')
      await refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setBusyId(null)
    }
  }

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">کیف پول</span>
          <h1>اعتبار و صورت‌حساب</h1>
          <p className="muted">یک کیف پول برای همهٔ ابزارهای جاریست.</p>
        </div>
        <div className="page-actions">
          <Link to="/app/settings"><Button variant="secondary"><CreditCard size={16} /> روش پرداخت</Button></Link>
        </div>
      </div>

      <div className="wallet-grid">
        <Card className="wallet-balance">
          <div className="wallet-balance-head">
            <span className="eyebrow">موجودی قابل استفاده</span>
            <span className="wallet-icon"><Wallet size={22} /></span>
          </div>
          <div className="wallet-amount">{credits.toLocaleString('fa-IR')} <small>اعتبار</small></div>
          <p className="muted">پلن فعلی: {wallet?.plan?.name ?? 'پایه'}</p>
          <div className="wallet-meter">
            <div><span>مصرف این ماه</span><strong>{used.toLocaleString('fa-IR')} اعتبار</strong></div>
            <Progress value={Math.min(100, (used / planCredits) * 100)} />
            <span className="muted small">از {planCredits.toLocaleString('fa-IR')} اعتبار پلن</span>
          </div>
        </Card>

        <Card className="wallet-topup">
          <CardHeader title="شارژ اعتبار" subtitle={wallet?.zarinpal_available ? 'پرداخت امن با زرین‌پال' : 'پرداخت کارت‌به‌کارت با تأیید ادمین'} />
          <div className="pack-grid">
            {packs.map((pack) => (
              <button key={pack} className="pack-card" onClick={() => void topUp(pack)}>
                <Sparkles size={16} />
                <strong>{pack.toLocaleString('fa-IR')}</strong>
                <span>اعتبار</span>
              </button>
            ))}
          </div>
          <Button className="w-full" onClick={() => void topUp(1000)}><Plus size={16} /> شارژ ۱٬۰۰۰ اعتبار</Button>
          <p className="muted small">فاکتور ساخته می‌شود؛ پس از پرداخت، اعتبار به کیف پول اضافه می‌شود.</p>
        </Card>
      </div>

      {wallet?.cards?.length ? (
        <Card>
          <CardHeader title="کارت‌های کارت‌به‌کارت" subtitle="پس از واریز، رسید را در همین صفحه بارگذاری کنید." />
          <div className="table-wrap">
            <table className="data-table">
              <thead><tr><th>بانک</th><th>شماره کارت</th><th>صاحب حساب</th><th>شبا</th></tr></thead>
              <tbody>
                {wallet.cards.map((card) => (
                  <tr key={card.id}>
                    <td>{card.bank_name ?? card.label}</td>
                    <td className="mono-cell">{card.masked_number}</td>
                    <td>{card.holder_name}</td>
                    <td className="mono-cell">{card.sheba ?? '—'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Card>
      ) : null}

      <div className="stat-grid">
        <Stat label="مصرف این ماه" value={used.toLocaleString('fa-IR')} hint="اعتبار" icon={<Zap size={18} />} />
        <Stat label="اعتبار باقی‌مانده" value={credits.toLocaleString('fa-IR')} hint="قابل استفاده" icon={<Sparkles size={18} />} />
        <Stat label="فاکتور باز" value={String(wallet?.open_invoices ?? 0)} hint="در انتظار پرداخت" icon={<CreditCard size={18} />} />
        <Stat label="وضعیت درگاه" value={wallet?.zarinpal_available ? 'فعال' : 'کارت‌به‌کارت'} hint="زرین‌پال" icon={<Check size={18} />} />
      </div>

      {instructions ? (
        <Card className="info-card">
          <CreditCard size={18} />
          <div>
            <strong>اطلاعات واریز کارت‌به‌کارت</strong>
            <p className="muted small">مبلغ: {instructions.amount.toLocaleString('fa-IR')} تومان · کد پیگیری: {instructions.reference}</p>
            <p dir="ltr" className="mono-cell">{instructions.number}</p>
            <p className="muted small">{instructions.holder} · {instructions.bank ?? '—'}</p>
            <p className="muted small">پس از واریز، رسید را با دکمهٔ دانلود/آپلود همان فاکتور ارسال کنید.</p>
          </div>
        </Card>
      ) : null}

      <div className="dashboard-grid">
        <div className="dashboard-main">
          <Card>
            <CardHeader title="ریز اعتبار" subtitle="آخرین تراکنش‌ها" />
            <div className="table-wrap">
              <table className="data-table">
                <thead><tr><th>شرح</th><th>نوع</th><th>تاریخ</th><th>مقدار</th></tr></thead>
                <tbody>
                  {ledger.map((entry) => (
                    <tr key={entry.id}>
                      <td>{entry.title}</td>
                      <td><Badge tone={entry.type === 'grant' ? 'success' : entry.type === 'settle' ? 'neutral' : 'info'}>{entry.type === 'grant' ? 'شارژ' : entry.type === 'settle' ? 'مصرف' : entry.type === 'reserve' ? 'رزرو' : 'بازگشت'}</Badge></td>
                      <td className="mono-cell">{entry.date}</td>
                      <td className={entry.amount > 0 ? 'amount-positive' : 'amount-negative'}>{entry.amount > 0 ? '+' : ''}{entry.amount.toLocaleString('fa-IR')}</td>
                    </tr>
                  ))}
                  {ledger.length === 0 ? (
                    <tr><td colSpan={4} className="muted">هنوز تراکنشی ثبت نشده است.</td></tr>
                  ) : null}
                </tbody>
              </table>
            </div>
          </Card>
        </div>
        <div className="dashboard-side">
          <Card>
            <CardHeader title="فاکتورها" />
            <div className="invoice-list">
              {invoices.map((invoice) => (
                <div className="invoice-row" key={invoice.id}>
                  <div>
                    <strong>{invoice.title}</strong>
                    <span>{invoice.number} · {invoice.date}</span>
                  </div>
                  <div className="invoice-amount">
                    <strong>{invoice.amount}</strong>
                    <Badge tone={invoice.rawStatus === 'paid' ? 'success' : invoice.rawStatus === 'open' ? 'warning' : 'danger'}>{invoice.status}</Badge>
                  </div>
                  {invoice.rawStatus === 'open' ? (
                    <div className="invoice-actions">
                      {wallet?.zarinpal_available ? (
                        <button className="icon-btn" aria-label="پرداخت" disabled={busyId === invoice.id} onClick={() => void pay(invoice.id)}>
                          <CreditCard size={16} />
                        </button>
                      ) : null}
                      <button className="icon-btn" aria-label="اطلاعات واریز" onClick={() => void showInstructions(invoice.id)}>
                        <CreditCard size={16} />
                      </button>
                      <button className="icon-btn" aria-label="ارسال رسید" onClick={() => fileInputs.current[invoice.id]?.click()}>
                        <Download size={16} />
                      </button>
                      <input
                        ref={(node) => { fileInputs.current[invoice.id] = node }}
                        type="file"
                        accept="image/jpeg,image/png,image/webp,application/pdf"
                        hidden
                        onChange={(event) => {
                          const file = event.target.files?.[0]
                          if (file) {
                            const amount = Number(invoice.amount.replace(/[^\d]/g, ''))
                            void uploadReceipt(invoice.id, file, amount)
                          }
                        }}
                      />
                    </div>
                  ) : null}
                </div>
              ))}
              {invoices.length === 0 ? <p className="muted small">فاکتوری وجود ندارد.</p> : null}
            </div>
          </Card>
          <Card className="info-card">
            <Sparkles size={18} />
            <div>
              <strong>اعتبار چطور مصرف می‌شود؟</strong>
              <p className="muted small">قبل از هر اجرا برآورد می‌بینید؛ بعد از اجرا هزینهٔ واقعی تسویه و مازاد آزاد می‌شود.</p>
            </div>
          </Card>
          <Link to="/app/approvals" className="inline-link">مشاهدهٔ تأییدها <ArrowLeft size={14} /></Link>
        </div>
      </div>
    </div>
  )
}
