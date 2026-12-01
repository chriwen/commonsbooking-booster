<?php

namespace CommonsBooking\Map;

use CommonsBooking\Helper\Wordpress;
use CommonsBooking\Model\Day;
use CommonsBooking\Service\Availability\Availability;
use CommonsBooking\Service\Availability\DayStatus;
use CommonsBooking\Service\Availability\Reader;
use DateInterval;
use DatePeriod;
use Exception;

class MapItemAvailable {

	/**
	 * Item is available
	 */
	const ITEM_AVAILABLE = 'available';


	/**
	 * Location closed because of holiday / official holiday
	 */
	const LOCATION_HOLIDAY = 'location-holiday';

	/**
	 * Item is partially booked
	 */
	const ITEM_PARTIALLY_BOOKED = 'partially-booked';

	/**
	 * Item is partially locked
	 */
	const ITEM_LOCKED = 'locked';


	/**
	 * Item is booked or blocked
	 */
	const ITEM_BOOKED = 'booked';

	/**
	 * No timeframe for item set
	 */
	const OUT_OF_TIMEFRAME = 'no-timeframe';

	/**
	 * Create availability data for items in the given locations.
	 *
	 * @since 2.11.4 Booster: reads the day status of all pairs at once from the precomputed availability ({@see
	 *               \CommonsBooking\Service\Availability\Reader::preload()}); without it Reader::evaluateLive()
	 *               computes them like before. Only the displayed days are evaluated.
	 *
	 * @param array<int, array<string, mixed>> $locations with postIDs as keys for an array with location data relevant for this map
	 * @param string                           $date_start
	 * @param string                           $date_end
	 *
	 * @return array <int, array<string, mixed>> postIDs of locations as keys for getCalendarDataArray data
	 * @throws Exception
	 */
	public static function create_items_availabilities( array $locations, string $date_start, string $date_end ): array {

		$startDay = new Day( $date_start );
		$endDay   = new Day( $date_end );
		$from     = $startDay->getFormattedDate( 'Y-m-d' );
		$to       = $endDay->getFormattedDate( 'Y-m-d' );

		$filter_period = new DatePeriod(
			Wordpress::getUTCDateTime( $date_start ),
			new DateInterval( 'P1D' ),
			Wordpress::getUTCDateTime( $date_end . ' +1 day' )
		);

		// precomputed availability: load the stored days and bookable timeframes of all pairs at once
		$reader = null;
		if ( Availability::isEnabled() ) {
			$reader = new Reader();
			$pairs  = [];
			foreach ( $locations as $location_id => $location ) {
				foreach ( $location['items'] as $item ) {
					$pairs[] = [ (int) $item['id'], (int) $location_id ];
				}
			}
			$reader->preload( $pairs );
		}

		foreach ( $locations as $location_id => &$location ) {
			foreach ( $location['items'] as &$item ) {

				// Init availability array
				$availability = [];
				foreach ( $filter_period as $date ) {
					$availability[] = [
						'date'   => $date->format( 'Y-m-d' ),
						'status' => self::OUT_OF_TIMEFRAME,
					];
				}

				// status of the days of the calendar data, same as Calendar::getCalendarDataArray( item, location, from, to )
				$statuses = $reader
					? $reader->getDayStatuses( (int) $item['id'], (int) $location_id, $from, $to, false, $from, $to )
					: Reader::evaluateLive( (int) $item['id'], (int) $location_id, $from, $to, false, $from, $to );

				$item['availability'] = self::markDays( $statuses['days'], $availability );
			}
		}

		return $locations;
	}

	/**
	 * Maps the day status of the calendar data to the status shown in the map.
	 *
	 * @since 2.11.4 Booster: replaces the day logic of markDaysInTimeframe(). Also active without the booster.
	 */
	private const STATUS_MAPPING = [
		DayStatus::NO_SLOTS               => self::ITEM_LOCKED,
		DayStatus::HOLIDAY                => self::LOCATION_HOLIDAY,
		DayStatus::BOOKED                 => self::ITEM_BOOKED,
		DayStatus::PARTIALLY_BOOKED_START => self::ITEM_PARTIALLY_BOOKED,
		DayStatus::PARTIALLY_BOOKED_END   => self::ITEM_PARTIALLY_BOOKED,
		DayStatus::LOCKED                 => self::ITEM_LOCKED,
		DayStatus::AVAILABLE              => self::ITEM_AVAILABLE,
	];

	/**
	 * Sets the map status of the days that are part of the calendar data.
	 * Uses the same rules as the items table ({@see DayStatus}), other days keep the status "no-timeframe".
	 *
	 * @since 2.11.4 Booster: replaces markDaysInTimeframe(): maps the shared day status (DayStatus) to the map status
	 *               ({@see self::STATUS_MAPPING}), so map and items table use the same day logic.
	 *
	 * @param array<string, string>                           $dayStatuses {@see DayStatus} by date
	 * @param array<int, array{date: string, status: string}> $availabilities
	 *
	 * @return array<int, array{date: string, status: string}>
	 */
	protected static function markDays( array $dayStatuses, array $availabilities ): array {
		foreach ( $availabilities as &$availability ) {
			if ( isset( $dayStatuses[ $availability['date'] ] ) ) {
				$availability['status'] = self::STATUS_MAPPING[ $dayStatuses[ $availability['date'] ] ];
			}
		}

		return $availabilities;
	}
}
