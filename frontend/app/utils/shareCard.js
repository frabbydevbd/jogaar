/**
 * Client-side share-card renderer for the "Download Image" studio (see
 * components/ui/ShareCardStudio.vue). Draws a 1080×1080 card onto a
 * <canvas> so the viewer can pick a theme, add their own photo and name,
 * and see the result update instantly — and so Bangla text renders with
 * real conjuncts/vowel signs, which the backend's GD renderer (still used
 * for og:image link previews) cannot do.
 *
 * Pure drawing — no Vue, no network. The photo, if any, is an
 * HTMLImageElement built from a local file: it never leaves the device.
 */

export const CARD_SIZE = 1080

export const SHARE_CARD_FONT_STACK = '"Plus Jakarta Sans", "Noto Sans Bengali", system-ui, sans-serif'

// Each theme: background gradient, text colours, an accent, and the
// translucent "surface" used for pills/stat tiles. `swatch` is what the
// picker shows (background + accent wedge).
export const SHARE_CARD_THEMES = {
  jogaar: {
    bg: ['#0E3A52', '#134E6C', '#1D6E8C'],
    text: '#FFFFFF',
    muted: 'rgba(255,255,255,0.74)',
    accent: '#5AC4D4',
    onAccent: '#0B2F42',
    surface: 'rgba(255,255,255,0.08)',
    border: 'rgba(255,255,255,0.16)',
    glow: 'rgba(90,196,212,0.30)',
  },
  cream: {
    bg: ['#F8F2E8', '#F3EADA', '#EFE3CF'],
    text: '#1E3A2C',
    muted: '#5D6A61',
    accent: '#1F8A5B',
    onAccent: '#FFFFFF',
    surface: 'rgba(255,255,255,0.72)',
    border: 'rgba(30,58,44,0.10)',
    glow: 'rgba(31,138,91,0.16)',
  },
  navy: {
    bg: ['#11173A', '#171F4A', '#222C63'],
    text: '#FFFFFF',
    muted: 'rgba(255,255,255,0.72)',
    accent: '#7C9BFF',
    onAccent: '#0E1433',
    surface: 'rgba(255,255,255,0.07)',
    border: 'rgba(255,255,255,0.15)',
    glow: 'rgba(124,155,255,0.30)',
  },
  peach: {
    bg: ['#FFF4EF', '#FFE9E0', '#FFDCCD'],
    text: '#3B1F17',
    muted: '#7A5A50',
    accent: '#EF5B34',
    onAccent: '#FFFFFF',
    surface: 'rgba(255,255,255,0.72)',
    border: 'rgba(59,31,23,0.10)',
    glow: 'rgba(239,91,52,0.18)',
  },
  sky: {
    bg: ['#F0F7FF', '#E2EEFF', '#D3E5FF'],
    text: '#0F2A4A',
    muted: '#4C6585',
    accent: '#1C7CE0',
    onAccent: '#FFFFFF',
    surface: 'rgba(255,255,255,0.75)',
    border: 'rgba(15,42,74,0.10)',
    glow: 'rgba(28,124,224,0.18)',
  },
  night: {
    bg: ['#111111', '#171717', '#1F1F1F'],
    text: '#F5F5F5',
    muted: 'rgba(245,245,245,0.66)',
    accent: '#2FD08F',
    onAccent: '#08281B',
    surface: 'rgba(255,255,255,0.06)',
    border: 'rgba(255,255,255,0.13)',
    glow: 'rgba(47,208,143,0.22)',
  },
}

const PAD = 80

/** Just the site's base URL for the card's link pill, e.g. "jogaar.bd". */
export function shareLinkLabel(url) {
  try {
    return new URL(url).host.replace(/^www\./, '')
  } catch {
    return ''
  }
}

function font(weight, size) {
  return `${weight} ${size}px ${SHARE_CARD_FONT_STACK}`
}

function roundRect(ctx, x, y, w, h, r) {
  ctx.beginPath()
  ctx.roundRect(x, y, w, h, r)
}

/**
 * Greedy word wrap. Words longer than a line are broken by character.
 * Returns at most `maxLines`; the last kept line gets an ellipsis when
 * text was cut.
 */
function wrap(ctx, text, maxWidth, maxLines) {
  const words = String(text || '').trim().split(/\s+/).filter(Boolean)
  const lines = []
  let current = ''
  let cut = false

  const push = (line) => {
    if (lines.length < maxLines) lines.push(line)
    else cut = true
  }

  for (const word of words) {
    const candidate = current ? `${current} ${word}` : word
    if (ctx.measureText(candidate).width <= maxWidth) {
      current = candidate
      continue
    }
    if (current) push(current)
    if (ctx.measureText(word).width <= maxWidth) {
      current = word
      continue
    }
    // A single over-long word: break it by character.
    let piece = ''
    for (const ch of Array.from(word)) {
      if (ctx.measureText(piece + ch).width > maxWidth && piece) {
        push(piece)
        piece = ch
      } else {
        piece += ch
      }
    }
    current = piece
  }
  if (current) push(current)

  if (cut && lines.length) {
    let last = lines[lines.length - 1]
    while (last && ctx.measureText(`${last}…`).width > maxWidth) last = Array.from(last).slice(0, -1).join('')
    lines[lines.length - 1] = `${last.trimEnd()}…`
  }
  return lines
}

