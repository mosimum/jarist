import { useState } from 'react'
import { Download, Share, Smartphone, X } from 'lucide-react'
import { usePwaInstall } from '../hooks/usePwaInstall'
import { useNativeApp } from '../hooks/useNativeApp'

const DISMISS_KEY = 'jarist-pwa-install-dismissed'

export function PwaInstallPrompt() {
  const { canNativeInstall, isInstalled, isIos, install } = usePwaInstall()
  const { isMobile } = useNativeApp()
  const [dismissed, setDismissed] = useState(() => localStorage.getItem(DISMISS_KEY) === '1')
  const [showIos, setShowIos] = useState(false)
  const [showHint, setShowHint] = useState(false)

  if (isInstalled || dismissed || !isMobile) return null

  const dismiss = () => {
    localStorage.setItem(DISMISS_KEY, '1')
    setDismissed(true)
  }

  const handleInstall = async () => {
    if (canNativeInstall) {
      const ok = await install()
      if (ok) dismiss()
    } else if (isIos) {
      setShowIos(true)
    } else {
      setShowHint(true)
    }
  }

  return (
    <div className="j-pwa-banner" role="region" aria-label="نصب اپلیکیشن">
      <span className="j-pwa-icon"><Smartphone size={18} /></span>
      <div className="j-pwa-copy">
        <strong>جاریست را روی گوشی نصب کن</strong>
        {showIos ? (
          <span><Share size={12} /> Safari → Share → Add to Home Screen</span>
        ) : showHint ? (
          <span>منوی مرورگر ⋮ → «نصب اپ» یا «افزودن به صفحه اصلی»</span>
        ) : (
          <span>سریع‌تر، تمام‌صفحه و بدون نوار مرورگر.</span>
        )}
      </div>
      <button type="button" className="j-pwa-install" onClick={handleInstall}>
        {canNativeInstall ? <><Download size={14} /> نصب</> : 'راهنما'}
      </button>
      <button type="button" className="j-pwa-close" onClick={dismiss} aria-label="بستن">
        <X size={14} />
      </button>
    </div>
  )
}
