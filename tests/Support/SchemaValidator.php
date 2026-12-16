<?php
/**
 * JSON-LD checker used by the tests and by bin/validate-jsonld.php.
 *
 * Written separately from the plugin's builders on purpose: it encodes the
 * required and recommended properties from Google's structured data
 * documentation, so a builder bug cannot hide behind its own validator.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Support;

/**
 * Collects human-readable errors for a JSON-LD document.
 */
final class SchemaValidator {

	const ORGANIZATION_TYPES = array( 'Organization', 'Corporation', 'EducationalOrganization', 'NGO', 'OnlineStore' );

	const LOCAL_BUSINESS_TYPES = array(
		'LocalBusiness',
		'Store',
		'Restaurant',
		'CafeOrCoffeeShop',
		'Bakery',
		'ProfessionalService',
		'LegalService',
		'AccountingService',
		'RealEstateAgent',
		'TravelAgency',
		'MedicalClinic',
		'Dentist',
		'BeautySalon',
		'HealthAndBeautyBusiness',
		'AutoRepair',
		'HomeAndConstructionBusiness',
		'LodgingBusiness',
		'Hotel',
		'SportsActivityLocation',
	);

	const ARTICLE_TYPES = array( 'Article', 'BlogPosting', 'NewsArticle', 'TechArticle' );

	const PAGE_TYPES = array( 'WebPage', 'CollectionPage', 'SearchResultsPage', 'ProfilePage', 'AboutPage', 'ContactPage', 'ItemPage' );

	const AVAILABILITY = array( 'InStock', 'OutOfStock', 'PreOrder', 'BackOrder', 'Discontinued', 'LimitedAvailability', 'OnlineOnly', 'InStoreOnly', 'SoldOut', 'PreSale', 'MadeToOrder' );

	/**
	 * Errors found so far.
	 *
	 * @var string[]
	 */
	private $errors = array();

	/**
	 * Nodes by @id.
	 *
	 * @var array<string, array>
	 */
	private $nodes = array();

	/**
	 * Validate the contents of a <script type="application/ld+json"> element,
	 * or a full HTML fragment containing exactly one such element.
	 *
	 * @param string $html Script element or bare JSON.
	 * @return string[] Errors; empty when valid.
	 */
	public static function validate_html( $html ) {
		$html = trim( (string) $html );
		if ( 0 === strpos( $html, '<script' ) ) {
			if ( 1 !== substr_count( strtolower( $html ), '</script' ) ) {
				return array( 'The script element is closed more than once: content broke out of it.' );
			}
			if ( ! preg_match( '#^<script[^>]*type="application/ld\+json"[^>]*>(.*)</script>$#s', $html, $m ) ) {
				return array( 'Not a single application/ld+json script element.' );
			}
			$html = $m[1];
			if ( false !== strpbrk( $html, '<>' ) ) {
				return array( 'Raw "<" or ">" inside the script element; they must be escaped as \\u003C / \\u003E.' );
			}
		}
		return self::validate_json( $html );
	}

