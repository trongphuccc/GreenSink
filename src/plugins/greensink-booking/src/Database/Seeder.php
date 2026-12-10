<?php

namespace GreenSink\Booking\Database;

use GreenSink\Booking\Plugin;

defined('ABSPATH') || exit;

/**
 * Dữ liệu mẫu cho bản demo (D2).
 * GIẢ ĐỊNH: tên mẫu, mã SKU "GS-…", giá và tồn kho là SỐ LIỆU GIẢ LẬP phục vụ demo, KHÔNG phải báo giá
 * của hãng. Thương hiệu lấy theo danh sách PM cung cấp. Kích thước mm = Dài × Rộng × Cao (gốc WooCommerce).
 * Idempotent: chạy lại không nhân bản (kiểm tra theo SKU / slug).
 */
final class Seeder
{
    public const CATEGORIES = [
        'bon-cau'  => ['Bồn cầu', 'Sứ nguyên khối, men phủ chống bám, xả xoáy êm.'],
        'lavabo'   => ['Lavabo', 'Chậu rửa đặt bàn, âm bàn và treo tường trên mặt đá.'],
        'sen-voi'  => ['Sen vòi', 'Sen cây, vòi lavabo và củ sen nóng lạnh.'],
        'phu-kien' => ['Phụ kiện', 'Thanh vắt khăn, lô giấy, móc áo, kệ xà phòng cùng một ngôn ngữ thiết kế.'],
    ];

    public const BRANDS = ['toto' => 'TOTO', 'inax' => 'INAX', 'caesar' => 'Caesar', 'american-standard' => 'American Standard', 'viglacera' => 'Viglacera'];

    public const FINISHES = ['trang-chrome' => 'Trắng chrome', 'xam-da' => 'Xám đá', 'den-nham' => 'Đen nhám', 'chrome' => 'Chrome'];

