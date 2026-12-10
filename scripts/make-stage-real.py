"""Đợt 5 – bộ ảnh thật tách nền trong suốt cho Sân khấu 3D trang chủ.

    python scripts\\make-stage-real.py            # tạo assets/stage-real/*.webp + contact sheet kiểm mắt
    python scripts\\make-stage-real.py --selftest # tự kiểm thuật toán trên ảnh giả

Nền trắng chỉ được khử khi NỐI LIỀN với biên ảnh (flood-fill từ 4 cạnh) → mảng trắng bên trong thân sứ
không bao giờ bị đục lỗ. Mép: alpha mềm theo độ "trắng" trong dải 2 px + khử viền trắng (un-matte).
"""
from __future__ import annotations

import io
import sys
from pathlib import Path

import numpy as np
from PIL import Image
from scipy import ndimage

ROOT = Path(__file__).resolve().parent.parent
SRC = ROOT / "database/seed/images/real"
OUT = ROOT / "src/themes/greensink-child/assets/stage-real"
MAX_BYTES = 65 * 1024
BG_MIN = 254        # nền ảnh gốc là trắng tinh 255; sứ sáng nhất ~246 → ngưỡng chặt chống "rò" vào nắp sứ
EDGE_LO = 200       # trong dải mép: min kênh ≤ EDGE_LO → đặc hoàn toàn

# tên ra: (ảnh nguồn, cạnh dài px, giữ 'largest' = bỏ remote/món rời | 'all', nhìn xuyên)
# nhìn xuyên = True cho món chrome có lỗ rỗng (vòng khăn, khe giá khăn): mảng trắng tinh khép kín ≥ 400 px cũng là nền.
# Sứ để False: mảng trắng khép kín trong thân sứ luôn giữ đặc.
JOBS = {
    "bon-cau-hero": ("bon-cau/bon-cau-01.webp", 900, "largest"),
    "lavabo-a": ("by-sku/GS-LV110.webp", 820, "largest"),  # Đợt 6: ảnh thật mới đúng mã GS-LV110 (chậu tròn)
    "sen-voi-a": ("by-sku/GS-SV100.webp", 900, "largest", True),  # Đợt 7: ảnh sen cây mới đủ củ ổn nhiệt + thanh trượt khớp sen-cay.glb
    "phu-kien-a": ("phu-kien/phu-kien-01.webp", 820, "largest", True),
    "phu-kien-ring": ("phu-kien/phu-kien-03.webp", 420, "largest", True),
    "phu-kien-giay": ("phu-kien/phu-kien-02.webp", 420, "largest"),
    "phu-kien-moc": ("phu-kien/phu-kien-06.webp", 360, "largest"),
    "phu-kien-bo": ("phu-kien/phu-kien-07.webp", 560, "all", True),
}


def cutout(img: Image.Image, keep: str = "largest", see_through: bool = False) -> Image.Image:
    rgb = np.asarray(img.convert("RGB")).astype(np.float32)
    mn, mx = rgb.min(2), rgb.max(2)
    whiteish = (mn >= BG_MIN) & (mx - mn <= 2)

    # 1) Flood-fill từ biên: chỉ vùng trắng chạm cạnh ảnh mới là nền.
    lab, _ = ndimage.label(whiteish)
    border = np.unique(np.concatenate([lab[0], lab[-1], lab[:, 0], lab[:, -1]]))
    bg = np.isin(lab, border[border > 0])
    if see_through:
        sizes = ndimage.sum(whiteish, lab, range(1, lab.max() + 1))
        bg |= np.isin(lab, 1 + np.flatnonzero(sizes >= 400))
    # Quầng nhiễu nén (249–253) bám quanh vật thể: cho nền "loang" thêm tối đa 4 px vào vùng gần trắng
    # (geodesic dilation) → hết gai mép mà không ăn sâu vào sứ (sứ sáng nhất ~246 nằm ngoài ngưỡng 249).
    loose = (mn >= 249) & (mx - mn <= 4)
    bg = ndimage.binary_dilation(bg, iterations=4, mask=loose | bg)

    # 2) Tiền cảnh: lấp lỗ kín (lòng bồn trắng không chạm biên vẫn đặc), bỏ đốm/món rời.
    fg = ~bg
    flab, n = ndimage.label(fg)
    if n:
        sizes = ndimage.sum(fg, flab, range(1, n + 1))
        floor = sizes.max() * (0.5 if keep == "largest" else 0.004)
        fg = np.isin(flab, 1 + np.flatnonzero(sizes >= floor))
    if not see_through:
        fg = ndimage.binary_fill_holes(fg)

    # 3) Alpha: làm mượt đường bao (Gaussian σ1 + ngưỡng mềm → khử gai/đốm nhiễu nén, chống răng cưa),
    #    rồi trong dải mép nhân thêm độ "tối" của pixel để mép sứ sáng hòa dần vào nền.
    shape = np.clip((ndimage.gaussian_filter(fg.astype(np.float32), 1.0) - 0.25) / 0.5, 0.0, 1.0)
    band = ndimage.binary_dilation(~fg, iterations=2)
    soft = np.clip((255.0 - mn) / (255.0 - EDGE_LO), 0.35, 1.0)
    alpha = np.where(fg, np.where(band, shape * soft, shape), 0.0)  # ngoài fg = nền trắng → luôn 0 (không viền trắng)

    # 4) Un-matte: tách phần trắng nền đã trộn vào màu mép → không viền trắng khi đặt lên nền xám.
    a = alpha[..., None]
    col = np.where(a > 0.02, (rgb - (1.0 - a) * 255.0) / np.maximum(a, 0.02), 0.0)
    out = np.dstack([np.clip(col, 0, 255), alpha * 255.0]).round().astype(np.uint8)
    im = Image.fromarray(out, "RGBA")
    box = im.getchannel("A").point(lambda v: 255 if v > 8 else 0).getbbox()
    return im.crop(box) if box else im