function drawBackground(ctx, theme) {
  const g = ctx.createLinearGradient(0, 0, CARD_SIZE, CARD_SIZE)
  g.addColorStop(0, theme.bg[0])
  g.addColorStop(0.55, theme.bg[1])
  g.addColorStop(1, theme.bg[2])
  ctx.fillStyle = g
  ctx.fillRect(0, 0, CARD_SIZE, CARD_SIZE)

  // Two soft accent glows + a thin ring — depth without a busy pattern.
  const glow = (x, y, r) => {
    const rg = ctx.createRadialGradient(x, y, 0, x, y, r)
    rg.addColorStop(0, theme.glow)
    rg.addColorStop(1, 'rgba(0,0,0,0)')
    ctx.fillStyle = rg
    ctx.fillRect(x - r, y - r, r * 2, r * 2)
  }
  glow(CARD_SIZE - 120, 140, 420)
  glow(80, CARD_SIZE - 60, 340)

  ctx.save()
  ctx.strokeStyle = theme.border
  ctx.lineWidth = 2
  ctx.beginPath()
  ctx.arc(CARD_SIZE - 40, 170, 230, 0, Math.PI * 2)
  ctx.stroke()
  ctx.beginPath()
  ctx.arc(CARD_SIZE - 40, 170, 150, 0, Math.PI * 2)
  ctx.stroke()
  ctx.restore()
}

/** The favicon's "j" mark, drawn at (x, y) with side `s`. */
function drawLogoMark(ctx, x, y, s, theme) {
  ctx.save()
  roundRect(ctx, x, y, s, s, s * 0.24)
  ctx.fillStyle = theme.accent
  ctx.fill()
  const k = s / 64
  ctx.strokeStyle = theme.onAccent
  ctx.lineWidth = 8 * k
  ctx.lineCap = 'round'
  ctx.beginPath()
  ctx.moveTo(x + 37 * k, y + 27 * k)
  ctx.lineTo(x + 37 * k, y + 40 * k)
  ctx.arc(x + 27.5 * k, y + 40 * k, 9.5 * k, 0, Math.PI, false)
  ctx.stroke()
  ctx.fillStyle = theme.onAccent
  ctx.beginPath()
  ctx.arc(x + 37 * k, y + 15.5 * k, 5 * k, 0, Math.PI * 2)
  ctx.fill()
  ctx.restore()
}

function drawHeader(ctx, theme, card) {
  const markSize = 60
  drawLogoMark(ctx, PAD, PAD, markSize, theme)

  ctx.fillStyle = theme.text
  ctx.font = font(800, 32)
  ctx.textBaseline = 'middle'
  const brand = card.brand || 'Jogaar Bangladesh'
  ctx.fillText(brand, PAD + markSize + 20, PAD + markSize / 2 + 1)
  const brandRight = PAD + markSize + 20 + ctx.measureText(brand).width

  if (card.eyebrow) {
    ctx.font = font(700, 23)
    // Never let a long eyebrow run into the brand name — ellipsize it.
    const maxLabel = CARD_SIZE - PAD - brandRight - 40 - 44
    const [label] = wrap(ctx, card.eyebrow.toUpperCase(), maxLabel, 1)
    const w = ctx.measureText(label).width + 44
    const h = 50
    const x = CARD_SIZE - PAD - w
    const y = PAD + (markSize - h) / 2
    roundRect(ctx, x, y, w, h, h / 2)
    ctx.fillStyle = theme.surface
    ctx.fill()
    ctx.strokeStyle = theme.border
    ctx.lineWidth = 2
    ctx.stroke()
    ctx.fillStyle = theme.accent
    ctx.beginPath()
    ctx.arc(x + 22, y + h / 2, 5, 0, Math.PI * 2)
    ctx.fill()
    ctx.fillStyle = theme.text
    ctx.fillText(label, x + 34, y + h / 2 + 1)
  }
  ctx.textBaseline = 'alphabetic'
}

