<?php
/**
 * Settings schema, defaults and sanitizer.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite;

use AsimSaleem\SchemaMarkupLite\Schema\Address;
use AsimSaleem\SchemaMarkupLite\Schema\OpeningHours;
use AsimSaleem\SchemaMarkupLite\Schema\Text;

defined( 'ABSPATH' ) || exit;

/**
 * All settings live in one array option. Framework-free so the sanitizer can
 * be unit tested; WordPress-only checks (attachment type, post types) are
 * done by the settings screen.
 */
final class Settings {

	const OPTION = 'wpsml_settings';

	const TEXT_MAX      = 200;
	const LONG_TEXT_MAX = 1000;
	const SAME_AS_MAX   = 20;
	const HOURS_MAX     = 21;

	/**
	 * Default values. An empty name means "use the site title".
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'org_type'            => 'Organization',
			'name'                => '',
			'legal_name'          => '',
			'description'         => '',
			'logo_id'             => 0,
			'telephone'           => '',
			'email'               => '',
			'same_as'             => array(),
			'street'              => '',
			'city'                => '',
			'city_other'          => '',
			'region'              => '',
			'postal_code'         => '',
			'country'             => 'PK',
			'latitude'            => '',
			'longitude'           => '',
			'opening_hours'       => array(),
			'price_range'         => '',
			'currencies_accepted' => 'PKR',
			'payment_accepted'    => '',
			'website'             => true,
			'search_action'       => true,
			'article'             => true,
			'article_type'        => 'BlogPosting',
			'article_post_types'  => array( 'post' ),
			'breadcrumbs'         => true,
			'breadcrumb_home'     => '',
			'faq'                 => true,
			'product'             => true,
			'product_replace_wc'  => true,
			'product_brand'       => '',
		);
	}

	/**
	 * Organization types offered on the settings screen.
	 *
	 * @return array<string, bool> schema.org type => whether it is a LocalBusiness.
	 */
	public static function org_types() {
		return array(
			'Organization'                => false,
			'Corporation'                 => false,
			'EducationalOrganization'     => false,
			'NGO'                         => false,
			'OnlineStore'                 => false,
			'LocalBusiness'               => true,
			'Store'                       => true,
			'Restaurant'                  => true,
			'CafeOrCoffeeShop'            => true,
			'Bakery'                      => true,
			'ProfessionalService'         => true,
			'LegalService'                => true,
			'AccountingService'           => true,
			'RealEstateAgent'             => true,
			'TravelAgency'                => true,
			'MedicalClinic'               => true,
			'Dentist'                     => true,
			'BeautySalon'                 => true,
			'HealthAndBeautyBusiness'     => true,
			'AutoRepair'                  => true,
			'HomeAndConstructionBusiness' => true,
			'LodgingBusiness'             => true,
			'Hotel'                       => true,
			'SportsActivityLocation'      => true,
		);
	}

	/**
	 * Whether a type is a LocalBusiness subtype.
	 *
	 * @param string $type schema.org type.
	 * @return bool
	 */
	public static function is_local_business( $type ) {
		$types = self::org_types();
		return isset( $types[ $type ] ) && $types[ $type ];
	}

	/**
	 * Article types offered for posts.
	 *
	 * @return string[]
	 */
	public static function article_types() {
		return array( 'BlogPosting', 'Article', 'NewsArticle', 'TechArticle' );
	}

