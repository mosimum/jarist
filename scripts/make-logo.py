from pathlib import Path
from PIL import Image

src = Path(r"C:\Users\mostafa\Desktop\Jarist\logo\Taller Ring Symbol on Dark Background.png")
out_dir = Path(r"C:\Users\mostafa\Desktop\Jarist\phase1-demo\public\logo")
out_dir.mkdir(parents=True, exist_ok=True)

image = Image.open(src).convert("RGBA")
width, height = image.size
background = image.getpixel((6, 6))[:3]
pixels = image.load()

min_x, min_y, max_x, max_y = width, height, 0, 0
for y in range(height):
    for x in range(width):
        red, green, blue, _ = pixels[x, y]
        distance = max(
            abs(red - background[0]),
            abs(green - background[1]),
            abs(blue - background[2]),
        )
        if distance < 12:
            alpha = 0
        elif distance > 54:
            alpha = 255
        else:
            alpha = int((distance - 12) / 42 * 255)
        pixels[x, y] = (red, green, blue, alpha)
        if alpha > 20:
            min_x = min(min_x, x)
            min_y = min(min_y, y)
            max_x = max(max_x, x)
            max_y = max(max_y, y)

padding = 22
box = (
    max(0, min_x - padding),
    max(0, min_y - padding),
    min(width, max_x + padding),
    min(height, max_y + padding),
)
cropped = image.crop(box)
side = max(cropped.size)
canvas = Image.new("RGBA", (side, side), (0, 0, 0, 0))
canvas.paste(
    cropped,
    ((side - cropped.width) // 2, (side - cropped.height) // 2),
    cropped,
)
canvas = canvas.resize((256, 256), Image.LANCZOS)
canvas.save(out_dir / "jarist-symbol.png")
canvas.resize((64, 64), Image.LANCZOS).save(out_dir / "jarist-symbol-64.png")
print("saved", out_dir / "jarist-symbol.png", canvas.size)