def save_webp(im: Image.Image, path: Path) -> int:
    for q in (86, 80, 74, 68, 60, 52):
        buf = io.BytesIO()
        im.save(buf, "WEBP", quality=q, alpha_quality=90, method=6, exact=False)
        if buf.tell() <= MAX_BYTES:
            break
    path.write_bytes(buf.getvalue())
    return buf.tell()


def fit(im: Image.Image, side: int) -> Image.Image:
    im = im.copy()
    im.thumbnail((side, side), Image.Resampling.LANCZOS)
    return im


def sheet(paths: list[Path], dest: Path) -> None:
    """Kiểm mắt: mỗi ảnh đặt trên nền xám #9AA09D và nền tối để lộ lỗ / viền bẩn."""
    cell = 240
    s = Image.new("RGB", (cell * len(paths), cell * 2), "#9AA09D")
    s.paste("#1B1F1E", (0, cell, s.width, cell * 2))
    for i, p in enumerate(paths):
        im = fit(Image.open(p), cell - 16)
        for row in (0, 1):
            s.paste(im, (i * cell + (cell - im.width) // 2, row * cell + (cell - im.height) // 2), im)
    s.save(dest)


def main() -> None:
    OUT.mkdir(parents=True, exist_ok=True)
    made = []
    for name, (src, side, keep, *see) in JOBS.items():
        im = fit(cutout(Image.open(SRC / src), keep, bool(see and see[0])), side)
        n = save_webp(im, OUT / f"{name}.webp")
        made.append(OUT / f"{name}.webp")
        print(f"  {name}.webp  {im.width}×{im.height}  {n / 1024:.1f} KB")
    # Showroom (Peak): ảnh phòng tắm thật, không tách nền; bản desktop + mobile.
    room = Image.open(SRC / "showroom.webp").convert("RGB")
    for name, w in (("showroom-1280", 1280), ("showroom-760", 760)):
        im = room.resize((w, round(w * room.height / room.width)), Image.Resampling.LANCZOS)
        print(f"  {name}.webp  {im.width}×{im.height}  {save_webp(im, OUT / f'{name}.webp') / 1024:.1f} KB")
    sheet(made, ROOT / "tests/preview_batch5/stage-real-check.png")
    print("Contact sheet: tests/preview_batch5/stage-real-check.png")


def selftest() -> None:
    # Bồn giả: thân xám nhạt có lòng trắng tinh KHÔNG chạm biên + một "remote" rời nhỏ.
    a = np.full((200, 200, 3), 255, np.uint8)
    a[40:180, 40:160] = 225
    a[80:120, 70:130] = 255          # lòng trắng bên trong thân
    a[10:20, 170:190] = 120          # món rời nhỏ
    im = cutout(Image.fromarray(a), "largest")
    al = np.asarray(im.getchannel("A"))
    assert im.size == (120, 140), im.size                      # đã bỏ remote, cắt sát thân
    assert al[60, 50] == 255, "lòng trắng bên trong bị đục lỗ"  # (80-40, 70-40) → nằm trong lòng
    assert al[0, 0] > 0 and al[70, 60] == 255
    im2 = cutout(Image.fromarray(a), "all")
    assert im2.size[1] > 140, "chế độ all phải giữ món rời"
    b = np.full((200, 200, 3), 255, np.uint8)
    b[40:160, 40:160] = 140
    b[70:130, 70:130] = 255          # vòng khăn: lỗ giữa nhìn xuyên ra nền
    ring = np.asarray(cutout(Image.fromarray(b), "largest", True).getchannel("A"))
    assert ring[60, 60] == 0 and ring[10, 10] == 255, "lỗ vòng khăn phải trong suốt"
    print("selftest OK")


if __name__ == "__main__":
    selftest() if "--selftest" in sys.argv else main()