    /**
     * sku, tên, nhóm, hãng, [Dài, Rộng, Cao] mm, model (`_gs_model`: hình khối 3D khớp ảnh thật, '' = ẩn tab 3D), kg, featured (sản phẩm tiêu biểu của chương),
     * price: số (SP đơn) hoặc [finish => [giá, tồn]] (SP biến thể); stock cho SP đơn; finish cho SP đơn.
     */
    private const PRODUCTS = [
        // Bồn cầu (7)
        ['sku' => 'GS-BC101', 'name' => 'Bồn cầu một khối TOTO GS-BC101', 'cat' => 'bon-cau', 'brand' => 'toto', 'dim' => [690, 370, 760], 'model' => 'bon-cau', 'kg' => 42, 'featured' => true,
         'price' => ['trang-chrome' => [8900000, 12], 'xam-da' => [9600000, 3], 'den-nham' => [10200000, 2]],
         'short' => 'Thân sứ liền khối, xả xoáy hai chế độ, nắp đóng êm.'],
        ['sku' => 'GS-BC205', 'name' => 'Bồn cầu treo tường INAX GS-BC205', 'cat' => 'bon-cau', 'brand' => 'inax', 'dim' => [540, 360, 350], 'model' => 'bon-cau-treo-tuong', 'kg' => 24,
         'price' => 7450000, 'stock' => 8, 'finish' => 'trang-chrome', 'short' => 'Thân treo, két âm tường, dễ vệ sinh sàn.'],
        ['sku' => 'GS-BC310', 'name' => 'Bồn cầu hai khối Caesar GS-BC310', 'cat' => 'bon-cau', 'brand' => 'caesar', 'dim' => [680, 380, 780], 'model' => 'bon-cau-hai-khoi', 'kg' => 36,
         'price' => 3290000, 'stock' => 20, 'finish' => 'trang-chrome', 'short' => 'Két rời, xả nhấn hai nút, phù hợp căn hộ.'],
        ['sku' => 'GS-BC420', 'name' => 'Bồn cầu thông minh American Standard GS-BC420', 'cat' => 'bon-cau', 'brand' => 'american-standard', 'dim' => [700, 410, 520], 'model' => '', 'kg' => 48,
         'price' => ['trang-chrome' => [24500000, 4], 'den-nham' => [26900000, 1]],
         'short' => 'Nắp rửa điện tử, sấy ấm, thân thấp không két.'],
        ['sku' => 'GS-BC512', 'name' => 'Bồn cầu một khối Viglacera GS-BC512', 'cat' => 'bon-cau', 'brand' => 'viglacera', 'dim' => [680, 360, 750], 'model' => 'bon-cau', 'kg' => 40,
         'price' => 4150000, 'stock' => 15, 'finish' => 'trang-chrome', 'short' => 'Một khối gọn, men sáng, xả thẳng mạnh.'],
        ['sku' => 'GS-BC618', 'name' => 'Bồn cầu nắp rửa cơ INAX GS-BC618', 'cat' => 'bon-cau', 'brand' => 'inax', 'dim' => [685, 370, 770], 'model' => 'bon-cau', 'kg' => 41,
         'price' => 5680000, 'stock' => 0, 'finish' => 'trang-chrome', 'short' => 'Nắp rửa cơ không dùng điện, vòi rửa tự làm sạch.'],
        ['sku' => 'GS-BC701', 'name' => 'Bồn cầu trẻ em Caesar GS-BC701', 'cat' => 'bon-cau', 'brand' => 'caesar', 'dim' => [520, 310, 520], 'model' => '', 'kg' => 22,
         'price' => 2450000, 'stock' => 3, 'finish' => 'trang-chrome', 'short' => 'Chiều cao thấp cho trường mầm non, gia đình có trẻ nhỏ.'],

        // Lavabo (6)
        ['sku' => 'GS-LV110', 'name' => 'Lavabo đặt bàn TOTO GS-LV110', 'cat' => 'lavabo', 'brand' => 'toto', 'dim' => [420, 420, 140], 'model' => 'lavabo-tron', 'kg' => 9, 'featured' => true,
         'price' => ['trang-chrome' => [6800000, 10], 'xam-da' => [7400000, 5], 'den-nham' => [7900000, 2]],
         'short' => 'Chậu tròn Ø420 mm thành mỏng, đặt trên mặt đá, kèm vòi gạt đơn.'],
        ['sku' => 'GS-LV220', 'name' => 'Lavabo âm bàn INAX GS-LV220', 'cat' => 'lavabo', 'brand' => 'inax', 'dim' => [560, 420, 190], 'model' => '', 'kg' => 8,
         'price' => 1950000, 'stock' => 18, 'finish' => 'trang-chrome', 'short' => 'Lắp âm dưới mặt đá, mép phẳng dễ lau.'],
        ['sku' => 'GS-LV305', 'name' => 'Lavabo treo tường Caesar GS-LV305', 'cat' => 'lavabo', 'brand' => 'caesar', 'dim' => [500, 420, 180], 'model' => '', 'kg' => 10,
         'price' => 1490000, 'stock' => 25, 'finish' => 'trang-chrome', 'short' => 'Treo tường gọn, có lỗ vòi sẵn.'],
        ['sku' => 'GS-LV430', 'name' => 'Lavabo liền tủ American Standard GS-LV430', 'cat' => 'lavabo', 'brand' => 'american-standard', 'dim' => [800, 480, 850], 'model' => '', 'kg' => 38,
         'price' => ['trang-chrome' => [12900000, 3], 'xam-da' => [13500000, 4]],
         'short' => 'Chậu liền mặt kèm tủ chống ẩm hai ngăn kéo.'],
        ['sku' => 'GS-LV512', 'name' => 'Lavabo chân đứng Viglacera GS-LV512', 'cat' => 'lavabo', 'brand' => 'viglacera', 'dim' => [550, 450, 830], 'model' => '', 'kg' => 19,
         'price' => 1850000, 'stock' => 9, 'finish' => 'trang-chrome', 'short' => 'Chân đứng che ống, lắp đặt nhanh.'],
        ['sku' => 'GS-LV618', 'name' => 'Lavabo bán âm TOTO GS-LV618', 'cat' => 'lavabo', 'brand' => 'toto', 'dim' => [520, 400, 200], 'model' => '', 'kg' => 9,
         'price' => 3250000, 'stock' => 6, 'finish' => 'trang-chrome', 'short' => 'Nửa chậu nhô khỏi mặt đá, hợp tủ nông.'],

        // Sen vòi (7)
        ['sku' => 'GS-SV100', 'name' => 'Bộ sen cây ổn nhiệt TOTO GS-SV100', 'cat' => 'sen-voi', 'brand' => 'toto', 'dim' => [300, 250, 1100], 'model' => 'sen-cay', 'kg' => 7, 'featured' => true,
         'price' => ['chrome' => [15900000, 7], 'den-nham' => [17400000, 3]],
         'short' => 'Bát sen Ø250 với 120 lỗ phun, sen tay và van ổn nhiệt.'],
        ['sku' => 'GS-SV210', 'name' => 'Vòi lavabo nóng lạnh INAX GS-SV210', 'cat' => 'sen-voi', 'brand' => 'inax', 'dim' => [170, 50, 300], 'model' => '', 'kg' => 1.6,
         'price' => ['chrome' => [2350000, 20], 'den-nham' => [2790000, 6]],
         'short' => 'Thân cao cho lavabo đặt bàn, tay gạt đơn.'],
        ['sku' => 'GS-SV315', 'name' => 'Vòi lavabo cổ cao Caesar GS-SV315', 'cat' => 'sen-voi', 'brand' => 'caesar', 'dim' => [160, 50, 290], 'model' => 'voi-lavabo-cao', 'kg' => 1.4,
         'price' => 1650000, 'stock' => 14, 'finish' => 'chrome', 'short' => 'Cổ vòi cao, lõi gốm bền.'],
        ['sku' => 'GS-SV420', 'name' => 'Sen tắm tay American Standard GS-SV420', 'cat' => 'sen-voi', 'brand' => 'american-standard', 'dim' => [250, 100, 60], 'model' => '', 'kg' => 0.5,
         'price' => 890000, 'stock' => 30, 'finish' => 'chrome', 'short' => 'Sen tay ba chế độ phun, dây inox 1,5 m.'],
        ['sku' => 'GS-SV505', 'name' => 'Vòi bếp rút dây Viglacera GS-SV505', 'cat' => 'sen-voi', 'brand' => 'viglacera', 'dim' => [220, 60, 420], 'model' => 'voi-bep', 'kg' => 1.9,
         'price' => 2150000, 'stock' => 2, 'finish' => 'chrome', 'short' => 'Đầu vòi rút dây, xoay 360°.'],
        ['sku' => 'GS-SV612', 'name' => 'Củ sen âm tường TOTO GS-SV612', 'cat' => 'sen-voi', 'brand' => 'toto', 'dim' => [80, 160, 160], 'model' => '', 'kg' => 1.8,
         'price' => 4900000, 'stock' => 5, 'finish' => 'chrome', 'short' => 'Van âm tường, mặt nạ vuông bo góc, núm xoay tròn.'],
        ['sku' => 'GS-SV708', 'name' => 'Vòi xịt vệ sinh INAX GS-SV708', 'cat' => 'sen-voi', 'brand' => 'inax', 'dim' => [200, 60, 50], 'model' => '', 'kg' => 0.4,
         'price' => 390000, 'stock' => 40, 'finish' => 'chrome', 'short' => 'Vòi xịt áp lực vừa, kèm giá treo.'],

        // Phụ kiện (6)
        ['sku' => 'GS-PK100', 'name' => 'Bộ phụ kiện phòng tắm 5 món Caesar GS-PK100', 'cat' => 'phu-kien', 'brand' => 'caesar', 'dim' => [600, 110, 600], 'model' => '', 'kg' => 4.2, 'featured' => true,
         'price' => ['chrome' => [3450000, 9], 'den-nham' => [3950000, 3]],
         'short' => 'Thanh vắt khăn, lô giấy, móc áo, kệ xà phòng và tấm ốp đồng bộ.'],
        ['sku' => 'GS-PK210', 'name' => 'Thanh vắt khăn đơn TOTO GS-PK210', 'cat' => 'phu-kien', 'brand' => 'toto', 'dim' => [600, 80, 40], 'model' => '', 'kg' => 0.9,
         'price' => ['chrome' => [1150000, 15], 'den-nham' => [1290000, 8]],
         'short' => 'Thanh đặc Ø16, chân đế âm vít.'],
        ['sku' => 'GS-PK305', 'name' => 'Lô giấy vệ sinh INAX GS-PK305', 'cat' => 'phu-kien', 'brand' => 'inax', 'dim' => [160, 90, 100], 'model' => '', 'kg' => 0.4,
         'price' => 450000, 'stock' => 25, 'finish' => 'chrome', 'short' => 'Có nắp che, thay giấy một tay.'],
        ['sku' => 'GS-PK410', 'name' => 'Móc áo tròn American Standard GS-PK410', 'cat' => 'phu-kien', 'brand' => 'american-standard', 'dim' => [60, 50, 70], 'model' => '', 'kg' => 0.2,
         'price' => 320000, 'stock' => 30, 'finish' => 'chrome', 'short' => 'Móc trụ tròn đúc liền, đầu đĩa chống tuột, chịu tải tốt.'],
        ['sku' => 'GS-PK512', 'name' => 'Kệ xà phòng Viglacera GS-PK512', 'cat' => 'phu-kien', 'brand' => 'viglacera', 'dim' => [110, 110, 45], 'model' => '', 'kg' => 0.3,
         'price' => 280000, 'stock' => 1, 'finish' => 'chrome', 'short' => 'Đĩa Ø110 thoát nước đáy.'],
        ['sku' => 'GS-PK620', 'name' => 'Gương phòng tắm viền đen Caesar GS-PK620', 'cat' => 'phu-kien', 'brand' => 'caesar', 'dim' => [600, 30, 800], 'model' => '', 'kg' => 6.5,
         'price' => 1890000, 'stock' => 6, 'finish' => 'den-nham', 'short' => 'Gương bỉ chống ẩm, viền nhôm sơn tĩnh điện.'],
    ];

