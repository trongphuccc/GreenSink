# Mô hình 3D thật (.glb) – Đợt 7 (Tinh gọn 6 tệp sạch cho 9 SKU chuẩn)

Tải về cục bộ, **0 CDN lúc chạy web**, không nén Draco (không cần bộ giải nén). Tất cả **CC0 1.0 (Public Domain)** – được dùng thương mại,
không bắt buộc ghi công; vẫn ghi nguồn để truy vết. Mỗi tệp có ghi nguồn trong trường `asset.copyright` của glTF.
Cắt node thừa (mảng tường, khung âm tường, tủ, vòi rời) bằng `scripts/prune-glb.py` – giữ nguyên byte lưới + texture gốc.

| Tệp | Mã `_gs_model` (9 SKU bật 3D) | Nguồn (CC0) | Đã bỏ | KB |
|---|---|---|---|---|
| `bon-cau.glb` | `bon-cau` (`GS-BC101`, `GS-BC512`, `GS-BC618`), `bon-cau-hai-khoi` (`GS-BC310`) | [Innerscene – Close-coupled WC with seat](https://www.innerscene.com/tools/library/3d-parts/close-coupled-wc-with-seat-d83cd74a) | ống cấp nước | 320 |
| `bon-cau-treo-tuong.glb` | `bon-cau-treo-tuong` (`GS-BC205`) | [Innerscene – Wall-hung WC with concealed cistern frame](https://www.innerscene.com/tools/library/3d-parts/wall-hung-wc-with-concealed-cistern-frame-and-flush-plate-3bf059f0) | két âm, khung, mặt nút xả | 286 |
| `lavabo.glb` | `lavabo-tron` (`GS-LV110`) | [Innerscene – Countertop vanity with round vessel basin](https://www.innerscene.com/tools/library/3d-parts/countertop-vanity-with-round-vessel-basin-on-a-timber-top-67ae8f26) | tủ, ngăn kéo, mặt gỗ, vòi rời `Tall mixer tap` | 101 |
| `sen-cay.glb` | `sen-cay` (`GS-SV100`) | [Innerscene – Thermostatic shower set with rail, hand shower and rain head](https://www.innerscene.com/tools/library/3d-parts/thermostatic-shower-set-with-rail-hand-shower-and-rain-head--e7d9be9b) | mảng tường | 232 |
| `voi-lavabo-cao.glb` | `voi-lavabo-cao` (`GS-SV315`) | [Innerscene – Tall basin mixer for vessel basins](https://www.innerscene.com/tools/library/3d-parts/tall-basin-mixer-for-vessel-basins-chrome-22df362c) | – | 108 |
| `voi-bep.glb` | `voi-bep` (`GS-SV505`) | [Innerscene – High-arch pull-down spray kitchen mixer](https://www.innerscene.com/tools/library/3d-parts/high-arch-pull-down-spray-kitchen-mixer-chrome-40ed5589) | – | 141 |

**17 SKU tắt tab 3D (hiển thị ảnh thật kèm phóng to lightbox + thông số kỹ thuật, không dùng mô hình lệch dáng):**
`GS-BC420`, `GS-BC701`, `GS-LV220`, `GS-LV305`, `GS-LV430`, `GS-LV512`, `GS-LV618`, `GS-SV210`, `GS-SV420`, `GS-SV612`, `GS-SV708`,
`GS-PK100`, `GS-PK210`, `GS-PK305`, `GS-PK410`, `GS-PK512`, `GS-PK620`.

Đã loại bỏ 6 tệp `.glb` không đạt chuẩn khớp hình ảnh (tiết kiệm > 2,1 MB): `pk-lo-giay.glb`, `voi-lavabo.glb`, `lavabo-ban-am.glb`, `lavabo-treo-tuong.glb`, `lavabo-chan-dung.glb`, `lavabo-tu.glb`.
