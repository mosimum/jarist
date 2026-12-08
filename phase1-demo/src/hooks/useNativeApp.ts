import { useEffect, useState } from 'react'

function detectStandalone() {
  return (
    window.matchMedia('(display-mode: standalone)').matches ||
    window.matchMedia('(display-mode: fullscreen)').matches ||
    (window.navigator as Navigator & { standalone?: boolean }).standalone === true
  )
}

function detectMobile() {
  return window.matchMedia('(max-width: 900px), (hover: none) and (pointer: coarse)').matches
}

export function useNativeApp() {
  const [isStandalone, setIsStandalone] = useState(detectStandalone)
  const [isMobile, setIsMobile] = useState(detectMobile)

  useEffect(() => {
    const root = document.documentElement
    const apply = () => {
      const standalone = detectStandalone()
      setIsStandalone(standalone)
      setIsMobile(detectMobile())
      root.classList.toggle('app-native', detectMobile() || standalone)
      root.classList.toggle('pwa-standalone', standalone)
      root.classList.toggle('in-browser', !standalone)
    }
    apply()
    const modes = ['standalone', 'fullscreen'] as const
    const mqs = modes.map((mode) => window.matchMedia(`(display-mode: ${mode})`))
    mqs.forEach((mq) => mq.addEventListener('change', apply))
    window.addEventListener('resize', apply)
    window.addEventListener('appinstalled', apply)
    return () => {
      mqs.forEach((mq) => mq.removeEventListener('change', apply))
      window.removeEventListener('resize', apply)
      window.removeEventListener('appinstalled', apply)
    }
  }, [])

  return { isStandalone, isMobile, isInBrowser: !isStandalone }
}
