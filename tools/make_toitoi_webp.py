"""指定された素材フォルダから、森で表示する toitoi の WebP を作る。"""

import argparse
from pathlib import Path

from PIL import Image, ImageDraw, ImageSequence


IDLE_CROP = (43, 7, 246, 259)
# 吹き出しの下端が葉に接しているので、境目に沿って透過させる。
# 低い姿勢が2コマあり、ほかのコマは高い姿勢の画像が上下に動く。
LOW_BUBBLE = (
    (159, 45), (319, 45), (319, 129), (209, 129),
    (208, 115), (206, 114), (190, 111), (187, 109),
    (177, 103), (169, 98), (163, 92), (159, 80),
)
HIGH_BUBBLE = (
    (159, 7), (319, 7), (319, 96), (205, 96),
    (205, 82), (195, 80), (187, 79), (184, 76),
    (175, 71), (170, 66), (162, 61), (159, 51),
)


def crop_idle(frame, index):
    alpha = frame.getchannel("A")
    if index in (0, 6):
        outline = LOW_BUBBLE
    else:
        offset = alpha.getbbox()[1] - 10
        outline = [(x, y + offset) for x, y in HIGH_BUBBLE]
    ImageDraw.Draw(alpha).polygon(outline, fill=0)
    frame.putalpha(alpha)
    return frame.crop(IDLE_CROP)


def convert(source, destination, size, crop=None):
    frames = []
    durations = []
    with Image.open(source) as animation:
        if animation.size != size or animation.n_frames != 12:
            raise ValueError(f"想定した寸法・コマ数と異なります。{source.name}")
        for index, image in enumerate(ImageSequence.Iterator(animation)):
            frame = image.convert("RGBA")
            if crop is not None:
                frame = crop(frame, index)
            frame.thumbnail((192, 192), Image.Resampling.LANCZOS)
            frames.append(frame)
            durations.append(round(image.info["duration"]))

    frames[0].save(
        destination, format="WEBP", save_all=True, append_images=frames[1:],
        duration=durations, loop=0, quality=86, method=6,
    )


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("source", type=Path, help="02.png と main.png があるフォルダ")
    args = parser.parse_args()
    destination = Path(__file__).resolve().parents[1] / "img"
    convert(args.source / "02.png", destination / "toitoi_idle.webp", (320, 270), crop_idle)
    convert(args.source / "main.png", destination / "toitoi_arigato.webp", (240, 240))


if __name__ == "__main__":
    main()