	/**
	 * Validate a JSON string.
	 *
	 * @param string $json JSON.
	 * @return string[]
	 */
	public static function validate_json( $json ) {
		$data = json_decode( (string) $json, true );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $data ) ) {
			return array( 'Invalid JSON: ' . json_last_error_msg() );
		}
		return self::validate( $data );
	}

	/**
	 * Validate a decoded document.
	 *
	 * @param array $document Document with @context and @graph (or a single node).
	 * @return string[]
	 */
	public static function validate( array $document ) {
		$validator = new self();
		return $validator->run( $document );
	}

	/**
	 * Run all checks.
	 *
	 * @param array $document Document.
	 * @return string[]
	 */
	private function run( array $document ) {
		if ( ! isset( $document['@context'] ) || ! in_array( $document['@context'], array( 'https://schema.org', 'https://schema.org/' ), true ) ) {
			$this->errors[] = '@context must be "https://schema.org".';
		}

		$graph = isset( $document['@graph'] ) ? $document['@graph'] : array( $document );
		if ( ! is_array( $graph ) || ! $graph || array_keys( $graph ) !== range( 0, count( $graph ) - 1 ) ) {
			$this->errors[] = '@graph must be a non-empty list.';
			return $this->errors;
		}

		foreach ( $graph as $index => $node ) {
			if ( ! is_array( $node ) ) {
				$this->errors[] = "@graph[$index] is not an object.";
				continue;
			}
			if ( empty( $node['@type'] ) || ! is_string( $node['@type'] ) ) {
				$this->errors[] = "@graph[$index] has no @type.";
				continue;
			}
			if ( empty( $node['@id'] ) || ! is_string( $node['@id'] ) || ! preg_match( '#^https?://[^\s]+\#.+$#', $node['@id'] ) ) {
				$this->errors[] = "{$node['@type']} has no absolute @id with a fragment.";
				continue;
			}
			if ( isset( $this->nodes[ $node['@id'] ] ) ) {
				$this->errors[] = "Duplicate @id {$node['@id']}.";
			}
			$this->nodes[ $node['@id'] ] = $node;
		}

		foreach ( $this->nodes as $node ) {
			$this->check_node( $node );
		}

		array_walk_recursive(
			$graph,
			function ( $value, $key ) {
				if ( '@id' === $key && is_string( $value ) && false !== strpos( $value, '#' ) && ! $this->resolves( $value ) ) {
					$this->errors[] = "Reference to unknown @id $value.";
				}
			}
		);

		return array_values( array_unique( $this->errors ) );
	}

	/**
	 * Whether an @id is defined anywhere in the graph (top level or nested).
	 *
	 * @param string $id Id.
	 * @return bool
	 */
	private function resolves( $id ) {
		if ( isset( $this->nodes[ $id ] ) ) {
			return true;
		}
		return self::defines( $this->nodes, $id );
	}

	/**
	 * Whether $data contains a nested node that defines $id. A bare
	 * {"@id": "..."} is a reference, not a definition.
	 *
	 * @param mixed  $data Data.
	 * @param string $id   Id.
	 * @return bool
	 */
	private static function defines( $data, $id ) {
		if ( ! is_array( $data ) ) {
			return false;
		}
		if ( isset( $data['@id'] ) && $data['@id'] === $id && count( $data ) > 1 ) {
			return true;
		}
		foreach ( $data as $value ) {
			if ( self::defines( $value, $id ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Type-specific checks.
	 *
	 * @param array $node Node.
	 * @return void
	 */
	private function check_node( array $node ) {
		$type = $node['@type'];

		if ( in_array( $type, self::ORGANIZATION_TYPES, true ) || in_array( $type, self::LOCAL_BUSINESS_TYPES, true ) ) {
			$this->check_organization( $node, in_array( $type, self::LOCAL_BUSINESS_TYPES, true ) );
		} elseif ( 'WebSite' === $type ) {
			$this->check_website( $node );
		} elseif ( in_array( $type, self::PAGE_TYPES, true ) ) {
			$this->require_text( $node, array( 'url', 'name' ) );
		} elseif ( in_array( $type, self::ARTICLE_TYPES, true ) ) {
			$this->check_article( $node );
		} elseif ( 'BreadcrumbList' === $type ) {
			$this->check_breadcrumbs( $node );
		} elseif ( 'FAQPage' === $type ) {
			$this->check_faq( $node );
		} elseif ( 'Product' === $type ) {
			$this->check_product( $node );
		} elseif ( 'Person' === $type ) {
			$this->require_text( $node, array( 'name' ) );
		} elseif ( 'ImageObject' === $type ) {
			$this->require_url( $node, 'url' );
		}
	}

	/**
	 * Organization and LocalBusiness.
	 *
	 * @param array $node  Node.
	 * @param bool  $local LocalBusiness subtype.
	 * @return void
	 */
	private function check_organization( array $node, $local ) {
		$this->require_text( $node, array( 'name' ) );
		$this->require_url( $node, 'url' );
		if ( isset( $node['logo'] ) ) {
			$logo = $node['logo'];
			if ( ! is_array( $logo ) || ( empty( $logo['url'] ) && empty( $logo['@id'] ) ) ) {
				$this->errors[] = "{$node['@type']}.logo must be an ImageObject with a url.";
			}
		}
		if ( isset( $node['sameAs'] ) ) {
			foreach ( (array) $node['sameAs'] as $url ) {
				if ( ! is_string( $url ) || ! preg_match( '#^https?://#', $url ) ) {
					$this->errors[] = "{$node['@type']}.sameAs contains a non-URL value.";
				}
			}
		}

		if ( ! $local ) {
			if ( isset( $node['address'] ) ) {
				$this->check_address( $node['address'], $node['@type'] );
			}
			return;
		}

		if ( empty( $node['address'] ) ) {
			$this->errors[] = "{$node['@type']} (LocalBusiness) needs an address.";
		} else {
			$this->check_address( $node['address'], $node['@type'] );
		}
		if ( isset( $node['geo'] ) ) {
			$geo = $node['geo'];
			if ( ! isset( $geo['latitude'], $geo['longitude'] ) || ! is_numeric( $geo['latitude'] ) || ! is_numeric( $geo['longitude'] )
				|| abs( $geo['latitude'] ) > 90 || abs( $geo['longitude'] ) > 180 ) {
				$this->errors[] = "{$node['@type']}.geo needs numeric latitude and longitude.";
			}
		}
		if ( isset( $node['openingHoursSpecification'] ) ) {
			foreach ( (array) $node['openingHoursSpecification'] as $spec ) {
				if ( ! isset( $spec['dayOfWeek'], $spec['opens'], $spec['closes'] )
					|| ! preg_match( '/^\d{2}:\d{2}$/', $spec['opens'] ) || ! preg_match( '/^\d{2}:\d{2}$/', $spec['closes'] ) ) {
					$this->errors[] = "{$node['@type']}.openingHoursSpecification needs dayOfWeek, opens and closes (HH:MM).";
				}
			}
		}
	}

	/**
	 * PostalAddress.
	 *
	 * @param mixed  $address Address.
	 * @param string $owner   Owner type, for messages.
	 * @return void
	 */
	private function check_address( $address, $owner ) {
		if ( ! is_array( $address ) || 'PostalAddress' !== ( isset( $address['@type'] ) ? $address['@type'] : '' ) ) {
			$this->errors[] = "$owner.address must be a PostalAddress.";
			return;
		}
		if ( empty( $address['streetAddress'] ) && empty( $address['addressLocality'] ) ) {
			$this->errors[] = "$owner.address needs streetAddress or addressLocality.";
		}
		if ( empty( $address['addressCountry'] ) || ! preg_match( '/^[A-Z]{2}$/', $address['addressCountry'] ) ) {
			$this->errors[] = "$owner.address.addressCountry must be a two-letter ISO code.";
		}
		if ( isset( $address['addressCountry'], $address['postalCode'] ) && 'PK' === $address['addressCountry'] && ! preg_match( '/^\d{5}$/', $address['postalCode'] ) ) {
			$this->errors[] = "$owner.address.postalCode must be five digits in Pakistan.";
		}
	}

	/**
	 * WebSite with optional SearchAction.
	 *
	 * @param array $node Node.
	 * @return void
	 */
	private function check_website( array $node ) {
		$this->require_text( $node, array( 'name' ) );
		$this->require_url( $node, 'url' );
		if ( ! isset( $node['potentialAction'] ) ) {
			return;
		}
		foreach ( (array) $node['potentialAction'] as $action ) {
			if ( ! is_array( $action ) || 'SearchAction' !== ( isset( $action['@type'] ) ? $action['@type'] : '' ) ) {
				continue;
			}
			$template = isset( $action['target']['urlTemplate'] ) ? $action['target']['urlTemplate'] : ( isset( $action['target'] ) && is_string( $action['target'] ) ? $action['target'] : '' );
			if ( false === strpos( $template, '{search_term_string}' ) || ! preg_match( '#^https?://#', $template ) ) {
				$this->errors[] = 'SearchAction target must be an absolute URL containing {search_term_string}.';
			}
			if ( ! isset( $action['query-input'] ) || 'required name=search_term_string' !== $action['query-input'] ) {
				$this->errors[] = 'SearchAction query-input must be "required name=search_term_string".';
			}
		}
	}

	/**
	 * Article types.
	 *
	 * @param array $node Node.
	 * @return void
	 */
	private function check_article( array $node ) {
		$type = $node['@type'];
		$this->require_text( $node, array( 'headline' ) );
		if ( isset( $node['headline'] ) && is_string( $node['headline'] ) && mb_strlen( $node['headline'] ) > 110 ) {
			$this->errors[] = "$type.headline is longer than 110 characters.";
		}
		foreach ( array( 'datePublished', 'dateModified' ) as $property ) {
			if ( 'datePublished' === $property && empty( $node[ $property ] ) ) {
				$this->errors[] = "$type.datePublished is required.";
				continue;
			}
			if ( isset( $node[ $property ] ) && ! self::is_iso8601( $node[ $property ] ) ) {
				$this->errors[] = "$type.$property must be ISO 8601 with a time zone.";
			}
		}
		if ( empty( $node['author'] ) ) {
			$this->errors[] = "$type.author is required.";
		} else {
			$authors = isset( $node['author']['@id'] ) || isset( $node['author']['name'] ) ? array( $node['author'] ) : $node['author'];
			foreach ( $authors as $author ) {
				$resolved = isset( $author['@id'], $this->nodes[ $author['@id'] ] ) ? $this->nodes[ $author['@id'] ] : $author;
				if ( empty( $resolved['name'] ) ) {
					$this->errors[] = "$type.author needs a name.";
				}
			}
		}
		if ( isset( $node['image'] ) ) {
			foreach ( (array) $node['image'] as $image ) {
				$url = is_array( $image ) ? ( isset( $image['url'] ) ? $image['url'] : '' ) : $image;
				if ( ! is_string( $url ) || ! preg_match( '#^https?://#', $url ) ) {
					$this->errors[] = "$type.image must be absolute URLs.";
				}
			}
		}
	}

	/**
	 * BreadcrumbList.
	 *
	 * @param array $node Node.
	 * @return void
	 */
	private function check_breadcrumbs( array $node ) {
		if ( empty( $node['itemListElement'] ) || ! is_array( $node['itemListElement'] ) ) {
			$this->errors[] = 'BreadcrumbList.itemListElement must be a non-empty list.';
			return;
		}
		$items = array_values( $node['itemListElement'] );
		$last  = count( $items ) - 1;
		foreach ( $items as $index => $item ) {
			$position = $index + 1;
			if ( ! isset( $item['@type'] ) || 'ListItem' !== $item['@type'] ) {
				$this->errors[] = "Breadcrumb $position is not a ListItem.";
			}
			if ( ! isset( $item['position'] ) || $position !== $item['position'] ) {
				$this->errors[] = "Breadcrumb positions must be 1..n in order (item $position).";
			}
			if ( empty( $item['name'] ) || ! is_string( $item['name'] ) ) {
				$this->errors[] = "Breadcrumb $position needs a name.";
			}
			if ( $index < $last && ( empty( $item['item'] ) || ! preg_match( '#^https?://#', (string) $item['item'] ) ) ) {
				$this->errors[] = "Breadcrumb $position needs an absolute item URL (only the last one may omit it).";
			}
		}
	}

	/**
	 * FAQPage.
	 *
	 * @param array $node Node.
	 * @return void
	 */
	private function check_faq( array $node ) {
		if ( empty( $node['mainEntity'] ) || ! is_array( $node['mainEntity'] ) ) {
			$this->errors[] = 'FAQPage.mainEntity must be a non-empty list of Question.';
			return;
		}
		foreach ( $node['mainEntity'] as $index => $question ) {
			$n = $index + 1;
			if ( ! isset( $question['@type'] ) || 'Question' !== $question['@type'] || empty( $question['name'] ) ) {
				$this->errors[] = "FAQ question $n needs @type Question and a name.";
			}
			$answer = isset( $question['acceptedAnswer'] ) ? $question['acceptedAnswer'] : null;
			if ( ! is_array( $answer ) || ! isset( $answer['@type'] ) || 'Answer' !== $answer['@type'] || empty( $answer['text'] ) ) {
				$this->errors[] = "FAQ question $n needs an acceptedAnswer of type Answer with text.";
			}
		}
	}

	/**
	 * Product.
	 *
	 * @param array $node Node.
	 * @return void
	 */
	private function check_product( array $node ) {
		$this->require_text( $node, array( 'name' ) );
		if ( empty( $node['offers'] ) && empty( $node['review'] ) && empty( $node['aggregateRating'] ) ) {
			$this->errors[] = 'Product needs offers, review or aggregateRating.';
		}
		if ( ! empty( $node['offers'] ) ) {
			$offers = isset( $node['offers']['@type'] ) ? array( $node['offers'] ) : $node['offers'];
			foreach ( $offers as $offer ) {
				$this->check_offer( $offer );
			}
		}
		if ( ! empty( $node['aggregateRating'] ) ) {
			$rating = $node['aggregateRating'];
			if ( ! isset( $rating['ratingValue'] ) || ! is_numeric( $rating['ratingValue'] ) ) {
				$this->errors[] = 'AggregateRating.ratingValue must be numeric.';
			}
			if ( empty( $rating['reviewCount'] ) && empty( $rating['ratingCount'] ) ) {
				$this->errors[] = 'AggregateRating needs reviewCount or ratingCount above zero.';
			}
		}
	}

	/**
	 * Offer or AggregateOffer.
	 *
	 * @param mixed $offer Offer.
	 * @return void
	 */
	private function check_offer( $offer ) {
		$type = is_array( $offer ) && isset( $offer['@type'] ) ? $offer['@type'] : '';
		if ( 'Offer' === $type ) {
			if ( ! isset( $offer['price'] ) || ! is_numeric( $offer['price'] ) ) {
				$this->errors[] = 'Offer.price must be numeric (no currency symbols or thousands separators).';
			}
		} elseif ( 'AggregateOffer' === $type ) {
			if ( ! isset( $offer['lowPrice'] ) || ! is_numeric( $offer['lowPrice'] ) ) {
				$this->errors[] = 'AggregateOffer.lowPrice must be numeric.';
			}
		} else {
			$this->errors[] = 'Product.offers must be Offer or AggregateOffer.';
			return;
		}
		if ( empty( $offer['priceCurrency'] ) || ! preg_match( '/^[A-Z]{3}$/', $offer['priceCurrency'] ) ) {
			$this->errors[] = "$type.priceCurrency must be an ISO 4217 code such as PKR.";
		}
		if ( isset( $offer['availability'] ) ) {
			$name = (string) preg_replace( '#^https?://schema\.org/#', '', (string) $offer['availability'] );
			if ( $name === $offer['availability'] || ! in_array( $name, self::AVAILABILITY, true ) ) {
				$this->errors[] = "$type.availability must be a https://schema.org/ItemAvailability URL.";
			}
		}
	}

	/**
	 * Require non-empty string properties.
	 *
	 * @param array    $node       Node.
	 * @param string[] $properties Properties.
	 * @return void
	 */
	private function require_text( array $node, array $properties ) {
		foreach ( $properties as $property ) {
			if ( empty( $node[ $property ] ) || ! is_string( $node[ $property ] ) || '' === trim( $node[ $property ] ) ) {
				$this->errors[] = "{$node['@type']}.$property is required.";
			}
		}
	}

	/**
	 * Require an absolute URL property.
	 *
	 * @param array  $node     Node.
	 * @param string $property Property.
	 * @return void
	 */
	private function require_url( array $node, $property ) {
		if ( empty( $node[ $property ] ) || ! is_string( $node[ $property ] ) || ! preg_match( '#^https?://#', $node[ $property ] ) ) {
			$this->errors[] = "{$node['@type']}.$property must be an absolute URL.";
		}
	}

	/**
	 * ISO 8601 date-time with offset, or a plain date.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function is_iso8601( $value ) {
		return is_string( $value )
			&& 1 === preg_match( '/^\d{4}-\d{2}-\d{2}(T\d{2}:\d{2}(:\d{2})?(\.\d+)?(Z|[+\-]\d{2}:\d{2}))?$/', $value );
	}
}