    /** @return array{products:int, pages:int} */
    public static function run(): array
    {
        $brandTax  = self::attribute('thuong-hieu', 'Thương hiệu', self::BRANDS);
        $finishTax = self::attribute('hoan-thien', 'Hoàn thiện', self::FINISHES);

        $cats = [];
        foreach (self::CATEGORIES as $slug => [$name, $desc]) {
            $term = term_exists($slug, 'product_cat') ?: wp_insert_term($name, 'product_cat', ['slug' => $slug, 'description' => $desc]);
            $cats[$slug] = (int) $term['term_id'];
            update_term_meta($cats[$slug], '_gs_model', $slug);
        }

        $created = 0;
        foreach (self::PRODUCTS as $i => $row) {
            if ($id = wc_get_product_id_by_sku($row['sku'])) {
                self::sync($id, $row);
                continue;
            }
            $id = self::product($row, $i, $cats[$row['cat']], $brandTax, $finishTax);
            if ($id && !empty($row['featured'])) {
                update_term_meta($cats[$row['cat']], '_gs_featured_product', $id);
            }
            $created++;
        }

        return ['products' => $created, 'pages' => self::pages()];
    }

    private static function description(array $row): string
    {
        return sprintf(
            "%s\n\nKích thước tổng thể: %d × %d × %d mm (Dài × Rộng × Cao). Bảo hành và đổi trả theo chính sách GreenSink, theo quy định pháp luật hiện hành.\n\n<em>Sản phẩm mẫu phục vụ demo; giá và tồn kho là số liệu giả lập.</em>",
            $row['short'], ...$row['dim']
        );
    }

