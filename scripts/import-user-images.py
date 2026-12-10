"""Nạp ảnh thật của PM từ database/user_images.zip → WebP chuẩn hóa → gắn vào WooCommerce.

Chạy 1 lệnh (từ C:\\GreenSink_Web3D):
    python scripts\\import-user-images.py            # giải nén + chuẩn hóa + chạy seed.php --images
    python scripts\\import-user-images.py --no-seed  # chỉ tạo WebP, không đụng CSDL
    python scripts\\import-user-images.py --selftest # tự kiểm (zip giả, thư mục tạm)

Zip gồm 5 thư mục bon-cau/ lavabo/ sen-voi/ phu-kien/ showroom/ (được phép bọc trong 1 thư mục gốc).
Ảnh đọc thẳng từ zip vào bộ nhớ (không ghi đường dẫn do zip quy định ra đĩa → chặn zip-slip);
bản gốc lưu lại với tên đã làm sạch vào database/seed/images/raw/<nhom>/.
"""
from __future__ import annotations

import argparse
import io
import re
import shutil
import subprocess
import sys
import tempfile
import warnings
import zipfile
from pathlib import Path, PurePosixPath

from PIL import Image, ImageOps, ImageStat

ROOT = Path(__file__).resolve().parent.parent
GROUPS = ("bon-cau", "lavabo", "sen-voi", "phu-kien")
FOLDERS = GROUPS + ("showroom",)
EXTS = {".jpg", ".jpeg", ".png", ".webp", ".avif"}
PRODUCT_SIZE, PRODUCT_MAX = 1000, 60 * 1024
SHOW_SIZE, SHOW_MAX = (1280, 720), 95 * 1024
MAX_ENTRY = 60 * 1024 * 1024      # 60 MB / ảnh sau giải nén
MAX_TOTAL = 1024 * 1024 * 1024    # 1 GB toàn bộ
MAX_FILES = 500
Image.MAX_IMAGE_PIXELS = 80_000_000
warnings.simplefilter("error", Image.DecompressionBombWarning)


def natural(s: str):
    return [int(t) if t.isdigit() else t.lower() for t in re.split(r"(\d+)", s)]


def collect(zf: zipfile.ZipFile) -> dict[str, list[zipfile.ZipInfo]]:
    """Lọc entry hợp lệ theo 5 thư mục; bỏ qua (và báo) mọi thứ đáng ngờ."""
    out: dict[str, list[zipfile.ZipInfo]] = {f: [] for f in FOLDERS}
    infos = [i for i in zf.infolist() if not i.is_dir()]
    if len(infos) > MAX_FILES:
        raise SystemExit(f"Zip có {len(infos)} tệp (> {MAX_FILES}), dừng.")
    total = 0
    for info in infos:
        name = info.filename.replace("\\", "/")
        p = PurePosixPath(name)
        if p.is_absolute() or ".." in p.parts or ":" in name or (info.external_attr >> 16) & 0o170000 == 0o120000:
            print(f"  ! bỏ qua entry nguy hiểm: {name}")
            continue
        parts = [x for x in p.parts if x not in ("", ".")]
        if any(x.startswith(("__MACOSX", ".")) for x in parts):
            continue
        folder = next((x.lower() for x in parts[:-1] if x.lower() in FOLDERS), None)
        if not folder or p.suffix.lower() not in EXTS:
            print(f"  - bỏ qua (ngoài 5 thư mục / sai định dạng): {name}")
            continue
        if info.file_size > MAX_ENTRY:
            print(f"  ! bỏ qua ảnh quá lớn ({info.file_size >> 20} MB): {name}")
            continue
        total += info.file_size
        if total > MAX_TOTAL:
            raise SystemExit("Tổng dung lượng giải nén vượt 1 GB, dừng.")
        out[folder].append(info)
    for f in out:
        out[f].sort(key=lambda i: natural(i.filename))
    return out


def open_image(data: bytes) -> Image.Image:
    im = Image.open(io.BytesIO(data))
    im.load()
    im = ImageOps.exif_transpose(im)
    if im.mode in ("RGBA", "LA", "P"):
        im = im.convert("RGBA")
        bg = Image.new("RGBA", im.size, (255, 255, 255, 255))
        im = Image.alpha_composite(bg, im)
    return im.convert("RGB")


