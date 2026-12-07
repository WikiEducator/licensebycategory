<?php
/**
 * @file
 * @ingroup Extensions
 * @author Jim Tittsler <jim@OERfoundation.org>
 * @license GPL-2.0-or-later
 */

namespace MediaWiki\Extension\LicenseByCategory;

use MediaWiki\Config\Config;
use MediaWiki\Hook\SkinCopyrightFooterMessageHook;
use MediaWiki\Linker\LinkRenderer;
use MediaWiki\MainConfigNames;
use MediaWiki\Message\Message;
use MediaWiki\Output\Hook\BeforePageDisplayHook;

class Hooks implements BeforePageDisplayHook, SkinCopyrightFooterMessageHook {

	/**
	 * Licenses that override the wiki default, keyed by the suffix of their
	 * licensebycategory-copyright-* and licensebycategory-name-* messages.
	 */
	private const LICENSES = [
		'cc-by' => [
			'url' => 'https://creativecommons.org/licenses/by/4.0/',
			'icon' => 'cc-by.png',
		],
		'cc0' => [
			'url' => 'https://creativecommons.org/publicdomain/zero/1.0/',
			'icon' => 'cc0.png',
		],
		'pd' => [
			'url' => 'https://wikieducator.org/WikiEducator:Public_Domain',
			'icon' => 'pd.png',
		],
	];

	private Config $config;
	private LinkRenderer $linkRenderer;

	/** @var string|null Key in self::LICENSES of the license of the page being displayed */
	private ?string $license = null;

	public function __construct( Config $config, LinkRenderer $linkRenderer ) {
		$this->config = $config;
		$this->linkRenderer = $linkRenderer;
	}

	/**
	 * Work out which license applies from the page's categories.
	 *
	 * @param string[] $categories Category names, without namespace
	 * @return string|null Key in self::LICENSES, or null for the wiki's default license
	 */
	private static function getLicenseForCategories( array $categories ): ?string {
		// Category names may arrive in text or DB key form
		$categories = str_replace( ' ', '_', $categories );

		if ( in_array( 'CC0', $categories, true ) || in_array( 'CC-0', $categories, true ) ) {
			return 'cc0';
		}
		if ( in_array( 'Public_Domain', $categories, true ) ) {
			return 'pd';
		}
		if ( preg_grep( '/^cc-by(_pages|-[0-9.]+)?$/i', $categories ) ) {
			return 'cc-by';
		}
		return null;
	}

	/**
	 * Point <link rel="license"> and the footer copyright icon at the
	 * license selected by the page's categories.
	 *
	 * @inheritDoc
	 */
	public function onBeforePageDisplay( $out, $skin ): void {
		$this->license = self::getLicenseForCategories( $out->getCategories() );
		if ( $this->license === null ) {
			return;
		}
		$license = self::LICENSES[$this->license];

		$out->setCopyrightUrl( $license['url'] );

		// There is no hook or setter for the footer icons: the skin reads them
		// from the FooterIcons setting when it builds the footer, after this
		// hook has run, so the setting has to be changed for this request.
		global $wgFooterIcons;
		$wgFooterIcons['copyright']['copyright'] = [
			'url' => $license['url'],
			'src' => $this->config->get( MainConfigNames::ExtensionAssetsPath ) .
				'/LicenseByCategory/icons/' . $license['icon'],
			'alt' => $out->msg( 'licensebycategory-name-' . $this->license )->text(),
		];
	}

	/**
	 * Replace the footer copyright notice with one for the license
	 * selected by the page's categories.
	 *
	 * @inheritDoc
	 */
	public function onSkinCopyrightFooterMessage( $title, $type, &$msg ) {
		if ( $this->license === null ) {
			return;
		}

		$link = $this->linkRenderer->makeExternalLink(
			self::LICENSES[$this->license]['url'],
			new Message( 'licensebycategory-name-' . $this->license ),
			$title,
			'',
			[ 'rel' => 'license' ]
		);
		$msg = ( new Message( 'licensebycategory-copyright-' . $this->license ) )
			->rawParams( $link );
	}
}
