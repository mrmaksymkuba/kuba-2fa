#!/usr/bin/env python3
"""Builds the WordPress.org asset set from one square logo file.

Usage:
    python tools/make-assets.py assets-src/logo.png

Produces, next to the logo:
    icon-128x128.png, icon-256x256.png
    banner-772x250.png, banner-1544x500.png

The banner uses the logo's own background colour, so a logo on a solid
field (like the current blue one) needs no manual colour picking.
"""

import os
import sys

from PIL import Image, ImageDraw, ImageFont

FONT_CANDIDATES = [
    r"C:\Windows\Fonts\segoeuib.ttf",
    r"C:\Windows\Fonts\segoeui.ttf",
    r"C:\Windows\Fonts\arialbd.ttf",
    "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf",
]


def load_font(size):
    for path in FONT_CANDIDATES:
        if os.path.exists(path):
            try:
                return ImageFont.truetype(path, size)
            except OSError:
                continue
    return ImageFont.load_default()


def corner_colour(image):
    rgb = image.convert("RGB")
    width, height = rgb.size
    samples = [rgb.getpixel((2, 2)), rgb.getpixel((width - 3, 2)), rgb.getpixel((2, height - 3))]
    return tuple(sum(channel) // len(samples) for channel in zip(*samples))


def make_icons(logo, out_dir, base):
    for size in (256, 128):
        icon = logo.copy()
        icon.thumbnail((size, size), Image.LANCZOS)
        canvas = Image.new("RGBA", (size, size), (0, 0, 0, 0))
        canvas.paste(icon, ((size - icon.width) // 2, (size - icon.height) // 2), icon)
        canvas.save(os.path.join(out_dir, "icon-%dx%d.png" % (size, size)))
        print("icon-%dx%d.png" % (size, size))


def make_banner(logo, out_dir, base, width, height):
    background = corner_colour(logo)
    canvas = Image.new("RGB", (width, height), background)
    draw = ImageDraw.Draw(canvas)

    pad = int(height * 0.12)
    logo_height = height - pad * 2
    mark = logo.copy()
    mark.thumbnail((logo_height, logo_height), Image.LANCZOS)
    canvas.paste(mark, (pad, (height - mark.height) // 2), mark)

    text_x = pad * 2 + mark.width
    title_font = load_font(int(height * 0.20))
    sub_font = load_font(int(height * 0.085))

    title = "SecondSeal"
    subtitle = "TOTP  ·  Email OTP  ·  Static OTP"

    draw.text((text_x, int(height * 0.30)), title, font=title_font, fill=(255, 255, 255))
    draw.text((text_x, int(height * 0.56)), subtitle, font=sub_font, fill=(214, 228, 245))

    name = "banner-%dx%d.png" % (width, height)
    canvas.save(os.path.join(out_dir, name))
    print(name)


def main():
    if len(sys.argv) < 2:
        print(__doc__)
        return 1

    source = sys.argv[1]
    logo = Image.open(source).convert("RGBA")
    out_dir = os.path.dirname(os.path.abspath(source))
    base = os.path.splitext(os.path.basename(source))[0]

    make_icons(logo, out_dir, base)
    make_banner(logo, out_dir, base, 772, 250)
    make_banner(logo, out_dir, base, 1544, 500)
    return 0


if __name__ == "__main__":
    sys.exit(main())
