<?php
/** Header GreenSink: logo, chỉ mục vật thể (4 nhóm), nút tìm kiếm (mở Live Search; form GET là phương án không JS), tài khoản, giỏ hàng (mở Mini-Cart), Đặt lịch. Giữ wrapper của Storefront cho trang Woo. */
defined('ABSPATH') || exit;
use GreenSink\Theme\Home;

$front = is_front_page();
$count = function_exists('WC') && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class('gs-body'); ?>>
<?php wp_body_open(); ?>
<a class="gs-skip" href="#main">Bỏ qua tới nội dung</a>
<div id="page" class="hfeed site">
<header class="gs-scope gs-header" role="banner">
	<div class="gs-header__inner">
		<a class="gs-logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="GreenSink, về trang chủ">
			<svg viewBox="0 0 162 40" width="154" height="38" aria-hidden="true">
				<g transform="translate(0, 1)">
					<path d="M29.5 12.2 A13.5 13.5 0 1 0 32.5 21.2 H19.5" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
					<circle cx="19.5" cy="21.2" r="3.4" fill="#1F4E46"/>
					<path d="M32.5 21.2 V28.5 C32.5 31.8 29.8 34.5 26.5 34.5" fill="none" stroke="#1F4E46" stroke-width="3.2" stroke-linecap="round"/>
				</g>
				<text x="40" y="27" font-family="Be Vietnam Pro, system-ui, sans-serif" font-weight="600" font-size="25" letter-spacing="-0.9" fill="currentColor">
					<tspan fill="#1F4E46">green</tspan><tspan fill="currentColor">sink</tspan>
				</text>
			</svg>
		</a>
		<button type="button" class="gs-icon-btn gs-menu-btn" data-menu-toggle aria-expanded="false" aria-controls="gs-nav" aria-label="Mở danh mục">
			<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
		</button>
		<nav id="gs-nav" class="gs-nav" aria-label="Danh mục sản phẩm">
			<ul>
				<?php foreach (Home::ORDER as $slug) :
					$t = get_term_by('slug', $slug, 'product_cat');
					if (!$t) continue;
					$href = $front ? "#$slug" : get_term_link($t);
					$on   = is_product_category($slug);
					?>
					<li><a href="<?php echo esc_url($href); ?>"<?php echo $front ? ' data-jump' : ''; ?><?php echo $on ? ' aria-current="page"' : ''; ?>><?php echo esc_html($t->name); ?></a></li>
				<?php endforeach; ?>
				<li><a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>"<?php echo is_shop() ? ' aria-current="page"' : ''; ?>>Tất cả</a></li>
			</ul>
		</nav>
		<button type="button" class="gs-icon-btn gs-search-btn" data-search-open aria-haspopup="dialog" aria-label="Tìm sản phẩm">
			<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
		</button>
		<form class="gs-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
			<label class="screen-reader-text" for="gs-q">Tìm sản phẩm</label>
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
			<input id="gs-q" type="search" name="s" placeholder="Tìm bồn cầu, lavabo…" value="<?php echo esc_attr(get_search_query()); ?>">
			<input type="hidden" name="post_type" value="product">
		</form>
		<?php $gsAcc = wc_get_page_permalink('myaccount'); ?>
		<?php if (is_user_logged_in()) : ?>
			<?php /* Popover API gốc: tự đóng khi bấm ra ngoài / Esc, không cần JS. */ ?>
			<button type="button" class="gs-icon-btn gs-account" popovertarget="gs-account-menu" data-account-toggle aria-label="<?php echo esc_attr('Tài khoản: ' . wp_get_current_user()->display_name); ?>">
				<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
				<span class="gs-account__dot" aria-hidden="true"></span>
			</button>
			<div id="gs-account-menu" class="gs-scope gs-account__menu" popover>
				<p class="gs-account__who"><?php echo esc_html(wp_get_current_user()->display_name); ?></p>
				<ul>
					<li><a href="<?php echo esc_url($gsAcc); ?>">Tài khoản của tôi</a></li>
					<li><a href="<?php echo esc_url(wc_get_account_endpoint_url('orders')); ?>">Đơn hàng</a></li>
					<?php if (current_user_can('gs_view_dashboard')) : /* admin + nhanvien_banhang */ ?>
						<li><a href="<?php echo esc_url(admin_url('admin.php?page=greensink')); ?>">Trang quản trị</a></li>
					<?php endif; ?>
					<li><a href="<?php echo esc_url(wc_logout_url(home_url('/'))); ?>">Đăng xuất</a></li>
				</ul>
			</div>
		<?php else : ?>
			<a class="gs-icon-btn gs-account" href="<?php echo esc_url($gsAcc); ?>" aria-label="Đăng nhập / Tài khoản" title="Đăng nhập / Tài khoản"<?php echo is_account_page() ? ' aria-current="page"' : ''; ?>>
				<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
			</a>
		<?php endif; ?>
		<a class="gs-icon-btn gs-cart" data-cart-open aria-haspopup="dialog" href="<?php echo esc_url(wc_get_cart_url()); ?>" aria-label="<?php echo esc_attr("Giỏ hàng, $count sản phẩm"); ?>">
			<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18M16 10a4 4 0 0 1-8 0"/></svg>
			<span class="gs-cart__n" data-cart-count<?php echo $count ? '' : ' hidden'; ?>><?php echo (int) $count; ?></span>
		</a>
		<a class="gs-btn gs-btn--sm" href="<?php echo esc_url(home_url('/dat-lich/')); ?>">Đặt lịch</a>
	</div>
</header>
<?php if (!$front) : ?>
<div id="content" class="site-content" tabindex="-1">
	<div class="col-full">
<?php endif; ?>
