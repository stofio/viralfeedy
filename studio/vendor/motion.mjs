// Extracts of b1-ui-kit.mjs and b-code-motion-kit.mjs. See LICENSE and NOTICE.
import {createCanvas} from '@napi-rs/canvas';
export function springPop(t0, dur = 0.42, finalAngle = 0, startAngle = -0.08, startScale = 0.58) {
  const tMid = +(t0 + dur * 0.68).toFixed(3);
  const tEnd = +(t0 + dur).toFixed(3);
  return [
    { t: t0, alpha: 0, scaleX: startScale, scaleY: startScale, angle: startAngle },
    { t: tMid, alpha: 1, scaleX: 1.07, scaleY: 1.07, angle: +(finalAngle + (finalAngle >= 0 ? 0.02 : -0.02)).toFixed(3) },
    { t: tEnd, alpha: 1, scaleX: 1, scaleY: 1, angle: finalAngle },
  ];
}

export function fitBottom(dims, centerX, bottomY = 566, maxH = 402, maxW = 350) {
  const scale = Math.min(maxH / dims.h, maxW / dims.w);
  const w = Math.round(dims.w * scale);
  const h = Math.round(dims.h * scale);
  return { x: Math.round(centerX - w / 2), y: Math.round(bottomY - h), w, h };
}

export const clamp = (x, a = 0, b = 1) => Math.max(a, Math.min(b, x));
export const lerp = (a, b, t) => a + (b - a) * t;

export const EASE = {
  linear: t => t,
  inCubic: t => t * t * t,
  outCubic: t => 1 - (1 - t) ** 3,
  inOutCubic: t => (t < 0.5 ? 4 * t * t * t : 1 - (-2 * t + 2) ** 3 / 2),
  outBack: t => 1 + 2.5 * (t - 1) ** 3 + 1.5 * (t - 1) ** 2,
  outElastic: t => (t === 0 || t === 1 ? t : 2 ** (-10 * t) * Math.sin((t * 10 - 0.75) * ((2 * Math.PI) / 3)) + 1),
  smooth: t => t * t * (3 - 2 * t),
};

export function seg(t, t0, t1, easeName = 'outCubic') {
  if (t <= t0) return 0;
  if (t >= t1) return 1;
  return (EASE[easeName] || EASE.outCubic)((t - t0) / Math.max(1e-6, t1 - t0));
}

export function kf(t, keys) {
  if (t <= keys[0][0]) return keys[0][1];
  for (let i = 1; i < keys.length; i++) {
    if (t <= keys[i][0]) {
      const [t0, v0] = keys[i - 1];
      const [t1, v1, easeName = 'inOutCubic'] = keys[i];
      return lerp(v0, v1, seg(t, t0, t1, easeName));
    }
  }
  return keys[keys.length - 1][1];
}

export function createWarmPaperGrain(width = 1280, height = 720, seed = 2026) {
  const grainCanvas = createCanvas(width, height);
  const gctx = grainCanvas.getContext('2d');
  const img = gctx.createImageData(width, height);
  let s = seed >>> 0;
  for (let i = 0; i < img.data.length; i += 4) {
    s = (s * 1664525 + 1013904223) >>> 0;
    const v = (s & 15) - 8;
    img.data[i] = 182 + v;
    img.data[i + 1] = 174 + v;
    img.data[i + 2] = 156 + v;
    img.data[i + 3] = 8;
  }
  gctx.putImageData(img, 0, 0);
  return grainCanvas;
}

export function drawCheckmark(ctx, x, y, size = 24, p = 1, color = '#6E8F6A') {
  if (p <= 0.01) return;
  ctx.save();
  ctx.strokeStyle = color; ctx.lineWidth = 3.4; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
  ctx.beginPath();
  const p1 = clamp(p * 2.2);
  ctx.moveTo(x, y);
  ctx.lineTo(lerp(x, x + size * 0.36, p1), lerp(y, y + size * 0.38, p1));
  if (p > 0.45) {
    const p2 = clamp((p - 0.45) / 0.55);
    ctx.lineTo(lerp(x + size * 0.36, x + size, p2), lerp(y + size * 0.38, y - size * 0.48, p2));
  }
  ctx.stroke();
  ctx.restore();
}