function drawStats(ctx, theme, stats, top) {
  const gap = 18
  const n = stats.length
  const w = (CARD_SIZE - PAD * 2 - gap * (n - 1)) / n
  const h = 150
  stats.forEach((stat, i) => {
    const x = PAD + i * (w + gap)
    roundRect(ctx, x, top, w, h, 28)
    ctx.fillStyle = theme.surface
    ctx.fill()
    ctx.strokeStyle = theme.border
    ctx.lineWidth = 2
    ctx.stroke()

    ctx.fillStyle = theme.accent
    ctx.font = font(800, n > 3 ? 52 : 60)
    ctx.textBaseline = 'alphabetic'
    ctx.fillText(String(stat.value), x + 28, top + 78)
    ctx.fillStyle = theme.muted
    ctx.font = font(600, 24)
    if (n > 3) ctx.font = font(600, 21)
    const [line] = wrap(ctx, stat.label, w - 56, 1)
    ctx.fillText(line || '', x + 28, top + 118)
  })
  return h
}

function drawChips(ctx, theme, chips, top) {
  let x = PAD
  const h = 50
  ctx.font = font(700, 24)
  for (const chip of chips) {
    const w = ctx.measureText(chip).width + 40
    if (x + w > CARD_SIZE - PAD) break
    roundRect(ctx, x, top, w, h, 14)
    ctx.fillStyle = theme.surface
    ctx.fill()
    ctx.strokeStyle = theme.border
    ctx.lineWidth = 2
    ctx.stroke()
    ctx.fillStyle = theme.text
    ctx.textBaseline = 'middle'
    ctx.fillText(chip, x + 20, top + h / 2 + 1)
    x += w + 12
  }
  ctx.textBaseline = 'alphabetic'
  return h
}

function initials(name) {
  return String(name || '')
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((p) => Array.from(p)[0] || '')
    .join('')
    .toUpperCase()
}

function drawAvatar(ctx, theme, x, y, size, photo, name) {
  ctx.save()
  ctx.beginPath()
  ctx.arc(x + size / 2, y + size / 2, size / 2, 0, Math.PI * 2)
  ctx.closePath()
  if (photo) {
    ctx.clip()
    // Cover-crop the photo into the circle.
    const scale = Math.max(size / photo.naturalWidth, size / photo.naturalHeight)
    const w = photo.naturalWidth * scale
    const h = photo.naturalHeight * scale
    ctx.drawImage(photo, x + (size - w) / 2, y + (size - h) / 2, w, h)
  } else {
    ctx.fillStyle = theme.accent
    ctx.fill()
    ctx.fillStyle = theme.onAccent
    ctx.font = font(800, size * 0.38)
    ctx.textAlign = 'center'
    ctx.textBaseline = 'middle'
    ctx.fillText(initials(name), x + size / 2, y + size / 2 + 2)
  }
  ctx.restore()
  // Ring around the avatar.
  ctx.save()
  ctx.strokeStyle = theme.accent
  ctx.lineWidth = 4
  ctx.beginPath()
  ctx.arc(x + size / 2, y + size / 2, size / 2 + 5, 0, Math.PI * 2)
  ctx.stroke()
  ctx.restore()
}

function drawFooter(ctx, theme, card, { name, photo, labels }, top) {
  // Divider
  ctx.fillStyle = theme.border
  ctx.fillRect(PAD, top, CARD_SIZE - PAD * 2, 2)

  const rowTop = top + 34
  const rowH = 84
  const hasPerson = !!(name || photo)

  // Right: a small link pill with the site's base URL.
  ctx.font = font(700, 20)
  const link = card.linkLabel || ''
  let pillW = 0
  if (link) {
    const pillH = 44
    pillW = Math.min(ctx.measureText(link).width + 64, 360)
    const px = CARD_SIZE - PAD - pillW
    const py = rowTop + (rowH - pillH) / 2
    roundRect(ctx, px, py, pillW, pillH, pillH / 2)
    ctx.fillStyle = theme.accent
    ctx.fill()
    ctx.fillStyle = theme.onAccent
    ctx.textBaseline = 'middle'
    const [shown] = wrap(ctx, link, pillW - 64, 1)
    ctx.fillText(shown, px + 20, py + pillH / 2 + 1)
    ctx.font = font(800, 21)
    ctx.fillText('→', px + pillW - 36, py + pillH / 2 + 1)
  }

  // Left: the sharer (photo/name) or the card's call to action.
  const leftMax = CARD_SIZE - PAD * 2 - pillW - 30
  ctx.textBaseline = 'alphabetic'
  if (hasPerson) {
    const size = 76
    drawAvatar(ctx, theme, PAD + 5, rowTop + (rowH - size) / 2, size, photo, name)
    const tx = PAD + size + 34
    ctx.fillStyle = theme.muted
    ctx.font = font(600, 22)
    ctx.fillText(labels.sharedBy, tx, rowTop + 34)
    ctx.fillStyle = theme.text
    ctx.font = font(800, 32)
    const [shownName] = wrap(ctx, name || '—', leftMax - size - 34, 1)
    ctx.fillText(shownName, tx, rowTop + 72)
  } else if (card.cta) {
    ctx.fillStyle = theme.text
    ctx.font = font(800, 30)
    const lines = wrap(ctx, card.cta, leftMax, 2)
    const lh = 40
    const startY = rowTop + rowH / 2 - ((lines.length - 1) * lh) / 2 + 10
    lines.forEach((line, i) => ctx.fillText(line, PAD, startY + i * lh))
  }
}