    /** SP đã có (CSDL cũ): đồng bộ mã 3D + tên/mô tả/kích thước theo bảng trên; giá, tồn, đơn hàng giữ nguyên. */
    private static function sync(int $id, array $row): void
    {
        update_post_meta($id, '_gs_model', $row['model']);
        delete_post_meta($id, '_gs_part'); // Đợt 3D: biến thể nằm trong mã _gs_model
        $p   = wc_get_product($id);
        $dim = array_map('strval', $row['dim']);
        if ($p && ($p->get_name() !== $row['name'] || $p->get_short_description() !== $row['short'] || [$p->get_length(), $p->get_width(), $p->get_height()] !== $dim)) {
            [$len, $wid, $hei] = $dim;
            $p->set_length($len);
            $p->set_width($wid);
            $p->set_height($hei);
            $p->set_name($row['name']);
            $p->set_short_description($row['short']);
            $p->set_description(self::description($row));
            $p->save();
        }
    }

    /** Thuộc tính toàn cục pa_{slug} + các term; trả về [attribute_id, taxonomy, term_ids by slug]. */
    private static function attribute(string $slug, string $label, array $terms): array
    {
        $id = wc_attribute_taxonomy_id_by_name($slug);
        if (!$id) {
            $id = wc_create_attribute(['name' => $label, 'slug' => $slug, 'type' => 'select', 'order_by' => 'menu_order', 'has_archives' => false]);
            if (is_wp_error($id)) {
                throw new \RuntimeException($id->get_error_message());
            }
        }
        $tax = wc_attribute_taxonomy_name($slug);
        if (!taxonomy_exists($tax)) {
            register_taxonomy($tax, ['product', 'product_variation'], ['hierarchical' => false, 'show_ui' => false, 'rewrite' => false]);
        }
        $ids = [];
        foreach ($terms as $termSlug => $name) {
            $t = term_exists($termSlug, $tax) ?: wp_insert_term($name, $tax, ['slug' => $termSlug]);
            $ids[$termSlug] = (int) $t['term_id'];
        }
        return ['id' => (int) $id, 'tax' => $tax, 'terms' => $ids];
    }

