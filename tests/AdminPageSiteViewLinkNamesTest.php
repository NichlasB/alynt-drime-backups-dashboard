<?php
/**
 * Accessible site detail link rendering regressions.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/admin-page-sites-list-test-harness.php';

/**
 * Tests the destination names of repeated Site Detail links.
 */
class AdminPageSiteViewLinkNamesTest extends TestCase {
	/**
	 * Repeated view buttons keep their visible label and include the correct site.
	 *
	 * @dataProvider site_view_cases
	 * @param string $surface Dashboard screen.
	 * @param string $visible_label Visible button label.
	 * @return void
	 */
	public function test_site_view_link_names_identify_their_destination( $surface, $visible_label ) {
		$harness = new Alynt_Drime_Backups_Dashboard_Admin_Page_Sites_List_Test_Harness();
		$rows    = array(
			array(
				'id'                => 7,
				'site_label'        => 'Alpha & <em>Preview</em>',
				'expected_origin'   => 'https://alpha.example.test',
				'enrollment_status' => 'active',
				'category'          => 'needs_attention',
			),
			array(
				'id'                => 8,
				'expected_origin'   => 'https://bravo.example.test',
				'enrollment_status' => 'active',
				'category'          => 'needs_attention',
			),
		);

		$before_get = $_GET;
		try {
			$_GET = array();
			if ( 'archived' === $surface ) {
				$_GET['archived'] = '1';
				foreach ( $rows as &$row ) {
					$row['enrollment_status'] = 'revoked';
					$row['archived_at']       = '2026-09-19 18:30:00';
				}
				unset( $row );
				$harness->sites->archived_rows = $rows;
			} else {
				$harness->sites->visible_rows = $rows;
			}

			$html = 'attention' === $surface ? $harness->attention_html() : $harness->sites_html();
		} finally {
			$_GET = $before_get;
		}

		$doc = new DOMDocument();
		$this->assertTrue( $doc->loadHTML( '<!doctype html><meta charset="utf-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING ) );
		$xpath = new DOMXPath( $doc );
		$links = $xpath->query( '//a[@class="button" and contains(@href, "tab=site&site_id=")]' );
		$this->assertCount( 2, $links );

		$names = array(
			7 => 'Alpha & <em>Preview</em>',
			8 => 'https://bravo.example.test',
		);
		foreach ( $links as $link ) {
			$this->assertSame( 1, preg_match( '/[?&]site_id=([0-9]+)$/', $link->getAttribute( 'href' ), $match ) );
			$site_id = (int) $match[1];
			$this->assertArrayHasKey( $site_id, $names );
			$suffix = $xpath->query( './span[@class="screen-reader-text"]', $link );
			$this->assertCount( 1, $suffix );
			$this->assertSame( $names[ $site_id ], trim( $suffix->item( 0 )->textContent ) );
			$this->assertSame( $visible_label . ' ' . $names[ $site_id ], $link->textContent );
			$this->assertSame( $visible_label, $link->firstChild->textContent );
			$this->assertCount( 0, $xpath->query( './span/*', $link ) );
			unset( $names[ $site_id ] );
		}
		$this->assertSame( array(), $names );
	}

	/**
	 * Screens with repeated View links.
	 *
	 * @return array<string,array{string,string}>
	 */
	public function site_view_cases() {
		return array(
			'Sites'                  => array( 'sites', 'View' ),
			'Archived Local Records' => array( 'archived', 'View' ),
			'Attention'              => array( 'attention', 'View Site' ),
		);
	}
}
