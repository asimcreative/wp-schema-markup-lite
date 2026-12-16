<?php
/**
 * Settings → Schema Markup screen.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Admin;

use AsimSaleem\SchemaMarkupLite\Context;
use AsimSaleem\SchemaMarkupLite\Output;
use AsimSaleem\SchemaMarkupLite\Plugin;
use AsimSaleem\SchemaMarkupLite\Schema\Address;
use AsimSaleem\SchemaMarkupLite\Schema\Json;
use AsimSaleem\SchemaMarkupLite\Schema\OpeningHours;
use AsimSaleem\SchemaMarkupLite\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screen built on the Settings API.
 *
 * Saving goes through options.php: settings_fields() prints the nonce and
 * WordPress checks it plus the "manage_options" capability before calling
 * sanitize().
 */
final class SettingsPage {

	const SLUG  = 'wp-schema-markup-lite';
	const GROUP = 'wpsml';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WPSML_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Add the page under Settings.
	 *
	 * @return void
	 */
	public function add_page() {
		add_options_page(
			__( 'Schema Markup Lite', 'wp-schema-markup-lite' ),
			__( 'Schema Markup', 'wp-schema-markup-lite' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'options-general.php?page=' . self::SLUG ) ),
				esc_html__( 'Settings', 'wp-schema-markup-lite' )
			)
		);
		return $links;
	}

	/**
	 * Media library and the small helper script, only on this screen.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public function enqueue( $hook_suffix ) {
		if ( 'settings_page_' . self::SLUG !== $hook_suffix ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script(
			'wpsml-admin',
			plugins_url( 'assets/admin.js', WPSML_FILE ),
			array( 'jquery' ),
			WPSML_VERSION,
			true
		);
		wp_localize_script(
			'wpsml-admin',
			'wpsmlAdmin',
			array(
				'chooseLogo' => __( 'Choose a logo', 'wp-schema-markup-lite' ),
				'useLogo'    => __( 'Use this image', 'wp-schema-markup-lite' ),
				'copied'     => __( 'Copied', 'wp-schema-markup-lite' ),
			)
		);
	}

	/**
	 * Register the option, sections and fields.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			self::GROUP,
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => Settings::defaults(),
				'show_in_rest'      => false,
			)
		);

		foreach ( $this->sections() as $section_id => $section ) {
			add_settings_section( $section_id, $section['title'], array( $this, 'render_section' ), self::SLUG );
			foreach ( $section['fields'] as $key => $field ) {
				add_settings_field(
					'wpsml_' . $key,
					$field['label'],
					array( $this, 'render_field' ),
					self::SLUG,
					$section_id,
					array_merge(
						$field,
						array(
							'key'       => $key,
							'label_for' => in_array( $field['type'], array( 'checkbox', 'logo', 'post_types' ), true ) ? null : 'wpsml_' . $key,
						)
					)
				);
			}
		}
	}

	/**
	 * Sanitize callback: the framework-free sanitizer, WordPress-only checks,
	 * and notices for values that were dropped.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, mixed>
	 */
	public function sanitize( $input ) {
		$clean = Settings::sanitize( $input );
		if ( ! is_array( $input ) ) {
			return $clean;
		}

		if ( $clean['logo_id'] && ! wp_attachment_is_image( $clean['logo_id'] ) ) {
			$clean['logo_id'] = 0;
		}
		$clean['article_post_types'] = array_values( array_filter( $clean['article_post_types'], 'post_type_exists' ) );

		if ( ! empty( $input['postal_code'] ) && '' === $clean['postal_code'] ) {
			add_settings_error(
				Settings::OPTION,
				'wpsml_postal_code',
				'PK' === $clean['country']
					? __( 'The postal code was not saved: Pakistani postal codes have five digits, for example 75500 or 54000.', 'wp-schema-markup-lite' )
					: __( 'The postal code was not saved because it does not look valid.', 'wp-schema-markup-lite' )
			);
		}

		if ( isset( $input['opening_hours'] ) ) {
			$dropped = array();
			foreach ( OpeningHours::lines( $input['opening_hours'] ) as $line ) {
				if ( null === OpeningHours::parse_line( $line ) ) {
					$dropped[] = $line;
				}
			}
			if ( $dropped ) {
				add_settings_error(
					Settings::OPTION,
					'wpsml_opening_hours',
					sprintf(
						/* translators: %s: list of lines that could not be read. */
						__( 'These opening hours lines were not understood and were removed: %s. Use the format "Mon-Fri 09:00-18:00".', 'wp-schema-markup-lite' ),
						implode( '; ', array_map( 'sanitize_text_field', $dropped ) )
					)
				);
			}
		}

		if ( ( ! empty( $input['latitude'] ) || ! empty( $input['longitude'] ) ) && '' === $clean['latitude'] ) {
			add_settings_error(
				Settings::OPTION,
				'wpsml_geo',
				__( 'Latitude and longitude were not saved: enter both as decimal numbers, for example 24.8607 and 67.0011.', 'wp-schema-markup-lite' )
			);
		}

		return $clean;
	}

	/**
	 * Section and field definitions.
	 *
	 * @return array<string, array{title: string, description: string, fields: array<string, array>}>
	 */
	public function sections() {
		$types = array();
		foreach ( Settings::org_types() as $type => $local ) {
			$types[ $type ] = $local
				/* translators: %s: schema.org type, e.g. "Restaurant". */
				? sprintf( __( '%s (local business)', 'wp-schema-markup-lite' ), $type )
				: $type;
		}

		return array(
			'wpsml_organization' => array(
				'title'       => __( 'Organization', 'wp-schema-markup-lite' ),
				'description' => __( 'Who is behind this site. Used as the publisher of articles and the seller of products.', 'wp-schema-markup-lite' ),
				'fields'      => array(
					'org_type'    => array(
						'type'        => 'select',
						'label'       => __( 'Type', 'wp-schema-markup-lite' ),
						'options'     => $types,
						'description' => __( 'Pick a local business type if customers visit you at an address. Local businesses need an address below.', 'wp-schema-markup-lite' ),
					),
					'name'        => array(
						'type'        => 'text',
						'label'       => __( 'Name', 'wp-schema-markup-lite' ),
						'placeholder' => get_bloginfo( 'name' ),
						'description' => __( 'Leave empty to use the site title.', 'wp-schema-markup-lite' ),
					),
					'legal_name'  => array(
						'type'  => 'text',
						'label' => __( 'Legal name', 'wp-schema-markup-lite' ),
					),
					'description' => array(
						'type'  => 'textarea',
						'label' => __( 'Description', 'wp-schema-markup-lite' ),
						'rows'  => 3,
					),
					'logo_id'     => array(
						'type'        => 'logo',
						'label'       => __( 'Logo', 'wp-schema-markup-lite' ),
						'description' => __( 'Square or wide, at least 112 x 112 pixels. Without one, the theme\'s custom logo or the site icon is used.', 'wp-schema-markup-lite' ),
					),
					'telephone'   => array(
						'type'        => 'text',
						'label'       => __( 'Telephone', 'wp-schema-markup-lite' ),
						'placeholder' => '+92 300 0000000',
					),
					'email'       => array(
						'type'  => 'text',
						'label' => __( 'Email', 'wp-schema-markup-lite' ),
					),
					'same_as'     => array(
						'type'        => 'textarea',
						'label'       => __( 'Social profiles', 'wp-schema-markup-lite' ),
						'rows'        => 4,
						'description' => __( 'One URL per line: Facebook, Instagram, LinkedIn, YouTube, TikTok, Daraz store and so on.', 'wp-schema-markup-lite' ),
					),
				),
			),
			'wpsml_address'      => array(
				'title'       => __( 'Address and local business', 'wp-schema-markup-lite' ),
				'description' => __( 'The address is added to every organization type; location, hours and prices only to local businesses.', 'wp-schema-markup-lite' ),
				'fields'      => array(
					'street'              => array(
						'type'        => 'text',
						'label'       => __( 'Street address', 'wp-schema-markup-lite' ),
						'placeholder' => __( 'Shop 4, Main Boulevard, Gulberg III', 'wp-schema-markup-lite' ),
					),
					'city'                => array(
						'type'  => 'city',
						'label' => __( 'City', 'wp-schema-markup-lite' ),
					),
					'region'              => array(
						'type'  => 'region',
						'label' => __( 'Province / region', 'wp-schema-markup-lite' ),
					),
					'postal_code'         => array(
						'type'        => 'text',
						'label'       => __( 'Postal code', 'wp-schema-markup-lite' ),
						'placeholder' => '75500',
						'class'       => 'small-text',
						'description' => __( 'Five digits in Pakistan.', 'wp-schema-markup-lite' ),
					),
					'country'             => array(
						'type'        => 'text',
						'label'       => __( 'Country code', 'wp-schema-markup-lite' ),
						'class'       => 'small-text',
						'description' => __( 'Two-letter ISO code. PK for Pakistan.', 'wp-schema-markup-lite' ),
					),
					'latitude'            => array(
						'type'        => 'text',
						'label'       => __( 'Latitude', 'wp-schema-markup-lite' ),
						'placeholder' => '24.8607',
						'class'       => 'regular-text',
					),
					'longitude'           => array(
						'type'        => 'text',
						'label'       => __( 'Longitude', 'wp-schema-markup-lite' ),
						'placeholder' => '67.0011',
						'class'       => 'regular-text',
						'description' => __( 'In Google Maps, right-click your location and click the numbers to copy them.', 'wp-schema-markup-lite' ),
					),
					'opening_hours'       => array(
						'type'        => 'textarea',
						'label'       => __( 'Opening hours', 'wp-schema-markup-lite' ),
						'rows'        => 5,
						'placeholder' => "Mon-Thu 09:00-18:00\nFri 09:00-12:30\nFri 14:30-18:00\nSat 10am-4pm",
						'description' => __( 'One rule per line. Days: Mon, Monday, Mon-Fri, Sat, Sun, Daily, Weekdays, Weekends. Times: 09:00, 9am, 6:30pm, or 24h. Closing after midnight is fine (Fri 18:00-02:00).', 'wp-schema-markup-lite' ),
					),
					'price_range'         => array(
						'type'        => 'text',
						'label'       => __( 'Price range', 'wp-schema-markup-lite' ),
						'placeholder' => 'PKR 500 - 2000',
					),
					'currencies_accepted' => array(
						'type'        => 'text',
						'label'       => __( 'Currencies accepted', 'wp-schema-markup-lite' ),
						'class'       => 'regular-text',
						'description' => __( 'ISO codes, comma separated: PKR, USD.', 'wp-schema-markup-lite' ),
					),
					'payment_accepted'    => array(
						'type'        => 'text',
						'label'       => __( 'Payment methods', 'wp-schema-markup-lite' ),
						'placeholder' => __( 'Cash, Card, JazzCash, Easypaisa, Bank transfer', 'wp-schema-markup-lite' ),
					),
				),
			),
			'wpsml_types'        => array(
				'title'       => __( 'Schema types', 'wp-schema-markup-lite' ),
				'description' => __( 'Choose what is added to the page. Everything is printed as one connected JSON-LD graph.', 'wp-schema-markup-lite' ),
				'fields'      => array(
					'website'            => array(
						'type'        => 'checkbox',
						'label'       => __( 'WebSite', 'wp-schema-markup-lite' ),
						'description' => __( 'Site name and URL, which helps search engines show the right site name.', 'wp-schema-markup-lite' ),
					),
					'search_action'      => array(
						'type'        => 'checkbox',
						'label'       => __( 'Search box', 'wp-schema-markup-lite' ),
						'description' => __( 'Add a SearchAction pointing to the WordPress search (?s=).', 'wp-schema-markup-lite' ),
					),
					'article'            => array(
						'type'        => 'checkbox',
						'label'       => __( 'Article', 'wp-schema-markup-lite' ),
						'description' => __( 'Headline, dates, author, image and word count on single posts.', 'wp-schema-markup-lite' ),
					),
					'article_type'       => array(
						'type'    => 'select',
						'label'   => __( 'Article type', 'wp-schema-markup-lite' ),
						'options' => array_combine( Settings::article_types(), Settings::article_types() ),
					),
					'article_post_types' => array(
						'type'  => 'post_types',
						'label' => __( 'Article post types', 'wp-schema-markup-lite' ),
					),
					'breadcrumbs'        => array(
						'type'        => 'checkbox',
						'label'       => __( 'Breadcrumbs', 'wp-schema-markup-lite' ),
						'description' => __( 'BreadcrumbList for posts (with categories), pages (with parents), products, archives and search.', 'wp-schema-markup-lite' ),
					),
					'breadcrumb_home'    => array(
						'type'        => 'text',
						'label'       => __( 'Breadcrumb home label', 'wp-schema-markup-lite' ),
						'placeholder' => __( 'Home', 'wp-schema-markup-lite' ),
					),
					'faq'                => array(
						'type'        => 'checkbox',
						'label'       => __( 'FAQ', 'wp-schema-markup-lite' ),
						'description' => __( 'FAQPage from the "FAQ (Schema)" block.', 'wp-schema-markup-lite' ),
					),
					'product'            => array(
						'type'        => 'checkbox',
						'label'       => __( 'Product (WooCommerce)', 'wp-schema-markup-lite' ),
						'description' => function_exists( 'WC' )
							? __( 'Name, SKU, images, price in the store currency, availability and rating on product pages.', 'wp-schema-markup-lite' )
							: __( 'WooCommerce is not active, so this has no effect.', 'wp-schema-markup-lite' ),
					),
					'product_replace_wc' => array(
						'type'        => 'checkbox',
						'label'       => __( 'Replace WooCommerce markup', 'wp-schema-markup-lite' ),
						'description' => __( 'Stop WooCommerce from printing its own Product JSON-LD, so there is only one Product per page.', 'wp-schema-markup-lite' ),
					),
					'product_brand'      => array(
						'type'        => 'text',
						'label'       => __( 'Brand taxonomy or attribute', 'wp-schema-markup-lite' ),
						'placeholder' => 'product_brand',
						'class'       => 'regular-text',
						'description' => __( 'Leave empty for WooCommerce Brands, or enter an attribute such as pa_brand.', 'wp-schema-markup-lite' ),
					),
				),
			),
		);
	}

	/**
	 * Section intro text.
	 *
	 * @param array $args Section args (id, title, callback).
	 * @return void
	 */
	public function render_section( $args ) {
		$sections = $this->sections();
		if ( isset( $args['id'], $sections[ $args['id'] ] ) ) {
			printf( '<p>%s</p>', esc_html( $sections[ $args['id'] ]['description'] ) );
		}
	}

	/**
	 * Render a field.
	 *
	 * @param array $field Field definition plus "key".
	 * @return void
	 */
	public function render_field( $field ) {
		$settings = Settings::from_storage( get_option( Settings::OPTION, array() ) );
		$key      = $field['key'];
		$id       = 'wpsml_' . $key;
		$name     = Settings::OPTION . '[' . $key . ']';
		$value    = isset( $settings[ $key ] ) ? $settings[ $key ] : '';

		switch ( $field['type'] ) {
			case 'checkbox':
				printf(
					'<input type="hidden" name="%1$s" value="0" /><label for="%2$s"><input type="checkbox" id="%2$s" name="%1$s" value="1" %3$s /> %4$s</label>',
					esc_attr( $name ),
					esc_attr( $id ),
					checked( (bool) $value, true, false ),
					esc_html( $field['description'] )
				);
				return;

			case 'select':
				printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $field['options'] as $option_value => $label ) {
					printf(
						'<option value="%1$s" %2$s>%3$s</option>',
						esc_attr( (string) $option_value ),
						selected( (string) $value, (string) $option_value, false ),
						esc_html( $label )
					);
				}
				echo '</select>';
				break;

			case 'textarea':
				printf(
					'<textarea class="large-text" rows="%1$d" id="%2$s" name="%3$s" placeholder="%4$s">%5$s</textarea>',
					isset( $field['rows'] ) ? (int) $field['rows'] : 5,
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' ),
					esc_textarea( is_array( $value ) ? implode( "\n", $value ) : (string) $value )
				);
				break;

			case 'city':
				$this->render_city_field( $settings );
				break;

			case 'region':
				$this->render_region_field( $settings );
				break;

			case 'post_types':
				$this->render_post_types_field( $name, (array) $value );
				break;

			case 'logo':
				$this->render_logo_field( $name, (int) $value );
				break;

			case 'text':
			default:
				printf(
					'<input type="text" class="%1$s" id="%2$s" name="%3$s" value="%4$s" placeholder="%5$s" />',
					esc_attr( isset( $field['class'] ) ? $field['class'] : 'regular-text' ),
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value ),
					esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' )
				);
				break;
		}

		if ( ! empty( $field['description'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $field['description'] ) );
		}
	}

	/**
	 * City select grouped by province, plus a free text field for others.
	 *
	 * @param array $settings Settings.
	 * @return void
	 */
	private function render_city_field( array $settings ) {
		$by_province = array();
		foreach ( Address::cities() as $city => $code ) {
			$by_province[ $code ][] = $city;
		}

		printf( '<select id="wpsml_city" name="%s" class="wpsml-city">', esc_attr( Settings::OPTION . '[city]' ) );
		printf( '<option value="">%s</option>', esc_html__( 'Choose a city', 'wp-schema-markup-lite' ) );
		foreach ( Address::provinces() as $code => $province ) {
			if ( empty( $by_province[ $code ] ) ) {
				continue;
			}
			$cities = $by_province[ $code ];
			sort( $cities );
			printf( '<optgroup label="%s">', esc_attr( $province ) );
			foreach ( $cities as $city ) {
				printf( '<option value="%1$s" %2$s>%1$s</option>', esc_attr( $city ), selected( $settings['city'], $city, false ) );
			}
			echo '</optgroup>';
		}
		printf(
			'<option value="%1$s" %2$s>%3$s</option></select>',
			esc_attr( Address::OTHER_CITY ),
			selected( $settings['city'], Address::OTHER_CITY, false ),
			esc_html__( 'Other (type it below)', 'wp-schema-markup-lite' )
		);
		printf(
			'<p class="wpsml-city-other"><label for="wpsml_city_other" class="screen-reader-text">%1$s</label><input type="text" class="regular-text" id="wpsml_city_other" name="%2$s" value="%3$s" placeholder="%4$s" /></p>',
			esc_html__( 'Other city', 'wp-schema-markup-lite' ),
			esc_attr( Settings::OPTION . '[city_other]' ),
			esc_attr( $settings['city_other'] ),
			esc_attr__( 'Town or city not in the list', 'wp-schema-markup-lite' )
		);
		printf( '<p class="description">%s</p>', esc_html__( 'For a listed Pakistani city the province is filled in automatically.', 'wp-schema-markup-lite' ) );
	}

	/**
	 * Province select for Pakistan, free text elsewhere.
	 *
	 * @param array $settings Settings.
	 * @return void
	 */
	private function render_region_field( array $settings ) {
		$name = Settings::OPTION . '[region]';
		if ( 'PK' !== $settings['country'] ) {
			printf(
				'<input type="text" class="regular-text" id="wpsml_region" name="%1$s" value="%2$s" />',
				esc_attr( $name ),
				esc_attr( $settings['region'] )
			);
			return;
		}
		printf( '<select id="wpsml_region" name="%s">', esc_attr( $name ) );
		printf( '<option value="">%s</option>', esc_html__( 'From the city', 'wp-schema-markup-lite' ) );
		foreach ( Address::provinces() as $code => $province ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $code ), selected( $settings['region'], $code, false ), esc_html( $province ) );
		}
		echo '</select>';
	}

	/**
	 * Checkboxes for public post types.
	 *
	 * @param string   $name     Input name.
	 * @param string[] $selected Selected post types.
	 * @return void
	 */
	private function render_post_types_field( $name, array $selected ) {
		echo '<fieldset>';
		printf( '<input type="hidden" name="%s[]" value="" />', esc_attr( $name ) );
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			if ( in_array( $type->name, array( 'attachment', 'product' ), true ) ) {
				continue;
			}
			printf(
				'<label style="display:block;margin-bottom:4px;"><input type="checkbox" name="%1$s[]" value="%2$s" %3$s /> %4$s <code>%2$s</code></label>',
				esc_attr( $name ),
				esc_attr( $type->name ),
				checked( in_array( $type->name, $selected, true ), true, false ),
				esc_html( $type->labels->name )
			);
		}
		echo '</fieldset>';
	}

	/**
	 * Media library picker for the logo.
	 *
	 * @param string $name    Input name.
	 * @param int    $logo_id Attachment ID.
	 * @return void
	 */
	private function render_logo_field( $name, $logo_id ) {
		$preview = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';

		echo '<div class="wpsml-logo-field">';
		printf( '<input type="hidden" class="wpsml-logo-id" name="%1$s" value="%2$d" />', esc_attr( $name ), (int) $logo_id );
		printf(
			'<img class="wpsml-logo-preview" src="%1$s" alt="" style="max-width:220px;max-height:120px;display:%2$s;margin-bottom:8px;background:#f0f0f1;padding:4px;" />',
			esc_url( $preview ? $preview : '' ),
			$preview ? 'block' : 'none'
		);
		printf( '<button type="button" class="button wpsml-logo-choose">%s</button> ', esc_html__( 'Choose image', 'wp-schema-markup-lite' ) );
		printf(
			'<button type="button" class="button-link wpsml-logo-remove" style="display:%1$s;">%2$s</button>',
			$preview ? 'inline-block' : 'none',
			esc_html__( 'Remove', 'wp-schema-markup-lite' )
		);
		echo '</div>';
	}

	/**
	 * Render the page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		echo '<div class="wrap">';
		printf( '<h1>%s</h1>', esc_html__( 'Schema Markup Lite', 'wp-schema-markup-lite' ) );
		printf(
			'<p>%s</p>',
			esc_html__( 'Adds JSON-LD structured data to every page: your organization or local business, the website, articles, breadcrumbs, FAQs and WooCommerce products. Turn it off for a single post in the "Schema markup" box on the edit screen.', 'wp-schema-markup-lite' )
		);

		settings_errors( Settings::OPTION );

		echo '<form action="options.php" method="post">';
		settings_fields( self::GROUP );
		do_settings_sections( self::SLUG );
		submit_button();
		echo '</form>';

		$this->render_preview();
		$this->render_footer();
		echo '</div>';
	}

	/**
	 * Homepage JSON-LD preview with quick checks and links to testing tools.
	 *
	 * @return void
	 */
	private function render_preview() {
		$settings = Plugin::settings();
		$context  = array(
			'site' => Context::site( $settings ),
			'page' => array(
				'kind'        => 'front',
				'url'         => home_url( '/' ),
				'title'       => get_bloginfo( 'name' ),
				'description' => get_bloginfo( 'description' ),
			),
		);
		$document = Output::document( $settings, $context );

		printf( '<h2 id="wpsml-preview">%s</h2>', esc_html__( 'Homepage preview', 'wp-schema-markup-lite' ) );

		$warnings = array();
		if ( Settings::is_local_business( $settings['org_type'] ) && '' === $settings['street'] && '' === $settings['city'] ) {
			$warnings[] = __( 'Local businesses need an address. Add at least a street or a city.', 'wp-schema-markup-lite' );
		}
		if ( empty( $context['site']['logo_url'] ) ) {
			$warnings[] = __( 'No logo found. Choose one above, or set a custom logo or site icon in the theme.', 'wp-schema-markup-lite' );
		}
		foreach ( $warnings as $warning ) {
			printf( '<div class="notice notice-warning inline"><p>%s</p></div>', esc_html( $warning ) );
		}

		printf(
			'<p>%s</p>',
			wp_kses(
				sprintf(
					/* translators: 1: Rich Results Test URL, 2: Schema Markup Validator URL. */
					__( 'Test any page with Google\'s <a href="%1$s" target="_blank" rel="noopener noreferrer">Rich Results Test</a> or the <a href="%2$s" target="_blank" rel="noopener noreferrer">Schema Markup Validator</a>.', 'wp-schema-markup-lite' ),
					esc_url( 'https://search.google.com/test/rich-results?url=' . rawurlencode( home_url( '/' ) ) ),
					esc_url( 'https://validator.schema.org/#url=' . rawurlencode( home_url( '/' ) ) )
				),
				array(
					'a' => array(
						'href'   => array(),
						'target' => array(),
						'rel'    => array(),
					),
				)
			)
		);

		printf(
			'<textarea readonly class="large-text code wpsml-preview" rows="18" aria-label="%1$s">%2$s</textarea>',
			esc_attr__( 'Homepage JSON-LD', 'wp-schema-markup-lite' ),
			esc_textarea( Json::encode( $document, true ) )
		);
		printf( '<p><button type="button" class="button wpsml-copy" data-target=".wpsml-preview">%s</button></p>', esc_html__( 'Copy JSON-LD', 'wp-schema-markup-lite' ) );
	}

	/**
	 * Credit line.
	 *
	 * @return void
	 */
	private function render_footer() {
		printf(
			'<p class="wpsml-footer" style="margin-top:2em;color:#646970;">%s</p>',
			wp_kses(
				sprintf(
					/* translators: %s: author link. */
					__( 'Developed by %s', 'wp-schema-markup-lite' ),
					'<a href="https://www.asimsaleem.dev" target="_blank" rel="noopener noreferrer">Asim Saleem</a>'
				),
				array(
					'a' => array(
						'href'   => array(),
						'target' => array(),
						'rel'    => array(),
					),
				)
			)
		);
	}
}