    private static function wcAttribute(array $a, array $termIds, bool $variation, int $pos): \WC_Product_Attribute
    {
        $attr = new \WC_Product_Attribute();
        $attr->set_id($a['id']);
        $attr->set_name($a['tax']);
        $attr->set_options($termIds);
        $attr->set_visible(true);
        $attr->set_variation($variation);
        $attr->set_position($pos);
        return $attr;
    }

    private static function product(array $row, int $order, int $catId, array $brand, array $finish): int
    {
        $variable = is_array($row['price']);
        $p        = $variable ? new \WC_Product_Variable() : new \WC_Product_Simple();
        [$len, $wid, $hei] = $row['dim'];

        $p->set_name($row['name']);
        $p->set_sku($row['sku']);
        $p->set_status('publish');
        $p->set_menu_order($order);
        $p->set_category_ids([$catId]);
        $p->set_short_description($row['short']);
        $p->set_description(self::description($row));
        $p->set_length((string) $len);
        $p->set_width((string) $wid);
        $p->set_height((string) $hei);
        $p->set_weight((string) $row['kg']);
        $p->set_featured(!empty($row['featured']));

        $finishSlugs = $variable ? array_keys($row['price']) : [$row['finish']];
        $p->set_attributes([
            self::wcAttribute($brand, [$brand['terms'][$row['brand']]], false, 0),
            self::wcAttribute($finish, array_map(static fn ($s) => $finish['terms'][$s], $finishSlugs), $variable, 1),
        ]);

        if ($variable) {
            $p->set_default_attributes([$finish['tax'] => $finishSlugs[0]]);
        } else {
            $p->set_regular_price((string) $row['price']);
            $p->set_manage_stock(true);
            $p->set_stock_quantity($row['stock']);
            $p->set_low_stock_amount(3);
        }
        $id = $p->save();

        if ($variable) {
            foreach ($row['price'] as $slug => [$price, $stock]) {
                $v = new \WC_Product_Variation();
                $v->set_parent_id($id);
                $v->set_attributes([$finish['tax'] => $slug]);
                $v->set_sku($row['sku'] . '-' . strtoupper(str_replace('-', '', $slug)));
                $v->set_regular_price((string) $price);
                $v->set_manage_stock(true);
                $v->set_stock_quantity($stock);
                $v->set_low_stock_amount(3);
                $v->save();
            }
            \WC_Product_Variable::sync($id);
        }

        update_post_meta($id, '_gs_model', $row['model']);
        update_post_meta($id, '_gs_seed', 1);
        Plugin::syncNorm($id);
        return $id;
    }

