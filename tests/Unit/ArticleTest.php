<?php
/**
 * Article builder tests.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Unit;

use AsimSaleem\SchemaMarkupLite\Schema\Article;
use AsimSaleem\SchemaMarkupLite\Tests\Support\AssertsSchema;
use PHPUnit\Framework\TestCase;

final class ArticleTest extends TestCase {

	use AssertsSchema;

	private function post( array $overrides = array() ) {
		return array_merge(
			array(
				'type'           => 'BlogPosting',
				'url'            => 'https://example.com/hello-world/',
				'home_url'       => 'https://example.com',
				'headline'       => 'Hello world',
				'description'    => 'A first post.',
				'date_published' => '2026-12-01 10:00:00',
				'date_modified'  => '2026-12-10 18:30:00',
				'timezone'       => 'Asia/Karachi',
				'author'         => array(
					'id'   => 3,
					'name' => 'Example Author',
					'url'  => 'https://example.com/author/example/',
				),
				'images'         => array( 'https://example.com/wp-content/uploads/hero.jpg' ),
				'word_count'     => 512,
				'section'        => 'News',
				'keywords'       => array( 'karachi', 'wordpress' ),
				'language'       => 'en_US',
			),
			$overrides
		);
	}

	public function test_builds_article_and_author() {
		list( $article, $person ) = Article::build( $this->post() );

		$this->assertSame( 'BlogPosting', $article['@type'] );
		$this->assertSame( 'https://example.com/hello-world/#article', $article['@id'] );
		$this->assertSame( '2026-12-01T10:00:00+05:00', $article['datePublished'] );
		$this->assertSame( '2026-12-10T18:30:00+05:00', $article['dateModified'] );
		$this->assertSame( array( '@id' => 'https://example.com/#/schema/person/3' ), $article['author'] );
		$this->assertSame( 'https://example.com/hello-world/', $article['mainEntityOfPage'] );
		$this->assertSame( 512, $article['wordCount'] );
		$this->assertSame( 'karachi, wordpress', $article['keywords'] );
		$this->assertSame( 'en-US', $article['inLanguage'] );
		$this->assertSame( 'Example Author', $person['name'] );

		$this->assertValidGraph( array( $article, $person ) );
	}

	public function test_headline_is_cut_to_110_characters() {
		list( $article ) = Article::build( $this->post( array( 'headline' => str_repeat( 'Long headline words ', 12 ) ) ) );
		$this->assertLessThanOrEqual( 110, mb_strlen( $article['headline'] ) );
	}

	public function test_modified_before_published_uses_published() {
		list( $article ) = Article::build( $this->post( array( 'date_modified' => '2020-01-01 00:00:00' ) ) );
		$this->assertSame( $article['datePublished'], $article['dateModified'] );
	}

	public function test_links_to_publisher_and_web_page() {
		list( $article ) = Article::build(
			$this->post(
				array(
					'publisher_id' => 'https://example.com/#organization',
					'webpage_id'   => 'https://example.com/hello-world/#webpage',
				)
			)
		);
		$this->assertSame( array( '@id' => 'https://example.com/#organization' ), $article['publisher'] );
		$this->assertSame( array( '@id' => 'https://example.com/hello-world/#webpage' ), $article['mainEntityOfPage'] );
	}

	public function test_missing_required_data_returns_nothing() {
		$this->assertSame( array(), Article::build( $this->post( array( 'headline' => '' ) ) ) );
		$this->assertSame( array(), Article::build( $this->post( array( 'date_published' => 'garbage' ) ) ) );
		$this->assertSame( array(), Article::build( $this->post( array( 'author' => array() ) ) ) );
	}

	public function test_article_without_author_fails_validation() {
		list( $article ) = Article::build( $this->post() );
		unset( $article['author'] );
		$this->assertInvalidGraph( array( $article ), 'author is required' );
	}

	public function test_word_count_ignores_markup_and_shortcodes() {
		$content = "<!-- wp:paragraph --><p>One <strong>two</strong> three</p><!-- /wp:paragraph -->\n[gallery ids=\"1,2\"] four";
		$this->assertSame( 4, Article::word_count( $content ) );
		$this->assertSame( 2, Article::word_count( 'کراچی شہر' ) );
		$this->assertSame( 0, Article::word_count( '' ) );
	}
}
