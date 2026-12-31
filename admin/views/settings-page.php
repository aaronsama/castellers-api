<?php
/**
 * Template for Settings → Castellers API.
 * Variables from CCCC_Admin::render_page(): $msg (string), $notices (array).
 */
defined( 'ABSPATH' ) || exit;
?>
<div class="wrap">
	<h1>Castellers API</h1>

	<?php if ( isset( $notices[ $msg ] ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $notices[ $msg ][0] ); ?> is-dismissible"><p><?php echo esc_html( $notices[ $msg ][1] ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="options.php">
		<?php settings_fields( CCCC_Admin::GROUP ); ?>
		<table class="form-table" role="presentation">
			<?php
			CCCC_Admin::render_field( 'token_id', __( 'API token ID', 'castellers-api' ), 'text', __( 'The api_token_id value provided by castellscat.cat.', 'castellers-api' ) );
			CCCC_Admin::render_field( 'token_key', __( 'API token key', 'castellers-api' ), 'password', __( 'The api_token_key value. It is stored in the database; to keep it out of the database, define CCCC_API_TOKEN_KEY in wp-config.php instead.', 'castellers-api' ) );
			CCCC_Admin::render_field( 'colla_id', __( 'Colla ID', 'castellers-api' ), 'number', __( 'Numeric colla ID used in the API URL (default 46).', 'castellers-api' ) );
			CCCC_Admin::render_field( 'own_name', __( 'Own colla name', 'castellers-api' ), 'text', __( 'Hidden from the "With:" list of participating colles on the agenda (default: Castellers de Badalona).', 'castellers-api' ) );
			CCCC_Admin::render_checkbox( 'short_names', __( 'Short castell names', 'castellers-api' ), __( 'Abbreviate castells in the results: "Pilar de quatre" becomes pd4 and "Tres de set" becomes 3d7. Any extra text is kept ("Pilar de quatre per sota" becomes pd4 per sota). Other castells, such as torres and vanos, are shown in full.', 'castellers-api' ) );
			?>
		</table>
		<?php submit_button(); ?>
	</form>

	<hr />
	<h2><?php esc_html_e( 'Tools', 'castellers-api' ); ?></h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:12px">
		<input type="hidden" name="action" value="cccc_api_test" />
		<?php wp_nonce_field( 'cccc_api_test' ); ?>
		<?php submit_button( __( 'Test connection', 'castellers-api' ), 'secondary', 'submit', false ); ?>
	</form>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block">
		<input type="hidden" name="action" value="cccc_api_clear_cache" />
		<?php wp_nonce_field( 'cccc_api_clear_cache' ); ?>
		<?php submit_button( __( 'Clear cache', 'castellers-api' ), 'secondary', 'submit', false ); ?>
	</form>
	<p class="description"><?php esc_html_e( 'Responses are cached for 15 minutes; results ending more than one year ago are cached for 30 days. The last good copy is kept for 7 days (30 days for those older results) as a fallback if the API is unreachable.', 'castellers-api' ); ?></p>

	<hr />
	<h2><?php esc_html_e( 'Shortcodes', 'castellers-api' ); ?></h2>
	<table class="widefat striped" style="max-width:900px">
		<thead><tr><th><?php esc_html_e( 'Shortcode', 'castellers-api' ); ?></th><th><?php esc_html_e( 'What it shows', 'castellers-api' ); ?></th></tr></thead>
		<tbody>
			<tr><td><code>[castellers_agenda limit="5"]</code></td><td><?php esc_html_e( 'The next 5 upcoming events.', 'castellers-api' ); ?></td></tr>
			<tr><td><code>[castellers_results year="2026"]</code></td><td><?php esc_html_e( 'The results of one calendar year.', 'castellers-api' ); ?></td></tr>
			<tr><td><code>[castellers_results picker="yes"]</code></td><td><?php esc_html_e( 'The results with a year dropdown (from 1997 to the current year).', 'castellers-api' ); ?></td></tr>
			<tr><td><code>[castellers_results date_start="2025-09-01" date_end="2026-06-30"]</code></td><td><?php esc_html_e( 'The results in a custom date range.', 'castellers-api' ); ?></td></tr>
		</tbody>
	</table>
	<p class="description"><?php esc_html_e( 'All attributes, the HTML structure and the CSS classes are documented in the README file of the plugin.', 'castellers-api' ); ?></p>

	<hr />
	<h2><?php esc_html_e( 'About', 'castellers-api' ); ?></h2>
	<p>
		<?php
		printf(
			/* translators: %s: plugin version number */
			esc_html__( 'Castellers API version %s. Released under the MIT licence.', 'castellers-api' ),
			esc_html( CCCC_API_VERSION )
		);
		?>
	</p>
	<p><?php esc_html_e( 'This plugin was developed with the assistance of Claude, an AI assistant made by Anthropic. Review and test it before using it in production.', 'castellers-api' ); ?></p>
</div>
