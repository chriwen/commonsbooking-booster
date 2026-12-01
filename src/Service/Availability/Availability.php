<?php

namespace CommonsBooking\Service\Availability;

use CommonsBooking\Service\Index\Backfill;

/**
 * Entry point of the precomputed availability (stage 3).
 *
 * - {@see Reader}: map and items table read the day status from here.
 * - {@see Invalidator}: every change the index sees marks the affected pairs, synchronously in the same request.
 * - {@see Calculator}: (re)computes pairs after the response, in cron runs or when a reader finds no usable row.
 * - {@see Maintenance}: cron jobs, verification and WP-CLI.
 *
 * Booster off, index incomplete or filter commonsbooking_use_availability_cache = false: {@see self::isEnabled()}
 * is false and every day is computed live like in the original version. Downgrade: only reads/writes the booster tables; an older version ignores them, `booster purge` removes them.
 *
 * @see design/availability-precompute.md
 */
class Availability {

	/**
	 * Number of days after today that are precomputed.
	 */
	public const HORIZON_DAYS = 92;

	/**
	 * Rows older than this (seconds) are not used, to limit the effect of writes that bypass the hooks.
	 */
	public const MAX_AGE = DAY_IN_SECONDS;

	private static bool $initialized = false;

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		if ( self::$initialized ) {
			return;
		}
		self::$initialized = true;

		add_action( 'init', array( Schema::class, 'maybeInstall' ), 2 );
		Invalidator::init();
		Maintenance::init();
	}

	/**
	 * Returns true if map and items table use the precomputed availability.
	 * Requires a complete timeframe index. Can be switched off with the filter `commonsbooking_use_availability_cache`.
	 *
	 * @return bool
	 */
	public static function isEnabled(): bool {
		/**
		 * Allows to disable the precomputed availability (map and items table compute every day live then).
		 *
		 * @param bool $enabled
		 */
		if ( ! apply_filters( 'commonsbooking_use_availability_cache', true ) ) {
			return false;
		}

		return Schema::isInstalled() && Backfill::isReady();
	}

	/**
	 * Number of days from one date to another. Both are taken at noon UTC, so daylight saving changes cannot
	 * shift the result.
	 *
	 * @param string $from Y-m-d
	 * @param string $to Y-m-d
	 *
	 * @return int negative if $to is before $from
	 */
	public static function daysBetween( string $from, string $to ): int {
		return (int) round( ( strtotime( $to . ' 12:00 UTC' ) - strtotime( $from . ' 12:00 UTC' ) ) / DAY_IN_SECONDS );
	}

	/**
	 * First and last precomputed day.
	 *
	 * @return array{0: string, 1: string} Y-m-d
	 */
	public static function getHorizon(): array {
		/**
		 * Number of days after today that are precomputed. Larger values cost more time per recomputation.
		 *
		 * @param int $days
		 */
		$days  = max( 1, (int) apply_filters( 'commonsbooking_availability_horizon_days', self::HORIZON_DAYS ) );
		$today = date( 'Y-m-d' );

		return [
			date( 'Y-m-d', strtotime( $today . ' -1 day' ) ),
			date( 'Y-m-d', strtotime( $today . ' +' . $days . ' days' ) ),
		];
	}

	/**
	 * Maximum age of a stored row in seconds. Older rows are recomputed before they are used, to limit the
	 * effect of changes that bypassed the hooks (direct SQL, imports).
	 *
	 * @return int seconds
	 */
	public static function getMaxAge(): int {
		/**
		 * Rows computed longer ago are not used.
		 *
		 * @param int $seconds
		 */
		return (int) apply_filters( 'commonsbooking_availability_max_age', self::MAX_AGE );
	}
}