def edge_color(im: Image.Image) -> tuple[int, int, int]:
    """Màu viền nếu viền gần như đồng màu (nền studio), ngược lại trắng #FFFFFF."""
    w, h = im.size
    b = max(2, min(w, h) // 50)
    strips = [im.crop((0, 0, w, b)), im.crop((0, h - b, w, h)), im.crop((0, 0, b, h)), im.crop((w - b, 0, w, h))]
    stats = [ImageStat.Stat(s) for s in strips]
    mean = [sum(s.mean[c] for s in stats) / 4 for c in range(3)]
    spread = max(max(s.stddev) for s in stats)
    drift = max(abs(s.mean[c] - mean[c]) for s in stats for c in range(3))
    return tuple(round(v) for v in mean) if spread < 8 and drift < 10 else (255, 255, 255)


def save_webp(im: Image.Image, limit: int) -> bytes:
    """Chất lượng cao nhất còn ≤ limit (tìm nhị phân q 20–92)."""
    def enc(q: int) -> bytes:
        buf = io.BytesIO()
        im.save(buf, "WEBP", quality=q, method=6)
        return buf.getvalue()
    lo, hi, best = 20, 92, None
    while lo <= hi:
        mid = (lo + hi) // 2
        data = enc(mid)
        if len(data) <= limit:
            best, lo = data, mid + 1
        else:
            hi = mid - 1
    if best is None:
        best = enc(5)
        if len(best) > limit:
            raise ValueError(f"không nén được xuống {limit >> 10} KB")
    return best


def product(im: Image.Image, data: bytes = b"") -> bytes:
    """Contain (không cắt cạnh) + chừa lề 5%, căn giữa trên khung vuông 1000 nền trắng/đồng màu viền.
    Ảnh đã chuẩn sẵn (WebP 1000×1000, ≤ 60 KB) giữ nguyên byte: không thu nhỏ/nén lại → không mờ."""
    if data[:4] == b"RIFF" and data[8:12] == b"WEBP" and im.size == (PRODUCT_SIZE, PRODUCT_SIZE) and len(data) <= PRODUCT_MAX:
        return data
    inner = round(PRODUCT_SIZE * 0.9)
    fit = ImageOps.contain(im, (inner, inner), Image.Resampling.LANCZOS)
    canvas = Image.new("RGB", (PRODUCT_SIZE, PRODUCT_SIZE), edge_color(im))
    canvas.paste(fit, ((PRODUCT_SIZE - fit.width) // 2, (PRODUCT_SIZE - fit.height) // 2))
    return save_webp(canvas, PRODUCT_MAX)


def showroom(im: Image.Image) -> bytes:
    return save_webp(ImageOps.fit(im, SHOW_SIZE, Image.Resampling.LANCZOS, centering=(0.5, 0.5)), SHOW_MAX)


def safe_name(name: str) -> str:
    stem = re.sub(r"[^a-z0-9]+", "-", PurePosixPath(name).stem.lower()).strip("-")[:60] or "anh"
    return stem + PurePosixPath(name).suffix.lower()


def run(zip_path: Path, real: Path, raw: Path) -> dict[str, int]:
    if not zip_path.is_file():
        raise SystemExit(f"Không thấy {zip_path}. Chép user_images.zip vào database/ rồi chạy lại.")
    if not zipfile.is_zipfile(zip_path):
        raise SystemExit(f"{zip_path} không phải tệp zip hợp lệ.")
    counts: dict[str, int] = {}
    with zipfile.ZipFile(zip_path) as zf:
        entries = collect(zf)
        for folder in FOLDERS:
            items = entries[folder]
            counts[folder] = 0
            if not items:
                print(f"  * {folder}/: không có ảnh, giữ nguyên ảnh hiện tại")
                continue
            raw_dir = raw / folder
            raw_dir.mkdir(parents=True, exist_ok=True)
            out_dir = real / folder
            if folder in GROUPS:
                if out_dir.exists():
                    shutil.rmtree(out_dir)  # chỉ chứa WebP do chính script này sinh
                out_dir.mkdir(parents=True)
            for info in items:
                data = zf.read(info)
                if len(data) > MAX_ENTRY:
                    print(f"  ! bỏ qua (kích thước thật vượt giới hạn): {info.filename}")
                    continue
                try:
                    im = open_image(data)
                except Exception as e:  # ảnh hỏng / bomb / định dạng giả
                    print(f"  ! bỏ qua ảnh không đọc được {info.filename}: {e}")
                    continue
                (raw_dir / safe_name(info.filename)).write_bytes(data)
                if folder == "showroom":
                    if counts[folder]:
                        continue  # 1 ảnh showroom (ảnh đầu tiên theo tên)
                    (real / "showroom.webp").write_bytes(showroom(im))
                else:
                    (out_dir / f"{folder}-{counts[folder] + 1:02d}.webp").write_bytes(product(im, data))
                counts[folder] += 1
            print(f"  ✓ {folder}/: {counts[folder]} ảnh")
    if counts.get("showroom"):
        note_credits(real / "CREDITS.md")
    return counts


def note_credits(credits: Path) -> None:
    """showroom.webp vừa được thay bằng ảnh của PM → bỏ dòng ghi công ảnh cũ, ghi chú nguồn mới."""
    if not credits.is_file():
        return
    lines = [l for l in credits.read_text(encoding="utf-8").splitlines() if not l.startswith("| showroom.webp")]
    note = "Ảnh trong các thư mục bon-cau/, lavabo/, sen-voi/, phu-kien/ và showroom.webp: ảnh thật do PM/nhóm cung cấp (database/user_images.zip)."
    if note not in lines:
        lines += ["", note]
    credits.write_text("\n".join(lines) + "\n", encoding="utf-8")


def seed() -> None:
    php = Path(r"C:\xampp\php\php.exe")
    cmd = [str(php) if php.is_file() else "php", str(ROOT / "scripts" / "seed.php"), "--images"]
    print("→ " + " ".join(cmd))
    subprocess.run(cmd, check=True, cwd=ROOT)


def selftest() -> None:
    """Zip giả đủ 5 thư mục + entry zip-slip + tệp rác → kiểm giới hạn dung lượng/kích thước."""
    import random
    with tempfile.TemporaryDirectory() as td:
        t = Path(td)
        zp = t / "user_images.zip"
        rnd = random.Random(9)

        def photo(w: int, h: int, mode: str = "RGB") -> Image.Image:
            im = Image.effect_noise((w, h), 60).convert(mode)  # nhiễu = trường hợp nén khó nhất
            for _ in range(30):
                x, y = rnd.randrange(w), rnd.randrange(h)
                im.paste((rnd.randrange(255), 90, 40) if mode == "RGB" else (200, 90, 40, 255), (x, y, min(w, x + 200), min(h, y + 120)))
            return im

        def enc(im: Image.Image, fmt: str) -> bytes:
            b = io.BytesIO()
            im.save(b, fmt)
            return b.getvalue()

        with zipfile.ZipFile(zp, "w") as z:
            z.writestr("user_images/bon-cau/IMG_2.JPG", enc(photo(3000, 2000), "JPEG"))
            z.writestr("user_images/bon-cau/IMG_10.png", enc(photo(800, 1400, "RGBA"), "PNG"))
            z.writestr("user_images/lavabo/a.webp", enc(photo(1600, 1200), "WEBP"))
            z.writestr("user_images/sen-voi/b.avif", enc(photo(1200, 1600), "AVIF"))
            z.writestr("user_images/phu-kien/c.jpeg", enc(Image.new("RGB", (900, 600), (240, 240, 238)), "JPEG"))
            ready = enc(Image.new("RGB", (1000, 1000), (255, 255, 255)), "WEBP")
            z.writestr("user_images/phu-kien/d.webp", ready)
            z.writestr("user_images/showroom/Showroom 1.jpg", enc(photo(4000, 3000), "JPEG"))
            z.writestr("../evil/bon-cau/x.jpg", b"x")
            z.writestr("user_images/bon-cau/readme.txt", b"x")
            z.writestr("user_images/lavabo/broken.jpg", b"not an image")
        real, raw = t / "real", t / "raw"
        c = run(zp, real, raw)
        assert c == {"bon-cau": 2, "lavabo": 1, "sen-voi": 1, "phu-kien": 2, "showroom": 1}, c
        assert (real / "phu-kien" / "phu-kien-02.webp").read_bytes() == ready  # ảnh chuẩn sẵn: giữ nguyên byte
        # thứ tự tự nhiên: IMG_2 trước IMG_10
        assert (raw / "bon-cau" / "img-2.jpg").is_file()
        def px(f: Path) -> int:
            with Image.open(f) as im:
                return im.convert("RGB").getpixel((2, 2))[0]

        for f in real.rglob("*.webp"):
            with Image.open(f) as im:
                size = im.size
            if f.name == "showroom.webp":
                assert size == SHOW_SIZE and f.stat().st_size <= SHOW_MAX, (f, size, f.stat().st_size)
            else:
                assert size == (1000, 1000) and f.stat().st_size <= PRODUCT_MAX, (f, size, f.stat().st_size)
        # nền đồng màu viền được giữ, ảnh nhiễu → nền trắng
        assert px(real / "phu-kien" / "phu-kien-01.webp") in range(234, 246)
        assert px(real / "bon-cau" / "bon-cau-01.webp") >= 250
        assert not (t / "evil").exists() and not any(raw.rglob("*evil*"))
    print("selftest OK")


def main() -> None:
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--zip", type=Path, default=ROOT / "database" / "user_images.zip")
    ap.add_argument("--no-seed", action="store_true", help="không chạy seed.php --images")
    ap.add_argument("--selftest", action="store_true")
    a = ap.parse_args()
    if a.selftest:
        return selftest()
    imgs = ROOT / "database" / "seed" / "images"
    print(f"Nạp ảnh từ {a.zip}")
    counts = run(a.zip, imgs / "real", imgs / "raw")
    if not any(counts.values()):
        raise SystemExit("Không có ảnh hợp lệ nào trong zip.")
    if not a.no_seed:
        seed()
    print("Xong:", counts)


if __name__ == "__main__":
    sys.stdout.reconfigure(encoding="utf-8")
    main()
