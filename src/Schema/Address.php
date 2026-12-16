<?php
/**
 * PostalAddress builder with Pakistani provinces, cities and postal codes.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Pakistani address data and a framework-free PostalAddress builder.
 *
 * Other countries work too: the city and region are then free text and the
 * postal code is only checked for a sane length.
 */
final class Address {

	/**
	 * Value of the city select that means "use the free text field".
	 */
	const OTHER_CITY = 'other';

	/**
	 * Provinces and territories of Pakistan, as used in addressRegion.
	 *
	 * @return array<string, string> ISO 3166-2 code => name.
	 */
	public static function provinces() {
		return array(
			'PK-PB' => 'Punjab',
			'PK-SD' => 'Sindh',
			'PK-KP' => 'Khyber Pakhtunkhwa',
			'PK-BA' => 'Balochistan',
			'PK-IS' => 'Islamabad Capital Territory',
			'PK-GB' => 'Gilgit-Baltistan',
			'PK-JK' => 'Azad Jammu and Kashmir',
		);
	}

	/**
	 * Larger Pakistani cities, with the province they belong to.
	 *
	 * @return array<string, string> City => ISO 3166-2 province code.
	 */
	public static function cities() {
		return array(
			'Karachi'          => 'PK-SD',
			'Lahore'           => 'PK-PB',
			'Islamabad'        => 'PK-IS',
			'Rawalpindi'       => 'PK-PB',
			'Faisalabad'       => 'PK-PB',
			'Multan'           => 'PK-PB',
			'Peshawar'         => 'PK-KP',
			'Quetta'           => 'PK-BA',
			'Hyderabad'        => 'PK-SD',
			'Gujranwala'       => 'PK-PB',
			'Sialkot'          => 'PK-PB',
			'Bahawalpur'       => 'PK-PB',
			'Sargodha'         => 'PK-PB',
			'Sukkur'           => 'PK-SD',
			'Larkana'          => 'PK-SD',
			'Sheikhupura'      => 'PK-PB',
			'Abbottabad'       => 'PK-KP',
			'Mardan'           => 'PK-KP',
			'Gujrat'           => 'PK-PB',
			'Sahiwal'          => 'PK-PB',
			'Rahim Yar Khan'   => 'PK-PB',
			'Dera Ghazi Khan'  => 'PK-PB',
			'Mirpur Khas'      => 'PK-SD',
			'Nawabshah'        => 'PK-SD',
			'Swat'             => 'PK-KP',
			'Gwadar'           => 'PK-BA',
			'Muzaffarabad'     => 'PK-JK',
			'Mirpur'           => 'PK-JK',
			'Gilgit'           => 'PK-GB',
			'Skardu'           => 'PK-GB',
			'Kasur'            => 'PK-PB',
			'Okara'            => 'PK-PB',
			'Jhelum'           => 'PK-PB',
			'Dera Ismail Khan' => 'PK-KP',
			'Chiniot'          => 'PK-PB',
			'Kohat'            => 'PK-KP',
		);
	}

	/**
	 * Whether a value is a valid Pakistani postal code (five digits).
	 *
	 * @param mixed $code Raw value.
	 * @return bool
	 */
	public static function is_valid_pk_postal_code( $code ) {
		return is_scalar( $code ) && 1 === preg_match( '/^[0-9]{5}$/', trim( (string) $code ) );
	}

	/**
	 * Normalise a postal code for a country. Pakistani codes must be five
	 * digits; elsewhere letters, digits, spaces and dashes up to 12 chars.
	 *
	 * @param mixed  $code    Raw value.
	 * @param string $country ISO 3166-1 alpha-2 code.
	 * @return string Empty string when invalid.
	 */
	public static function postal_code( $code, $country = 'PK' ) {
		if ( ! is_scalar( $code ) ) {
			return '';
		}
		$code = trim( (string) $code );
		if ( 'PK' === $country ) {
			return self::is_valid_pk_postal_code( $code ) ? $code : '';
		}
		return preg_match( '/^[A-Za-z0-9][A-Za-z0-9 \-]{1,11}$/', $code ) ? strtoupper( $code ) : '';
	}

	/**
	 * Province name for an ISO code or a name typed in any case.
	 *
	 * @param mixed $value Code ("PK-SD") or name ("sindh").
	 * @return string Province name, or empty string when unknown.
	 */
	public static function province_name( $value ) {
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return '';
		}
		$value     = trim( $value );
		$provinces = self::provinces();
		if ( isset( $provinces[ strtoupper( $value ) ] ) ) {
			return $provinces[ strtoupper( $value ) ];
		}
		foreach ( $provinces as $name ) {
			if ( 0 === strcasecmp( $name, $value ) ) {
				return $name;
			}
		}
		return '';
	}

	/**
	 * City to output: a listed city, or the free text when "other" is chosen.
	 *
	 * @param string $city  Selected city or "other".
	 * @param string $other Free text city.
	 * @return string
	 */
	public static function city_name( $city, $other = '' ) {
		$city = Text::plain( $city, 100 );
		if ( self::OTHER_CITY === $city || '' === $city ) {
			return Text::plain( $other, 100 );
		}
		return $city;
	}

	/**
	 * Build a PostalAddress node.
	 *
	 * Expected keys (all optional): street, city, city_other, region,
	 * postal_code, country. For Pakistan, a missing region is filled in from
	 * the city list.
	 *
	 * @param array<string, mixed> $fields Address fields.
	 * @return array<string, string>|null Null when there is nothing to output.
	 */
	public static function build( array $fields ) {
		$country = isset( $fields['country'] ) ? strtoupper( Text::plain( $fields['country'] ) ) : 'PK';
		if ( ! preg_match( '/^[A-Z]{2}$/', $country ) ) {
			$country = 'PK';
		}

		$street     = isset( $fields['street'] ) ? Text::plain( $fields['street'], 200 ) : '';
		$city       = self::city_name(
			isset( $fields['city'] ) ? (string) $fields['city'] : '',
			isset( $fields['city_other'] ) ? (string) $fields['city_other'] : ''
		);
		$raw_region = isset( $fields['region'] ) ? (string) $fields['region'] : '';
		$region     = 'PK' === $country ? self::province_name( $raw_region ) : Text::plain( $raw_region, 100 );
		$cities     = self::cities();
		if ( '' === $region && 'PK' === $country && isset( $cities[ $city ] ) ) {
			$region = self::province_name( $cities[ $city ] );
		}
		$postal = isset( $fields['postal_code'] ) ? self::postal_code( $fields['postal_code'], $country ) : '';

		if ( '' === $street && '' === $city && '' === $postal ) {
			return null;
		}

		return array_filter(
			array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => $street,
				'addressLocality' => $city,
				'addressRegion'   => $region,
				'postalCode'      => $postal,
				'addressCountry'  => $country,
			),
			'strlen'
		);
	}
}
