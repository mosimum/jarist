"""Composite a logo onto a real mockup photo with perspective correction.

Usage:
  python mockup_compose.py --base base.jpg --logo logo.png --out out.png \
    --corners "x1,y1,x2,y2,x3,y3,x4,y4" [--opacity 100] [--blend multiply]

Corners are TL, TR, BR, BL in image pixels.
"""
import argparse
from pathlib import Path

import numpy as np
from PIL import Image, ImageChops, ImageFilter


def solve_homography(src, dst):
    """Return 3x3 H mapping src points -> dst points."""
    a = []
    b = []
    for (x, y), (u, v) in zip(src, dst):
        a.append([x, y, 1, 0, 0, 0, -u * x, -u * y])
        b.append(u)
        a.append([0, 0, 0, x, y, 1, -v * x, -v * y])
        b.append(v)
    A = np.array(a, dtype=np.float64)
    B = np.array(b, dtype=np.float64)
    h = np.linalg.solve(A, B)
    return np.array([[h[0], h[1], h[2]], [h[3], h[4], h[5]], [h[6], h[7], 1.0]])


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--base', required=True)
    parser.add_argument('--logo', required=True)
    parser.add_argument('--out', required=True)
    parser.add_argument('--corners', required=True)
    parser.add_argument('--opacity', type=int, default=100)
    parser.add_argument('--blend', default='normal')
    args = parser.parse_args()

    base = Image.open(args.base).convert('RGBA')
    logo = Image.open(args.logo).convert('RGBA')
    values = [float(v) for v in args.corners.split(',')]
    if len(values) != 8:
        raise SystemExit('corners must contain 8 numbers')

    tl = (values[0], values[1])
    tr = (values[2], values[3])
    br = (values[4], values[5])
    bl = (values[6], values[7])

    top = np.hypot(tr[0] - tl[0], tr[1] - tl[1])
    bottom = np.hypot(br[0] - bl[0], br[1] - bl[1])
    left = np.hypot(bl[0] - tl[0], bl[1] - tl[1])
    right = np.hypot(br[0] - tr[0], br[1] - tr[1])
    box_w = max(8, int(max(top, bottom)))
    box_h = max(8, int(max(left, right)))

    # Fit the logo inside the quad box while preserving aspect ratio.
    scale = min(box_w / logo.width, box_h / logo.height)
    new_w = max(1, int(logo.width * scale))
    new_h = max(1, int(logo.height * scale))
    fitted = Image.new('RGBA', (box_w, box_h), (0, 0, 0, 0))
    resized = logo.resize((new_w, new_h), Image.LANCZOS)
    fitted.paste(resized, ((box_w - new_w) // 2, (box_h - new_h) // 2), resized)

    # Homography: destination quad -> source rectangle (for Pillow PERSPECTIVE).
    src = [(0, 0), (box_w, 0), (box_w, box_h), (0, box_h)]
    dst = [tl, tr, br, bl]
    H = solve_homography(dst, src)
    H = H / H[2, 2]
    coeffs = (H[0, 0], H[0, 1], H[0, 2], H[1, 0], H[1, 1], H[1, 2], H[2, 0], H[2, 1])

    warped = fitted.transform(base.size, Image.PERSPECTIVE, coeffs, Image.BICUBIC)
    alpha = warped.getchannel('A').point(lambda p: int(p * max(0, min(100, args.opacity)) / 100))
    warped.putalpha(alpha)

    # Soft contact shadow for paper/objects.
    shadow_alpha = alpha.filter(ImageFilter.GaussianBlur(max(2, box_h // 60)))
    shadow = Image.new('RGBA', base.size, (0, 0, 0, 0))
    shadow.putalpha(shadow_alpha.point(lambda p: int(p * 0.28)))
    base = Image.alpha_composite(base, shadow)

    if args.blend == 'multiply':
        multiplied = ImageChops.multiply(base.convert('RGB'), warped.convert('RGB')).convert('RGBA')
        base = Image.composite(multiplied, base, alpha)
    else:
        base = Image.composite(warped, base, alpha)

    out = Path(args.out)
    out.parent.mkdir(parents=True, exist_ok=True)
    base.convert('RGB').save(out, 'PNG', optimize=True)


if __name__ == '__main__':
    main()