    /**
     * SKU → số thứ tự ảnh trong real/<nhom>/ (bộ user_images.zip 09/12/2026), soát bằng mắt để ảnh thật khớp hình khối `model`:
     * bồn cầu 1–5 một khối, 6–7 thông minh không két, 8 hai khối; lavabo 1 treo tường, 2–3 âm bàn, 4 chậu có vạt trước (bán âm), 5–8 chậu chữ nhật đặt bàn (6 = GS-LV110, cũng là ảnh chương Lavabo);
     * sen vòi 1 sen cây, 5 sen tay + dây + giá, 7 củ sen âm tường mặt vuông; phụ kiện 2 lô giấy có nắp, 5 thanh khăn đơn,
     * 6 móc trụ tròn, 7 bộ phụ kiện, 8 gương. 0 = bộ ảnh không có ảnh đúng dáng (chậu tròn, chậu chân đứng, lavabo liền tủ,
     * bồn cầu treo tường, vòi lavabo rời, kệ xà phòng…) → dùng ảnh render {SKU}.webp từ chính mô hình 3D để ảnh ↔ 3D luôn khớp.
     * Đợt 7: ảnh 3 gần trùng ảnh 1 (GS-BC101) nên GS-BC512 dùng ảnh 2; GS-BC701 giữ ảnh 4.
     * ponytail: gắn với thứ tự tệp trong zip hiện tại; đổi bộ ảnh thì soát lại bảng này.
     */
    private const IMAGE_PICK = [
        'GS-BC101' => 1, 'GS-BC205' => 0, 'GS-BC310' => 8, 'GS-BC420' => 6, 'GS-BC512' => 2, 'GS-BC618' => 5, 'GS-BC701' => 4,
        'GS-LV110' => 6, 'GS-LV220' => 2, 'GS-LV305' => 1, 'GS-LV430' => 0, 'GS-LV512' => 0, 'GS-LV618' => 4,
        'GS-SV100' => 1, 'GS-SV210' => 0, 'GS-SV315' => 0, 'GS-SV420' => 5, 'GS-SV505' => 0, 'GS-SV612' => 7, 'GS-SV708' => 0,
        'GS-PK100' => 7, 'GS-PK210' => 5, 'GS-PK305' => 2, 'GS-PK410' => 6, 'GS-PK512' => 0, 'GS-PK620' => 8,
    ];

