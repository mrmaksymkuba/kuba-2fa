<?php
/**
 * Donation links.
 *
 * One list, two groups: card checkouts and crypto checkouts. Both are just
 * URLs — provider pages that handle the payment themselves, so the plugin
 * never touches card data or wallet keys. An empty url hides the entry.
 *
 * @package Kuba2FA
 */

declare( strict_types=1 );

namespace Kuba2FA;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Donate {

	/**
	 * @return array<int, array<string, string>>
	 */
	public static function links(): array {
		return (array) apply_filters(
			'twofactor_wp_donate_links',
			array(
				array(
					'group' => 'card',
					'label' => __( 'Whop — card checkout', 'kuba-2fa' ),
					'url'   => 'https://whop.com/checkout/plan_N4x038yVlNJHg',
					'note'  => __( 'Apple Pay and Google Pay usually work there too.', 'kuba-2fa' ),
				),
				array(
					'group' => 'crypto',
					'label' => __( 'Paymento — crypto checkout', 'kuba-2fa' ),
					'url'   => 'https://app.paymento.io/payment-link/56d52dd8b871423ca7d33ea99f957b64',
					'note'  => __( 'Pick the coin and network on the Paymento page.', 'kuba-2fa' ),
				),
			)
		);
	}

	/**
	 * @return array<int, array<string, string>>
	 */
	public static function active(): array {
		return array_values(
			array_filter(
				self::links(),
				static function ( array $link ): bool {
					return ! empty( $link['url'] );
				}
			)
		);
	}

	/**
	 * @return array<int, array<string, string>>
	 */
	public static function group( string $group ): array {
		return array_values(
			array_filter(
				self::active(),
				static function ( array $link ) use ( $group ): bool {
					return $group === ( $link['group'] ?? '' );
				}
			)
		);
	}

	public static function has_any(): bool {
		return array() !== self::active();
	}
}