export function drawStar(ctx, cx, cy, rOuter = 11, rInner = 5, color = '#D8A24A') {
  ctx.save();
  ctx.fillStyle = color; ctx.strokeStyle = '#2B2622'; ctx.lineWidth = 1.6;
  ctx.beginPath();
  for (let i = 0; i < 10; i++) {
    const r = i % 2 === 0 ? rOuter : rInner;
    const a = -Math.PI / 2 + (i * Math.PI) / 5;
    const px = cx + Math.cos(a) * r, py = cy + Math.sin(a) * r;
    if (i === 0) ctx.moveTo(px, py); else ctx.lineTo(px, py);
  }
  ctx.closePath();
  ctx.fill(); ctx.stroke();
  ctx.restore();
}

// Authentic B2 minimalist round-white-head dot-eye single-line stickman (walking, pointing, or resting)
export function drawB2Stickman(ctx, {
  x, footY, scale = 1, gaze = 1, smile = false, frown = false, blink = false, tiltHead = 0,
  walkPhase = 0, walkAmp = 0,
  leftElbow = [-20, -110], leftHand = [-30, -82],
  rightElbow = [22, -112], rightHand = [36, -92],
  ink = '#2B2622', white = '#FAF8F2',
}) {
  ctx.save();
  ctx.translate(x, footY);
  ctx.scale(scale, scale);

  const hipY = -82, shY = -156, neckY = -168, headY = -198;
  ctx.fillStyle = 'rgba(40, 32, 24, 0.10)';
  ctx.beginPath(); ctx.ellipse(0, 3, 28, 6, 0, 0, Math.PI * 2); ctx.fill();

  ctx.strokeStyle = ink; ctx.lineWidth = 2; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
  for (const side of [-1, 1]) {
    const ph = walkPhase + (side === 1 ? 0 : Math.PI);
    const stride = Math.sin(ph) * 18 * walkAmp;
    const lift = Math.max(0, -Math.cos(ph)) * 9 * walkAmp;
    const fx = side * (17 * (1 - walkAmp * 0.35)) + stride;
    const fy = -lift;
    const kx = fx * 0.52 + gaze * 3 * walkAmp;
    const ky = (hipY + fy) * 0.5 - lift * 0.35;
    ctx.beginPath(); ctx.moveTo(0, hipY); ctx.lineTo(kx, ky); ctx.lineTo(fx, fy); ctx.stroke();
  }
  ctx.beginPath(); ctx.moveTo(0, hipY); ctx.lineTo(0, neckY); ctx.stroke();
  ctx.beginPath();
  ctx.moveTo(0, shY); ctx.lineTo(leftElbow[0], leftElbow[1]); ctx.lineTo(leftHand[0], leftHand[1]);
  ctx.moveTo(0, shY); ctx.lineTo(rightElbow[0], rightElbow[1]); ctx.lineTo(rightHand[0], rightHand[1]);
  ctx.stroke();

  ctx.save();
  ctx.translate(0, headY);
  ctx.rotate(tiltHead);
  ctx.fillStyle = white;
  ctx.beginPath(); ctx.arc(0, 0, 29, 0, Math.PI * 2); ctx.fill(); ctx.stroke();
  const gx = gaze * 6;
  ctx.fillStyle = ink;
  if (blink) {
    ctx.lineWidth = 2.1;
    ctx.beginPath();
    ctx.moveTo(gx - 9, -4); ctx.lineTo(gx - 3, -4);
    ctx.moveTo(gx + 3, -4); ctx.lineTo(gx + 9, -4);
    ctx.stroke();
  } else {
    ctx.beginPath();
    ctx.ellipse(gx - 6, -4, 1.9, 2.8, 0, 0, Math.PI * 2);
    ctx.moveTo(gx + 7.9, -4);
    ctx.ellipse(gx + 6, -4, 1.9, 2.8, 0, 0, Math.PI * 2);
    ctx.fill();
  }
  ctx.lineWidth = 2.2;
  ctx.beginPath();
  if (smile) ctx.arc(gx + 1, 5, 6.5, 0.2, Math.PI - 0.2);
  else if (frown) ctx.arc(gx + 1, 13, 6.0, Math.PI + 0.25, -0.25);
  else { ctx.moveTo(gx - 4.5, 8); ctx.lineTo(gx + 5.5, 8); }
  ctx.stroke();
  ctx.restore();
  ctx.restore();
}

// Register bundled OFL fonts cleanly (preferring native Chalkboard.ttc on macOS for B1/B2, falling back to ComicNeue-Bold on Windows/Linux)
