<?php
/**
 * Organization / LocalBusiness node builder.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Schema;

use AsimSaleem\SchemaMarkupLite\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the publisher entity from the plugin settings.
 */
final class Organization {

	/**
	 * Build the node.
	 *
	 * @param array<string, mixed> $settings Sanitized settings.
	 * @param array<string, mixed> $site     home_url, name (site title), logo_url, logo_width, logo_height.
	 * @return array<string, mixed>|null Null without a name or URL.
	 */
	public static function build( array $settings, array $site ) {
		$home = isset( $site['home_url'] ) ? Text::url( $site['home_url'] ) : '';
		$name = ! empty( $settings['name'] ) ? Text::plain( $settings['name'], 200 ) : '';
		if ( '' === $name && isset( $site['name'] ) ) {
			$name = Text::plain( $site['name'], 200 );
		}
		if ( '' === $home || '' === $name ) {
			return null;
		}

		$type  = isset( $settings['org_type'] ) && array_key_exists( $settings['org_type'], Settings::org_types() ) ? $settings['org_type'] : 'Organization';
		$local = Settings::is_local_business( $type );

		$node = array(
			'@type' => $type,
			'@id'   => Ids::site( $home, 'organization' ),
			'name'  => $name,
			'url'   => Ids::home( $home ),
		);

		if ( ! empty( $settings['legal_name'] ) ) {
			$node['legalName'] = Text::plain( $settings['legal_name'], 200 );
		}
		if ( ! empty( $settings['description'] ) ) {
			$node['description'] = Text::plain( $settings['description'], 1000 );
		}

		$logo_url = isset( $site['logo_url'] ) ? Text::url( $site['logo_url'] ) : '';
		if ( '' !== $logo_url ) {
			$logo = array(
				'@type'      => 'ImageObject',
				'@id'        => Ids::site( $home, 'logo' ),
				'url'        => $logo_url,
				'contentUrl' => $logo_url,
			);
			if ( ! empty( $site['logo_width'] ) && ! empty( $site['logo_height'] ) ) {
				$logo['width']  = (int) $site['logo_width'];
				$logo['height'] = (int) $site['logo_height'];
			}
			$logo['caption'] = $name;
			$node['logo']    = $logo;
			$node['image']   = Ids::ref( $logo['@id'] );
		}

		if ( ! empty( $settings['telephone'] ) ) {
			$node['telephone'] = Settings::telephone( $settings['telephone'] );
		}
		if ( ! empty( $settings['email'] ) ) {
			$node['email'] = (string) $settings['email'];
		}
		if ( ! empty( $settings['same_as'] ) && is_array( $settings['same_as'] ) ) {
			$same_as = array_values( array_filter( array_map( array( Text::class, 'url' ), $settings['same_as'] ) ) );
			if ( $same_as ) {
				$node['sameAs'] = $same_as;
			}
		}

		$address = Address::build( $settings );
		if ( null !== $address ) {
			$node['address'] = $address;
		}

		if ( $local ) {
			$node = array_merge( $node, self::local_business( $settings ) );
		}

		return $node;
	}

	/**
	 * Properties only LocalBusiness types have.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return array<string, mixed>
	 */
	private static function local_business( array $settings ) {
		$extra = array();

		if ( isset( $settings['latitude'], $settings['longitude'] ) && '' !== $settings['latitude'] && '' !== $settings['longitude'] ) {
			$extra['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => (float) $settings['latitude'],
				'longitude' => (float) $settings['longitude'],
			);
		}

		$hours = OpeningHours::parse( isset( $settings['opening_hours'] ) ? $settings['opening_hours'] : array() );
		if ( $hours ) {
			$extra['openingHoursSpecification'] = $hours;
		}

		if ( ! empty( $settings['price_range'] ) ) {
			$extra['priceRange'] = Text::plain( $settings['price_range'], 100 );
		}
		if ( ! empty( $settings['currencies_accepted'] ) ) {
			$extra['currenciesAccepted'] = Settings::currencies( $settings['currencies_accepted'] );
		}
		if ( ! empty( $settings['payment_accepted'] ) ) {
			$extra['paymentAccepted'] = Text::plain( $settings['payment_accepted'], 200 );
		}

		return $extra;
	}
}