/**
 * @param {HTMLCanvasElement} canvas
 * @param {{ eyebrow?: string, title: string, subtitle?: string, chips?: string[],
 *           stats?: {value: string|number, label: string}[], cta?: string,
 *           linkLabel?: string, brand?: string }} card
 * @param {{ theme?: string, name?: string, photo?: HTMLImageElement|null,
 *           labels: { sharedBy: string } }} options
 */
export function drawShareCard(canvas, card, options) {
  const theme = SHARE_CARD_THEMES[options.theme] || SHARE_CARD_THEMES.jogaar
  canvas.width = CARD_SIZE
  canvas.height = CARD_SIZE
  const ctx = canvas.getContext('2d')
  ctx.textAlign = 'left'

  drawBackground(ctx, theme)
  drawHeader(ctx, theme, card)

  // Bottom-up layout: footer, then stats, then chips; the headline block
  // gets whatever is left between the header and those.
  const footerTop = CARD_SIZE - PAD - 118
  const stats = (card.stats || []).slice(0, 4)
  const chips = (card.chips || []).filter(Boolean)

  let bottom = footerTop - 40
  let statsTop = null
  if (stats.length) {
    statsTop = bottom - 150
    bottom = statsTop - 34
  }
  let chipsTop = null
  if (chips.length) {
    chipsTop = bottom - 50
    bottom = chipsTop - 34
  }

  const textTop = PAD + 60 + 70
  const maxWidth = CARD_SIZE - PAD * 2
  const available = bottom - textTop

  const quoteH = 70

  // Fit the headline: shrink until headline + subtitle fit the space.
  let titleSize = 74
  let titleLines = []
  let subLines = []
  const subSize = 30
  const subLh = 44
  for (; titleSize >= 40; titleSize -= 2) {
    ctx.font = font(800, titleSize)
    titleLines = wrap(ctx, card.title, maxWidth, 5)
    const titleH = titleLines.length * titleSize * 1.24
    ctx.font = font(500, subSize)
    for (const maxSub of [3, 2, 1, 0]) {
      subLines = maxSub ? wrap(ctx, card.subtitle, maxWidth, maxSub) : []
      const total = quoteH + titleH + (subLines.length ? 22 + subLines.length * subLh : 0)
      if (total <= available) break
      subLines = null
    }
    if (subLines) break
  }
  if (!subLines) {
    subLines = []
    ctx.font = font(800, titleSize)
    const maxTitleLines = Math.max(1, Math.floor((available - quoteH) / (titleSize * 1.24)))
    titleLines = wrap(ctx, card.title, maxWidth, maxTitleLines)
  }

  // Centre the quote + headline + subtitle block in the space available,
  // so a short title doesn't leave one big gap above the stats.
  const blockH = quoteH + titleLines.length * titleSize * 1.24 + (subLines.length ? 22 + subLines.length * subLh : 0)
  const blockTop = textTop + Math.max(0, (available - blockH) / 2)

  // Big opening quote mark in the accent colour.
  ctx.fillStyle = theme.accent
  ctx.font = font(800, 120)
  ctx.textBaseline = 'alphabetic'
  ctx.fillText('“', PAD - 6, blockTop + 74)

  let y = blockTop + quoteH
  ctx.fillStyle = theme.text
  ctx.font = font(800, titleSize)
  for (const line of titleLines) {
    y += titleSize * 1.24
    ctx.fillText(line, PAD, y - titleSize * 0.26)
  }
  if (subLines.length) {
    y += 22
    ctx.fillStyle = theme.muted
    ctx.font = font(500, subSize)
    for (const line of subLines) {
      y += subLh
      ctx.fillText(line, PAD, y - 12)
    }
  }

  if (chipsTop !== null) drawChips(ctx, theme, chips, chipsTop)
  if (statsTop !== null) drawStats(ctx, theme, stats, statsTop)
  drawFooter(ctx, theme, card, options, footerTop)
}

/** Waits for the card fonts (Latin + Bangla, all weights used) to load. */
export async function loadShareCardFonts() {
  if (typeof document === 'undefined' || !document.fonts) return
  const specs = []
  for (const w of [500, 600, 700, 800]) {
    specs.push(`${w} 40px "Plus Jakarta Sans"`, `${w} 40px "Noto Sans Bengali"`)
  }
  try {
    await Promise.all(specs.map((s) => document.fonts.load(s, 'aআ')))
  } catch {
    // A font that fails to load just falls back — the card still draws.
  }
}
