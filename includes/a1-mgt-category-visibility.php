<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A hidden parent also hides its descendants without changing their own settings.
 */
function a1geo_category_is_hidden( $term_id ) {
	$term_id = (int) $term_id;
	$ids = array_merge( array( $term_id ), get_ancestors( $term_id, 'product_cat', 'taxonomy' ) );
	foreach ( $ids as $id ) {
		if ( '1' === get_term_meta( $id, '_a1geo_category_hidden', true ) ) {
			return true;
		}
	}
	return false;
}

function a1geo_can_view_hidden_categories() {
	$user = wp_get_current_user();
	$allowed_roles = array( 'administrator', 'seller', 'vendor' );
	return (bool) array_intersect( $allowed_roles, (array) $user->roles );
}

function a1geo_category_hidden_from_visitor( $term_id ) {
	return ! a1geo_can_view_hidden_categories() && a1geo_category_is_hidden( $term_id );
}

function a1geo_hide_category_page() {
	if ( is_admin() ) {
		return;
	}

	if ( a1geo_can_view_hidden_categories() ) {
		nocache_headers();
		return;
	}

	$term = false;
	if ( function_exists( 'is_product_category' ) && is_product_category() ) {
		$term = get_queried_object();
	} elseif ( is_page() ) {
		$page = get_queried_object();
		if ( $page instanceof WP_Post ) {
			$term = get_term_by( 'slug', $page->post_name, 'product_cat' );
		}
	}

	if ( ! $term instanceof WP_Term || ! a1geo_category_hidden_from_visitor( $term->term_id ) ) {
		return;
	}

	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
	$template = get_404_template();
	if ( $template ) {
		include $template;
	}
	exit;
}
add_action( 'template_redirect', 'a1geo_hide_category_page', 0 );

function a1geo_save_category_visibility() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to manage category visibility.', 'a1-geo' ), '', array( 'response' => 403 ) );
	}

	$term_id = isset( $_POST['term_id'] ) ? absint( $_POST['term_id'] ) : 0;
	check_admin_referer( 'a1geo_category_visibility_' . $term_id );
	$visibility = isset( $_POST['visibility'] ) ? sanitize_key( wp_unslash( $_POST['visibility'] ) ) : '';
	$term = get_term( $term_id, 'product_cat' );
	if ( ! $term || is_wp_error( $term ) || ! in_array( $visibility, array( 'hidden', 'visible' ), true ) ) {
		wp_die( esc_html__( 'Invalid category or visibility setting.', 'a1-geo' ), '', array( 'response' => 400 ) );
	}

	$value = 'hidden' === $visibility ? '1' : '0';
	$result = update_term_meta( $term_id, '_a1geo_category_hidden', $value );
	if ( is_wp_error( $result ) || ( false === $result && $value !== get_term_meta( $term_id, '_a1geo_category_hidden', true ) ) ) {
		wp_die( esc_html__( 'The category visibility could not be saved.', 'a1-geo' ), '', array( 'response' => 500 ) );
	}

	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache( is_multisite() ? get_current_blog_id() : 0 );
	}

	wp_safe_redirect( add_query_arg( array( 'page' => 'a1-category-visibility', 'updated' => '1' ), admin_url( 'admin.php' ) ) );
	exit;
}
add_action( 'admin_post_a1geo_category_visibility', 'a1geo_save_category_visibility' );

function a1geo_render_category_visibility_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to manage category visibility.', 'a1-geo' ) );
	}

	$terms = get_terms( array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
		'orderby'    => 'name',
	) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Category Visibility', 'a1-geo' ); ?></h1>
		<p><?php esc_html_e( 'Hidden categories are removed from the homepage for visitors without the Administrator role. Their matching pages and product category archives return a 404 for those visitors. Administrators can still see and access hidden categories. Hiding a parent also hides its descendants; their individual settings are preserved.', 'a1-geo' ); ?></p>
		<p><?php esc_html_e( 'Check Visible to show a category; uncheck it to hide it. Changes are saved immediately. Categories hidden by a parent cannot be changed until the parent is visible.', 'a1-geo' ); ?></p>
		<p><?php esc_html_e( 'This does not hide products from other pages, searches, or vendor tools. WP Super Cache is cleared on changes; other caches may also need to be cleared.', 'a1-geo' ); ?></p>
		<?php if ( isset( $_GET['updated'] ) && '1' === $_GET['updated'] ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Category visibility saved.', 'a1-geo' ); ?></p></div>
		<?php endif; ?>
		<?php if ( is_wp_error( $terms ) ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $terms->get_error_message() ); ?></p></div>
		<?php elseif ( empty( $terms ) ) : ?>
			<p><?php esc_html_e( 'No product categories found.', 'a1-geo' ); ?></p>
		<?php else : ?>
			<style>
				#a1geo-category-visibility-table tbody tr.a1geo-row-hover,
				#a1geo-category-visibility-table tbody tr:focus-within {
					background-color: #e2f0fa;
				}
			</style>
			<table id="a1geo-category-visibility-table" class="widefat striped">
				<thead><tr>
					<th scope="col"><strong><?php esc_html_e( 'Category', 'a1-geo' ); ?></strong></th>
					<th scope="col"><strong><?php esc_html_e( 'Parent', 'a1-geo' ); ?></strong></th>
					<th scope="col"><strong><?php esc_html_e( 'Visible', 'a1-geo' ); ?></strong></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $terms as $term ) :
					$own_hidden = '1' === get_term_meta( $term->term_id, '_a1geo_category_hidden', true );
					$inherited_hidden = $term->parent && a1geo_category_is_hidden( $term->parent );
					$parent = $term->parent ? get_term( $term->parent, 'product_cat' ) : null;
					?>
					<tr>
						<td><?php echo esc_html( $term->name ); ?> <span style="font-style: italic; color: #5399c1;"><?php echo esc_html( $term->slug ); ?></span></td>
						<td><?php echo $parent && ! is_wp_error( $parent ) ? esc_html( $parent->name ) : '&mdash;'; ?></td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="a1geo_category_visibility">
								<input type="hidden" name="term_id" value="<?php echo esc_attr( $term->term_id ); ?>">
								<input type="hidden" name="visibility" value="hidden">
								<?php wp_nonce_field( 'a1geo_category_visibility_' . $term->term_id ); ?>
								<label>
									<input type="checkbox" name="visibility" value="visible" <?php checked( ! $own_hidden && ! $inherited_hidden ); ?> <?php disabled( $inherited_hidden ); ?> onchange="this.form.submit()">
									<span class="screen-reader-text"><?php echo esc_html( sprintf( __( 'Visible: %s', 'a1-geo' ), $term->name ) ); ?></span>
								</label>
								<?php if ( $inherited_hidden ) : ?>
									<span><?php esc_html_e( '(Hidden by parent)', 'a1-geo' ); ?></span>
									<?php if ( $own_hidden ) : ?>
										<span><?php esc_html_e( '(Also hidden individually)', 'a1-geo' ); ?></span>
									<?php endif; ?>
								<?php else : ?>
									<noscript><button type="submit" class="button"><?php esc_html_e( 'Save', 'a1-geo' ); ?></button></noscript>
								<?php endif; ?>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<script>
				document.querySelectorAll('#a1geo-category-visibility-table tbody tr').forEach(function (row) {
					row.addEventListener('mouseenter', function () {
						row.classList.add('a1geo-row-hover');
					});
					row.addEventListener('mouseleave', function () {
						row.classList.remove('a1geo-row-hover');
					});
				});
			</script>
		<?php endif; ?>
	</div>
	<?php
}
