import { useEffect, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import {
  ArrowLeft,
  Brush,
  Chart21,
  CloseCircle,
  Code1,
  DocumentText,
  Headphone,
  Instagram,
  MagicStar,
  Shop,
  Speedometer,
  VideoPlay,
} from 'iconsax-react'
import gsap from 'gsap'
import './home.css'

interface HubNode {
  key: string
  label: string
  to: string
  icon: typeof Brush
  position: string
}

const nodes: HubNode[] = [
  { key: 'branding', label: 'برندینگ', to: '/branding', icon: Brush, position: 'top' },
  { key: 'web', label: 'طراحی سایت', to: '/web-design', icon: Code1, position: 'right-top' },
  { key: 'care', label: 'پشتیبانی', to: '/care', icon: Headphone, position: 'right-middle' },
  { key: 'shop', label: 'مدیریت فروشگاه', to: '/optimization', icon: Shop, position: 'right-bottom' },
  { key: 'marketing', label: 'مارکتینگ', to: '/marketing', icon: Chart21, position: 'bottom' },
  { key: 'optimize', label: 'بهینه سازی سایت', to: '/optimization', icon: Speedometer, position: 'left-top' },
  { key: 'content', label: 'تولید محتوا', to: '/content', icon: DocumentText, position: 'left-middle' },
  { key: 'social', label: 'سوشیال مدیا', to: '/marketing', icon: Instagram, position: 'left-bottom' },
]

const stats = [
  { value: '۹+', label: 'مشتریان فعال' },
  { value: '۳۴', label: 'ابزار متصل به AI' },
]

const promises = ['شارژ اکانت', 'ثبت پروژه', 'استفاده از دستیار اختصاصی']

const providers = [
  { name: 'OpenAI', logo: '/logos/ai/openai.svg' },
  { name: 'Anthropic', logo: '/logos/ai/anthropic.svg' },
  { name: 'Google Gemini', logo: '/logos/ai/gemini.svg' },
  { name: 'Meta', logo: '/logos/ai/meta.svg' },
  { name: 'DeepSeek', logo: '/logos/ai/deepseek.svg' },
  { name: 'Mistral', logo: '/logos/ai/mistral.svg' },
  { name: 'xAI', logo: '/logos/ai/xai.svg' },
  { name: 'Qwen', logo: '/logos/ai/qwen.svg' },
  { name: 'Groq', logo: '/logos/ai/groq.svg' },
  { name: 'NVIDIA', logo: '/logos/ai/nvidia.svg' },
  { name: 'Stability AI', logo: '/logos/ai/stability.svg' },
  { name: 'Perplexity', logo: '/logos/ai/perplexity.svg' },
]

const routes = [
  'M320 245 V140',
  'M320 395 V500',
  'M245 285 H212 Q178 285 178 251 V158 Q178 124 144 124 H108',
  'M245 320 H108',
  'M245 355 H212 Q178 355 178 389 V512 Q178 546 144 546 H108',
  'M395 285 H428 Q462 285 462 251 V158 Q462 124 496 124 H532',
  'M395 320 H532',
  'M395 355 H428 Q462 355 462 389 V512 Q462 546 496 546 H532',
]

function HubLines() {
  const svgRef = useRef<SVGSVGElement>(null)

  useEffect(() => {
    const svg = svgRef.current
    if (!svg) return
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return

    const flows = Array.from(svg.querySelectorAll<SVGPathElement>('.home-hub-flow'))
    const tweens = flows.map((path, index) =>
      gsap.fromTo(
        path,
        { strokeDashoffset: 0 },
        {
          strokeDashoffset: -100,
          duration: 3.4 + (index % 4) * 0.3,
          ease: 'none',
          repeat: -1,
          delay: index * 0.18,
        },
      ),
    )

    return () => {
      tweens.forEach((tween) => tween.kill())
    }
  }, [])

  return (
    <svg ref={svgRef} className="home-hub-lines" viewBox="0 0 640 640" aria-hidden="true">
      <defs>
        <linearGradient id="home-hub-stroke" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%" stopColor="var(--brand)" stopOpacity="0.9" />
          <stop offset="60%" stopColor="var(--brand)" stopOpacity="0.6" />
          <stop offset="100%" stopColor="var(--brand)" stopOpacity="0.35" />
        </linearGradient>
      </defs>

      {routes.map((d) => (
        <g key={d}>
          <path className="home-hub-dots" d={d} />
          <path className="home-hub-flow" d={d} pathLength={100} />
        </g>
      ))}

      {[
        [245, 285],
        [245, 320],
        [245, 355],
        [395, 285],
        [395, 320],
        [395, 355],
        [320, 245],
        [320, 395],
      ].map(([x, y]) => (
        <circle key={String(x) + '-' + String(y)} className="home-hub-joint" cx={x} cy={y} r="2.8" />
      ))}
    </svg>
  )
}

function HubDiagram() {
  return (
    <div className="home-visual">
      <div className="home-hub" aria-label="هاب جاریست و ابزارهای متصل">
        <HubLines />

        <div className="home-hub-center">
          <span className="home-hub-glow" />
          <img src="/logo/jarist-symbol.png" alt="جاریست" />
          <strong>جاریست</strong>
          <small>Agent OS</small>
        </div>

        {nodes.map((node) => (
          <Link key={node.key} to={node.to} className={`home-node home-node-${node.position}`}>
            <span className="home-node-icon">
              <node.icon size={24} variant="Broken" />
            </span>
            <span className="home-node-label">{node.label}</span>
          </Link>
        ))}
      </div>
    </div>
  )
}

function ProviderBelt() {
  const belt = [...providers, ...providers]

  return (
    <div className="home-belt" aria-label="مدل‌های هوش مصنوعی پیشرو">
      <div className="home-belt-track">
        {belt.map((provider, index) => (
          <span
            className="home-belt-item"
            key={`${provider.name}-${index}`}
            title={provider.name}
            aria-hidden={index >= providers.length}
          >
            <span
              className="home-belt-logo"
              role="img"
              aria-label={provider.name}
              style={{
                WebkitMaskImage: `url(${provider.logo})`,
                maskImage: `url(${provider.logo})`,
              }}
            />
          </span>
        ))}
      </div>
    </div>
  )
}

export function Landing() {
  const [videoOpen, setVideoOpen] = useState(false)

  useEffect(() => {
    if (!videoOpen) return

    const onKey = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setVideoOpen(false)
    }

    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [videoOpen])

  return (
    <>
      <section className="home-hero">
        <div className="home-grid container">
          <div className="home-copy">
            <span className="home-badge">
              <MagicStar size={15} variant="Broken" />
              دستیار شخصی شما برای رشد کسب و کار
            </span>

            <h1>استودیو هوشمند جاریست</h1>
            <h2>اینجا کارها هوشمندانه در جریان است.</h2>

            <div className="home-stats">
              {stats.map((stat) => (
                <div className="home-stat" key={stat.label}>
                  <strong>{stat.value}</strong>
                  <span>{stat.label}</span>
                </div>
              ))}
            </div>

            <div className="home-actions">
              <Link to="/pricing" className="btn btn-primary btn-lg home-cta">
                ثبت اولین پروژه
                <ArrowLeft size={16} variant="Broken" />
              </Link>

              <button
                type="button"
                className="btn btn-secondary btn-lg home-video-btn"
                onClick={() => setVideoOpen(true)}
              >
                <VideoPlay size={17} variant="Broken" />
                ویدئو معرفی
              </button>
            </div>

            <ul className="home-promises">
              {promises.map((promise) => (
                <li key={promise}>{promise}</li>
              ))}
            </ul>
          </div>

          <HubDiagram />
        </div>

        <div className="home-connected">
          <span className="home-connected-eyebrow">متصل به دنیای واقعی</span>
          <p>داده از هر جا می‌آید؛ تصمیم در جاریست گرفته می‌شود.</p>
        </div>

        <ProviderBelt />
      </section>

      {videoOpen && (
        <div
          className="home-video-modal"
          role="dialog"
          aria-modal="true"
          aria-label="ویدئو معرفی جاریست"
          onClick={() => setVideoOpen(false)}
        >
          <div className="home-video-box" onClick={(event) => event.stopPropagation()}>
            <button
              type="button"
              className="home-video-close"
              aria-label="بستن ویدئو"
              onClick={() => setVideoOpen(false)}
            >
              <CloseCircle size={22} variant="Broken" />
            </button>
            <video
              src="/video/jarist-demo.mp4"
              poster="/video/jarist-demo-poster.jpg"
              controls
              autoPlay
              playsInline
            />
          </div>
        </div>
      )}
    </>
  )
}