    /**
     * Gắn ảnh đại diện. Ưu tiên: real/by-sku/{SKU}.webp (Đợt 6) → real/<nhom>/*.webp (ảnh PM, chọn theo IMAGE_PICK hoặc xoay vòng đều trong nhóm)
     * → real/{SKU}.webp → {SKU}.webp (render từ mô hình 3D). Kèm real/showroom.webp cho khối Showroom trang chủ.
     */
    public static function attachImages(string $dir): int
    {
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $real = $dir . '/real';
        $pool = [];
        foreach (array_keys(self::CATEGORIES) as $cat) {
            $files = glob("$real/$cat/*.webp") ?: [];
            natsort($files);
            $pool[$cat] = array_values($files);
        }
        $turn = array_fill_keys(array_keys(self::CATEGORIES), 0);
        $n    = 0;
        foreach (self::PRODUCTS as $row) {
            $id    = wc_get_product_id_by_sku($row['sku']);
            $files = $pool[$row['cat']];
            $pick  = self::IMAGE_PICK[$row['sku']] ?? null;
            $sku   = "$real/by-sku/{$row['sku']}.webp"; // Đợt 6: ảnh thật đúng mã SP (PM bổ sung) được ưu tiên
            $file  = is_file($sku) ? $sku : match (true) {
                !$files || $pick === 0               => null,
                isset($pick, $files[$pick - 1])      => $files[$pick - 1],
                default                              => $files[$turn[$row['cat']]++ % count($files)],
            };
            $file ??= is_file("$real/{$row['sku']}.webp") ? "$real/{$row['sku']}.webp" : "$dir/{$row['sku']}.webp";
            if (!$id || !is_file($file)) {
                continue;
            }
            $old = (int) get_post_thumbnail_id($id);
            if ($old) {
                wp_delete_attachment($old, true);
            }
            $tmp = wp_tempnam($file);
            copy($file, $tmp);
            $att = media_handle_sideload(['name' => strtolower($row['sku']) . '.webp', 'tmp_name' => $tmp], $id, $row['name']);
            if (!is_wp_error($att)) {
                update_post_meta($att, '_wp_attachment_image_alt', $row['name']);
                set_post_thumbnail($id, $att);
                $n++;
            }
        }
        $show = "$real/showroom.webp";
        if (is_file($show)) {
            $old = (int) get_option('gs_showroom_image');
            if ($old) {
                wp_delete_attachment($old, true);
            }
            $tmp = wp_tempnam($show);
            copy($show, $tmp);
            $alt = 'Không gian showroom GreenSink tại TP. Hồ Chí Minh';
            $att = media_handle_sideload(['name' => 'showroom.webp', 'tmp_name' => $tmp], 0, $alt);
            if (!is_wp_error($att)) {
                update_post_meta($att, '_wp_attachment_image_alt', $alt);
                update_option('gs_showroom_image', $att, false);
            }
        }
        return $n;
    }