	/**
	 * Sanitize a full settings array. Idempotent; missing checkboxes are false.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();
		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		$clean = array();

		$clean['org_type'] = isset( $input['org_type'] ) && array_key_exists( (string) $input['org_type'], self::org_types() )
			? (string) $input['org_type']
			: $defaults['org_type'];

		foreach ( array( 'name', 'legal_name', 'price_range', 'payment_accepted', 'breadcrumb_home', 'product_brand', 'street', 'city_other' ) as $key ) {
			$clean[ $key ] = isset( $input[ $key ] ) ? Text::plain( $input[ $key ], self::TEXT_MAX ) : '';
		}
		$clean['description'] = isset( $input['description'] ) ? Text::plain( $input['description'], self::LONG_TEXT_MAX ) : '';
		$clean['logo_id']     = isset( $input['logo_id'] ) ? max( 0, (int) $input['logo_id'] ) : 0;

		$clean['telephone'] = isset( $input['telephone'] ) ? self::telephone( $input['telephone'] ) : '';
		$clean['email']     = isset( $input['email'] ) && is_string( $input['email'] ) && filter_var( trim( $input['email'] ), FILTER_VALIDATE_EMAIL )
			? strtolower( trim( $input['email'] ) )
			: '';
		$clean['same_as']   = isset( $input['same_as'] ) ? self::urls( $input['same_as'] ) : array();

		// Address.
		$clean['country'] = isset( $input['country'] ) && is_string( $input['country'] ) && preg_match( '/^[A-Za-z]{2}$/', trim( $input['country'] ) )
			? strtoupper( trim( $input['country'] ) )
			: 'PK';
		$city             = isset( $input['city'] ) ? Text::plain( $input['city'], 100 ) : '';
		$cities           = Address::cities();
		if ( '' !== $city && Address::OTHER_CITY !== $city && ! isset( $cities[ $city ] ) ) {
			// Not in the list: keep it as free text.
			$clean['city_other'] = $city;
			$city                = Address::OTHER_CITY;
		}
		$clean['city']   = $city;
		$region          = isset( $input['region'] ) && is_string( $input['region'] ) ? trim( $input['region'] ) : '';
		$clean['region'] = 'PK' === $clean['country']
			? ( array_key_exists( strtoupper( $region ), Address::provinces() ) ? strtoupper( $region ) : '' )
			: Text::plain( $region, 100 );

		$clean['postal_code'] = isset( $input['postal_code'] ) ? Address::postal_code( $input['postal_code'], $clean['country'] ) : '';
		$clean['latitude']    = isset( $input['latitude'] ) ? self::coordinate( $input['latitude'], 90 ) : '';
		$clean['longitude']   = isset( $input['longitude'] ) ? self::coordinate( $input['longitude'], 180 ) : '';
		if ( '' === $clean['latitude'] || '' === $clean['longitude'] ) {
			$clean['latitude']  = '';
			$clean['longitude'] = '';
		}

		$clean['opening_hours'] = array();
		if ( isset( $input['opening_hours'] ) ) {
			foreach ( OpeningHours::lines( $input['opening_hours'] ) as $line ) {
				if ( null !== OpeningHours::parse_line( $line ) && count( $clean['opening_hours'] ) < self::HOURS_MAX ) {
					$clean['opening_hours'][] = Text::plain( $line, 100 );
				}
			}
		}

		$clean['currencies_accepted'] = self::currencies( isset( $input['currencies_accepted'] ) ? $input['currencies_accepted'] : '' );

		foreach ( array( 'website', 'search_action', 'article', 'breadcrumbs', 'faq', 'product', 'product_replace_wc' ) as $key ) {
			$clean[ $key ] = ! empty( $input[ $key ] );
		}

		$clean['article_type'] = isset( $input['article_type'] ) && in_array( $input['article_type'], self::article_types(), true )
			? $input['article_type']
			: $defaults['article_type'];

		$clean['article_post_types'] = array();
		if ( isset( $input['article_post_types'] ) && is_array( $input['article_post_types'] ) ) {
			foreach ( $input['article_post_types'] as $post_type ) {
				$post_type = is_string( $post_type ) ? strtolower( (string) preg_replace( '/[^a-z0-9_\-]/i', '', $post_type ) ) : '';
				if ( '' !== $post_type && ! in_array( $post_type, $clean['article_post_types'], true ) ) {
					$clean['article_post_types'][] = substr( $post_type, 0, 20 );
				}
			}
		}

		return $clean;
	}

	/**
	 * Stored value merged over defaults and sanitized.
	 *
	 * Unlike sanitize(), a missing checkbox keeps its default here, so new
	 * settings added in later versions start with their default.
	 *
	 * @param mixed $stored Value from get_option().
	 * @return array<string, mixed>
	 */
	public static function from_storage( $stored ) {
		if ( ! is_array( $stored ) ) {
			return self::defaults();
		}
		return self::sanitize( array_merge( self::defaults(), $stored ) );
	}

	/**
	 * Telephone: digits, spaces, "+", "-", "(" and ")" only.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function telephone( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$phone = trim( (string) preg_replace( '/[^0-9+\-() ]/', '', (string) $value ) );
		return preg_match( '/\d{4,}/', str_replace( array( ' ', '-', '(', ')' ), '', $phone ) ) ? substr( $phone, 0, 30 ) : '';
	}

	/**
	 * Profile URLs from a textarea or array: http(s) only, unique, capped.
	 *
	 * @param mixed $value Raw value.
	 * @return string[]
	 */
	public static function urls( $value ) {
		$urls = array();
		foreach ( OpeningHours::lines( $value ) as $line ) {
			$url = Text::url( $line );
			if ( '' !== $url && ! in_array( $url, $urls, true ) ) {
				$urls[] = $url;
			}
			if ( count( $urls ) >= self::SAME_AS_MAX ) {
				break;
			}
		}
		return $urls;
	}

	/**
	 * A latitude or longitude within +/- $limit, up to 7 decimals.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $limit 90 for latitude, 180 for longitude.
	 * @return string Empty string when invalid.
	 */
	public static function coordinate( $value, $limit ) {
		if ( ! is_scalar( $value ) || ! is_numeric( trim( (string) $value ) ) ) {
			return '';
		}
		$number = (float) $value;
		if ( abs( $number ) > $limit ) {
			return '';
		}
		return rtrim( rtrim( sprintf( '%.7F', $number ), '0' ), '.' );
	}

	/**
	 * Comma-separated ISO 4217 codes, for example "PKR" or "PKR, USD".
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function currencies( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		preg_match_all( '/\b[A-Za-z]{3}\b/', $value, $m );
		return implode( ', ', array_slice( array_unique( array_map( 'strtoupper', $m[0] ) ), 0, 5 ) );
	}
}
