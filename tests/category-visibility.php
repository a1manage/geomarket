<?php

define( 'ABSPATH', __DIR__ . '/' );
class WP_Term {
	public $term_id;
	public $parent;
	public $slug;
	public $name;
	public $count = 1;
	public function __construct( $id, $parent, $slug, $name ) {
		$this->term_id = $id;
		$this->parent = $parent;
		$this->slug = $slug;
		$this->name = $name;
	}
}
class WP_Post {
	public $post_name;
	public function __construct( $slug ) { $this->post_name = $slug; }
}
class WP_Error {}
class Test_Query {
	public $is_404 = false;
	public function set_404() { $this->is_404 = true; }
}
$GLOBALS['terms'] = array(
	22 => new WP_Term( 22, 0, 'instruments', 'Instruments' ),
	24 => new WP_Term( 24, 0, 'services', 'Services' ),
	88 => new WP_Term( 88, 0, 'applications', 'Applications' ),
	26 => new WP_Term( 26, 0, 'others', 'Others' ),
	101 => new WP_Term( 101, 22, 'seismic-instruments', 'Seismic instruments' ),
	102 => new WP_Term( 102, 101, 'deep', 'Deep category' ),
	103 => new WP_Term( 103, 24, 'seismic-services', 'Seismic services' ),
);
$GLOBALS['meta'] = array();
$GLOBALS['hooks'] = array();
$GLOBALS['admin'] = false;
$GLOBALS['can_manage'] = true;
$GLOBALS['roles'] = array();
$GLOBALS['request_type'] = '';
$GLOBALS['queried'] = null;
$GLOBALS['wp_query'] = new Test_Query();

