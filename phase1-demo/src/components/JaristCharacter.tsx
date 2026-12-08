import { useId } from 'react'

export function JaristCharacter({
  size = 52,
  className = '',
}: {
  size?: number
  className?: string
}) {
  const rawId = useId()
  const id = rawId.replace(/:/g, '')
  const glowId = `char-glow-${id}`
  const bodyId = `char-body-${id}`

  return (
    <svg
      viewBox="0 0 72 72"
      width={size}
      height={size}
      className={`jarist-character-svg ${className}`}
      aria-hidden="true"
    >
      <defs>
        <radialGradient id={glowId} cx="50%" cy="45%" r="55%">
          <stop offset="0%" stopColor="#C7F464" stopOpacity="0.28" />
          <stop offset="100%" stopColor="#C7F464" stopOpacity="0" />
        </radialGradient>
        <linearGradient id={bodyId} x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stopColor="#1F2622" />
          <stop offset="100%" stopColor="#0B0F0D" />
        </linearGradient>
      </defs>

      <circle cx="36" cy="36" r="32" fill={`url(#${glowId})`} />
      <g className="jarist-agent-character">
        <path d="M18 55 Q36 63 54 55" stroke="#C7F464" strokeOpacity="0.22" strokeWidth="1.5" fill="none" strokeLinecap="round" />
        <rect x="15" y="20" width="42" height="35" rx="14" fill={`url(#${bodyId})`} stroke="#C7F464" strokeOpacity="0.48" strokeWidth="1.2" />
        <rect x="21" y="26" width="30" height="22" rx="9" fill="#0B0F0D" stroke="#A9B5A5" strokeOpacity="0.16" />
        <g className="jarist-agent-eyes">
          <g className="jarist-agent-eye">
            <rect x="27" y="31" width="6" height="9" rx="3" fill="#C7F464" />
          </g>
          <g className="jarist-agent-eye">
            <rect x="39" y="31" width="6" height="9" rx="3" fill="#C7F464" />
          </g>
          <g className="jarist-agent-pupils">
            <circle cx="30" cy="35.5" r="1.5" fill="#202522" />
            <circle cx="42" cy="35.5" r="1.5" fill="#202522" />
          </g>
        </g>
        <path d="M29 42 Q36 45 43 42" stroke="#C7F464" strokeOpacity="0.55" strokeWidth="1.2" fill="none" strokeLinecap="round" />
        <path d="M36 20 L36 12" stroke="#C7F464" strokeOpacity="0.55" strokeWidth="1.2" strokeLinecap="round" />
        <circle className="jarist-agent-antenna" cx="36" cy="10" r="2.4" fill="#C7F464" />
        <rect x="30" y="49" width="12" height="2.5" rx="1.25" fill="#C7F464" opacity="0.35" />
      </g>
    </svg>
  )
}