    private static function pages(): int
    {
        $owner  = 'Ông Nguyễn Minh Khang (Giám đốc Công ty TNHH GreenSink)';
        $legal  = 'theo quy định pháp luật hiện hành';
        $pages  = [
            'trang-chu'  => ['Trang chủ', ''],
            // 3 trang có island React: nội dung là đoạn giới thiệu + phương án không JS; template theme gắn island.
            'dat-lich'   => ['Đặt lịch tư vấn', "<p>Chọn xem mẫu tại showroom (60 phút) hoặc khảo sát tại nhà trong TP. Hồ Chí Minh (120 phút). Showroom mở cửa Thứ Hai đến Thứ Bảy, 08:00 đến 17:00; mỗi khung giờ nhận tối đa 2 khách.</p>"],
            'tra-cuu'    => ['Tra cứu lịch hẹn và đơn hàng', "<p>Nhập mã lịch hẹn (dạng GS-LH-…) hoặc mã đơn hàng cùng số điện thoại đã dùng khi đặt để xem trạng thái.</p>"],
            'du-toan'    => ['Dự toán trọn bộ phòng tắm', "<p>Chọn một món cho từng nhóm và màu hoàn thiện; tổng tiền được tính theo giá niêm yết hiện tại của cửa hàng.</p>"],
            'gioi-thieu' => ['Giới thiệu', "<p>GreenSink là nhà phân phối thiết bị vệ sinh chính hãng tại TP. Hồ Chí Minh, vận hành một showroom và một kho hàng với đội ngũ 15 nhân viên tư vấn, giao hàng và lắp đặt.</p>\n<p>Dự án website được tài trợ và phê duyệt bởi <strong>{$owner}</strong>, nhằm đưa trải nghiệm xem sản phẩm, đặt lịch tư vấn và đặt hàng lên môi trường trực tuyến.</p>\n<p>Chúng tôi cam kết hàng chính hãng, giá niêm yết minh bạch và hỗ trợ lắp đặt tận nơi.</p>"],
            'chinh-sach-mua-hang'   => ['Chính sách mua hàng', "<p>Khách hàng có thể đặt mua trực tuyến không cần tài khoản. Đơn hàng được xác nhận qua điện thoại hoặc email trong giờ làm việc.</p>\n<p>Giá niêm yết đã bao gồm thuế giá trị gia tăng {$legal}. Hóa đơn được xuất theo yêu cầu.</p>"],
            'chinh-sach-thanh-toan' => ['Chính sách thanh toán', "<p>GreenSink chấp nhận: chuyển khoản ngân hàng, thanh toán khi nhận hàng (COD), cổng VNPAY và ví MoMo.</p>\n<p>Đơn chuyển khoản được xử lý sau khi đối soát. Mọi giao dịch được thực hiện {$legal}.</p>"],
            'chinh-sach-giao-hang'  => ['Chính sách giao hàng và lắp đặt', "<p>Giao hàng nội thành TP. Hồ Chí Minh trong 1 đến 3 ngày làm việc; ngoại thành theo thỏa thuận.</p>\n<p>Kỹ thuật viên lắp đặt và hướng dẫn sử dụng tại công trình. Khách hàng kiểm tra hàng trước khi ký nhận.</p>"],
            'chinh-sach-doi-tra'    => ['Chính sách đổi trả', "<p>Đổi trả trong 7 ngày khi sản phẩm lỗi do nhà sản xuất hoặc giao sai mẫu, còn nguyên tem và phụ kiện.</p>\n<p>Quyền lợi người tiêu dùng được bảo đảm {$legal}.</p>"],
            'chinh-sach-bao-hanh'   => ['Chính sách bảo hành', "<p>Sản phẩm được bảo hành theo điều kiện của từng hãng sản xuất. GreenSink tiếp nhận và điều phối kỹ thuật viên kiểm tra tận nơi.</p>\n<p>Thời hạn và điều kiện cụ thể được ghi trên phiếu bảo hành kèm sản phẩm.</p>"],
            'chinh-sach-bao-ve-du-lieu-ca-nhan' => ['Chính sách bảo vệ dữ liệu cá nhân', "<p>GreenSink thu thập họ tên, số điện thoại, email và địa chỉ chỉ để xử lý đơn hàng, lịch hẹn và chăm sóc khách hàng.</p>\n<p>Dữ liệu được bảo vệ và xử lý {$legal}. Khách hàng có quyền yêu cầu xem, sửa hoặc xóa dữ liệu bằng cách liên hệ hotline hoặc email của showroom.</p>\n<p>Việc đánh dấu ô đồng ý trên form đặt hàng và đặt lịch là sự chấp thuận cho việc xử lý dữ liệu theo chính sách này.</p>"],
        ];

        $n = 0;
        foreach ($pages as $slug => [$title, $content]) {
            $existing = get_page_by_path($slug);
            $id       = $existing ? $existing->ID : wp_insert_post([
                'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug,
                'post_title' => $title, 'post_content' => $content,
            ]);
            if (!$existing) {
                $n++;
            } elseif (in_array($slug, ['dat-lich', 'tra-cuu', 'du-toan'], true) && $existing->post_content !== $content) {
                wp_update_post(['ID' => $id, 'post_content' => $content]);
            }
            if ($slug === 'trang-chu') {
                update_option('show_on_front', 'page');
                update_option('page_on_front', $id);
                // Tiêu đề hero chỉnh được trong wp-admin (Trường tùy chỉnh) – YC-18.
                add_post_meta($id, '_gs_hero_title', 'Phòng tắm của bạn, dựng từng món trước khi mua.', true);
                add_post_meta($id, '_gs_hero_sub', 'Xoay xem từng món chính hãng ở kích thước thật, rồi hẹn xem mẫu tại showroom TP.HCM.', true);
            }
            if ($slug === 'chinh-sach-bao-ve-du-lieu-ca-nhan') {
                update_option('wp_page_for_privacy_policy', $id);
                // Ô đồng ý DLCN riêng (ConsentService) thay ô "điều khoản" của Woo để không hiện 2 ô trùng nhau.
                update_option('woocommerce_terms_page_id', 0);
            }
        }
        return $n;
    }
}