function add_action( $hook, $callback, $priority = 10 ) { $GLOBALS['hooks'][$hook][$priority][] = $callback; }
function get_ancestors( $id, $taxonomy, $type ) {
	$ancestors = array();
	while ( isset( $GLOBALS['terms'][$id] ) && $GLOBALS['terms'][$id]->parent ) {
		$id = $GLOBALS['terms'][$id]->parent;
		$ancestors[] = $id;
	}
	return $ancestors;
}
function get_term_meta( $id, $key, $single ) { return $GLOBALS['meta'][$id] ?? ''; }
function update_term_meta( $id, $key, $value ) {
	if ( ! empty( $GLOBALS['fail_update'] ) ) { return false; }
	$GLOBALS['meta'][$id] = $value;
	return true;
}
function get_term( $id, $taxonomy ) { return $GLOBALS['terms'][$id] ?? null; }
function get_term_by( $field, $slug, $taxonomy ) {
	foreach ( $GLOBALS['terms'] as $term ) {
		if ( $term->slug === $slug ) { return $term; }
	}
	return false;
}
function get_categories( $args ) {
	return array_values( array_filter( $GLOBALS['terms'], function ( $term ) use ( $args ) { return $term->parent === $args['parent']; } ) );
}
function is_admin() { return $GLOBALS['admin']; }
function is_product_category() { return 'archive' === $GLOBALS['request_type']; }
function is_page() { return 'page' === $GLOBALS['request_type']; }
function get_queried_object() { return $GLOBALS['queried']; }
function get_queried_object_id() { return 1; }
function status_header( $status ) { $GLOBALS['status'] = $status; }
function nocache_headers() { $GLOBALS['nocache'] = true; }
function get_404_template() { return false; }
function current_user_can( $capability ) { return $GLOBALS['can_manage']; }
function wp_get_current_user() { return (object) array( 'roles' => $GLOBALS['roles'] ); }
function wp_die( $message, $title = '', $args = array() ) { throw new RuntimeException( $message ); }
function esc_html__( $text, $domain ) { return $text; }
function __( $text, $domain ) { return $text; }
function esc_html_e( $text, $domain ) { echo esc_html( $text ); }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function get_terms( $args ) { return array_values( $GLOBALS['terms'] ); }
function wp_nonce_field( $action ) { echo '<input type="hidden" name="_nonce" value="' . esc_attr( $action ) . '">'; }
function checked( $value ) { if ( $value ) { echo 'checked="checked"'; } }
function disabled( $value ) { if ( $value ) { echo 'disabled="disabled"'; } }
function absint( $value ) { return abs( (int) $value ); }
function check_admin_referer( $action ) {
	if ( $action !== ( $_POST['_nonce'] ?? '' ) ) { throw new RuntimeException( 'Invalid nonce' ); }
}
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $value ) ); }
function wp_unslash( $value ) { return $value; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function add_query_arg( $args, $url ) { return $url . '?' . http_build_query( $args ); }
function admin_url( $path ) { return '/wp-admin/' . $path; }
function wp_safe_redirect( $url ) { throw new RuntimeException( 'redirect:' . $url ); }
function wp_cache_clear_cache( $blog_id ) { $GLOBALS['cache_cleared'] = $blog_id; }
function is_multisite() { return false; }
function remove_action( ...$args ) {}
function do_action( ...$args ) {}
function electro_acf_home_v11_get_header_style() { return false; }
function electro_get_header( $style ) {}
function a1geo_get_page_description( $id ) { return ''; }
function add_filter( $hook, $callback ) { $GLOBALS['filters'][$hook] = $callback; }
function remove_filter( $hook, $callback ) { unset( $GLOBALS['filters'][$hook] ); }
function get_template_part( ...$args ) {
	$title = isset( $GLOBALS['filters']['electro_page_title'] ) ? $GLOBALS['filters']['electro_page_title']( 'Home' ) : 'Home';
	echo '<h1 class="entry-title">' . $title . '</h1>';
}
function get_theme_file_uri( $path ) { return '/' . $path; }
function esc_url( $url ) { return $url; }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function wp_kses_post( $value ) { return $value; }
function get_site_url() { return 'https://example.test'; }
function get_footer() {}

require dirname( __DIR__ ) . '/includes/a1-mgt-category-visibility.php';

function expect_visibility( $condition, $message ) {
	if ( ! $condition ) { throw new RuntimeException( $message ); }
}

if ( isset( $argv[1] ) ) {
	$GLOBALS['meta'][22] = '1';
	$GLOBALS['request_type'] = $argv[1];
	$GLOBALS['queried'] = 'archive' === $argv[1] ? $GLOBALS['terms'][101] : new WP_Post( 'seismic-instruments' );
	register_shutdown_function( function () {
		echo $GLOBALS['wp_query']->is_404 && 404 === ( $GLOBALS['status'] ?? 0 ) && ! empty( $GLOBALS['nocache'] ) ? '404' : 'failed';
	} );
	a1geo_hide_category_page();
	exit;
}

expect_visibility( isset( $GLOBALS['hooks']['template_redirect'][0] ), 'The 404 handler must run before redirects.' );
expect_visibility( ! a1geo_category_is_hidden( 102 ), 'Categories are visible by default.' );
$GLOBALS['meta'][22] = '1';
expect_visibility( a1geo_category_is_hidden( 102 ), 'A hidden parent hides all descendants.' );
$GLOBALS['meta'][101] = '1';
$GLOBALS['meta'][22] = '0';
expect_visibility( a1geo_category_is_hidden( 102 ), 'Unhiding a parent must preserve a child setting.' );
expect_visibility( ! a1geo_category_is_hidden( 103 ), 'Unrelated categories remain visible.' );

foreach ( array( 'page', 'archive' ) as $type ) {
	$command = escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' ' . escapeshellarg( $type );
	exec( $command, $output, $status );
	expect_visibility( 0 === $status && '404' === end( $output ), 'Hidden ' . $type . ' must return a non-cacheable 404.' );
	$output = array();
}
$GLOBALS['request_type'] = 'page';
$GLOBALS['queried'] = new WP_Post( 'seismic-services' );
a1geo_hide_category_page();
expect_visibility( ! $GLOBALS['wp_query']->is_404, 'Visible pages remain accessible.' );
$GLOBALS['queried'] = new WP_Post( 'unrelated-page' );
a1geo_hide_category_page();
expect_visibility( ! $GLOBALS['wp_query']->is_404, 'Unrelated pages remain accessible.' );

ob_start();
require dirname( __DIR__ ) . '/template-homepage-a1geo.php';
$home = ob_get_clean();
expect_visibility( 1 === substr_count( $home, '<h1 class="entry-title">Geophysical Equipment and Geophysical Services Global Marketplace</h1>' ) && ! isset( $GLOBALS['filters']['electro_page_title'] ), 'The homepage H1 must contain the requested title without affecting other page titles.' );
expect_visibility( false === strpos( $home, 'href="https://example.test/seismic-instruments/"' ), 'A hidden child must not appear on the homepage.' );
expect_visibility( false !== strpos( $home, 'href="https://example.test/seismic-services/"' ), 'Visible categories must remain on the homepage.' );
$GLOBALS['meta'][24] = '1';
ob_start();
require dirname( __DIR__ ) . '/template-homepage-a1geo.php';
$home = ob_get_clean();
expect_visibility( false === strpos( $home, 'cat-service"' ) && false === strpos( $home, 'Geophysical Survey Services</h3>' ), 'Hidden parent sections and descriptions must not appear.' );
$GLOBALS['meta'][26] = '1';
ob_start();
require dirname( __DIR__ ) . '/template-homepage-a1geo.php';
$home = ob_get_clean();
expect_visibility( false === strpos( $home, 'cat-other"' ) && substr_count( $home, '<div' ) === substr_count( $home, '</div>' ), 'Hiding the Others section must preserve the page structure.' );

$GLOBALS['roles'] = array( 'shop_manager' );
expect_visibility( a1geo_category_hidden_from_visitor( 101 ), 'Non-administrators must not see hidden categories even when they have management capabilities.' );
$GLOBALS['roles'] = array( 'seller' );
expect_visibility( ! a1geo_category_hidden_from_visitor( 101 ), 'Dokan seller-role vendors must see hidden categories.' );
$GLOBALS['roles'] = array( 'vendor' );
expect_visibility( ! a1geo_category_hidden_from_visitor( 101 ), 'Users with the vendor role must see hidden categories.' );
$GLOBALS['roles'] = array( 'administrator' );
expect_visibility( a1geo_category_is_hidden( 101 ) && ! a1geo_category_hidden_from_visitor( 101 ), 'Administrator access must not change the stored visibility setting.' );
ob_start();
require dirname( __DIR__ ) . '/template-homepage-a1geo.php';
$home = ob_get_clean();
expect_visibility( false !== strpos( $home, 'href="https://example.test/seismic-instruments/"' ) && false !== strpos( $home, 'cat-service"' ) && false !== strpos( $home, 'cat-other"' ), 'Administrators must see hidden categories and parent sections.' );
foreach ( array( 'page', 'archive' ) as $type ) {
	$GLOBALS['request_type'] = $type;
	$GLOBALS['queried'] = 'archive' === $type ? $GLOBALS['terms'][101] : new WP_Post( 'seismic-instruments' );
	unset( $GLOBALS['nocache'] );
	a1geo_hide_category_page();
	expect_visibility( ! $GLOBALS['wp_query']->is_404 && ! empty( $GLOBALS['nocache'] ), 'Administrators must access hidden ' . $type . ' without caching the response.' );
}
$GLOBALS['roles'] = array();

ob_start();
a1geo_render_category_visibility_page();
$admin_page = ob_get_clean();
expect_visibility( 3 === substr_count( $admin_page, '<th scope="col"><strong>' ) && false === strpos( $admin_page, '<strong>Action</strong>' ), 'The table must have three bold headers and no Action column.' );
expect_visibility( false !== strpos( $admin_page, '<strong>Visible</strong>' ) && false === strpos( $admin_page, '<strong>Status</strong>' ), 'The visibility column must be titled Visible.' );
expect_visibility( false !== strpos( $admin_page, 'id="a1geo-category-visibility-table"' ) && false !== strpos( $admin_page, "row.addEventListener('mouseenter'" ) && false !== strpos( $admin_page, "row.addEventListener('mouseleave'" ), 'Only category table rows should receive hover handlers.' );
expect_visibility( false !== strpos( $admin_page, 'font-style: italic; color: #5399c1;' ), 'Category slugs must be italic and light blue.' );
preg_match( '/<tr>\\s*<td>Seismic instruments.*?<\\/tr>/s', $admin_page, $hidden_row );
preg_match( '/<tr>\\s*<td>Deep category.*?<\\/tr>/s', $admin_page, $inherited_row );
preg_match( '/<tr>\\s*<td>Instruments.*?<\\/tr>/s', $admin_page, $visible_row );
expect_visibility( ! empty( $hidden_row[0] ) && false === strpos( $hidden_row[0], 'checked="checked"' ) && false !== strpos( $hidden_row[0], 'onchange="this.form.submit()"' ), 'A directly hidden category must have an unchecked, auto-saving checkbox.' );
expect_visibility( ! empty( $visible_row[0] ) && false !== strpos( $visible_row[0], 'checked="checked"' ) && false !== strpos( $visible_row[0], 'value="visible"' ), 'A visible category must have a checked Visible checkbox.' );
expect_visibility( false !== strpos( $visible_row[0], '<span class="screen-reader-text">Visible: Instruments</span>' ), 'The checkbox must retain an accessible label without visible text.' );
expect_visibility( ! empty( $inherited_row[0] ) && false === strpos( $inherited_row[0], 'checked="checked"' ) && false !== strpos( $inherited_row[0], 'disabled="disabled"' ) && false !== strpos( $inherited_row[0], 'Hidden by parent' ), 'A category hidden by its parent must have a disabled, unchecked checkbox.' );
expect_visibility( false !== strpos( $admin_page, '<noscript><button' ), 'The form must be usable without JavaScript.' );
$GLOBALS['meta'][102] = '1';
ob_start();
a1geo_render_category_visibility_page();
$admin_page = ob_get_clean();
preg_match( '/<tr>\\s*<td>Deep category.*?<\\/tr>/s', $admin_page, $inherited_row );
expect_visibility( false !== strpos( $inherited_row[0], 'disabled="disabled"' ) && false !== strpos( $inherited_row[0], 'Also hidden individually' ), 'A category hidden individually and by a parent must preserve and show both settings.' );

$_POST = array( 'term_id' => '103', 'visibility' => 'hidden', '_nonce' => 'a1geo_category_visibility_103' );
try {
	a1geo_save_category_visibility();
	throw new RuntimeException( 'Save did not redirect.' );
} catch ( RuntimeException $error ) {
	expect_visibility( 0 === strpos( $error->getMessage(), 'redirect:' ) && '1' === $GLOBALS['meta'][103] && 0 === $GLOBALS['cache_cleared'], 'An authorized save must persist, clear the page cache, and redirect.' );
}
$GLOBALS['can_manage'] = false;
$_POST['visibility'] = 'visible';
try {
	a1geo_save_category_visibility();
	throw new RuntimeException( 'Unauthorized save succeeded.' );
} catch ( RuntimeException $error ) {
	expect_visibility( 'You are not allowed to manage category visibility.' === $error->getMessage() && '1' === $GLOBALS['meta'][103], 'Unauthorized saves must not change visibility.' );
}
$GLOBALS['can_manage'] = true;
$_POST['_nonce'] = 'invalid';
try {
	a1geo_save_category_visibility();
	throw new RuntimeException( 'Save with invalid nonce succeeded.' );
} catch ( RuntimeException $error ) {
	expect_visibility( 'Invalid nonce' === $error->getMessage() && '1' === $GLOBALS['meta'][103], 'Invalid nonces must not change visibility.' );
}
$_POST['_nonce'] = 'a1geo_category_visibility_103';
$GLOBALS['fail_update'] = true;
try {
	a1geo_save_category_visibility();
	throw new RuntimeException( 'Failed update was accepted.' );
} catch ( RuntimeException $error ) {
	expect_visibility( 'The category visibility could not be saved.' === $error->getMessage(), 'A storage failure must be reported.' );
}
$GLOBALS['fail_update'] = false;
try {
	a1geo_save_category_visibility();
	throw new RuntimeException( 'Unhide did not redirect.' );
} catch ( RuntimeException $error ) {
	expect_visibility( 0 === strpos( $error->getMessage(), 'redirect:' ) && '0' === $GLOBALS['meta'][103], 'Unhiding must persist the visible setting.' );
}
echo "Category visibility tests passed.\n";
