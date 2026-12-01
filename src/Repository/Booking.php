<?php


namespace CommonsBooking\Repository;

use CommonsBooking\Helper\Wordpress;
use CommonsBooking\Plugin;
use CommonsBooking\Wordpress\CustomPostType\Timeframe;
use Exception;
use WP_Post;
use WP_Query;

class Booking extends PostRepository {

	/**
	 * Returns 0:00 timestamp for day of $timestamp.
	 *
	 * @param int $timestamp
	 *
	 * @return false|int
	 */
	protected static function getStartTimestamp( int $timestamp ): bool|int {
		return strtotime( 'midnight', $timestamp );
	}

	/**
	 * Returns 23:59 timestamp for day of $timestamp.
	 *
	 * @param int $startTimestamp
	 *
	 * @return false|int
	 */
	protected static function getEndTimestamp( int $startTimestamp ): bool|int {
		return strtotime( '+23 Hours +59 Minutes +59 Seconds', $startTimestamp );
	}

	/**
	 * Returns bookings ending at day of timestamp.
	 *
	 * @since 2.11.4 Booster: uses the index via {@see self::findViaIndex()} if available, otherwise (or for unsupported
	 *               $customArgs) the original WP_Query.
	 *
	 * @param int                  $timestamp
	 * @param array<string, mixed> $customArgs WP_Query compatible args
	 *
	 * @return \CommonsBooking\Model\Booking[]
	 * @throws Exception
	 */
	public static function getEndingBookingsByDate( int $timestamp, array $customArgs = [] ): array {
		$startTimestamp = self::getStartTimestamp( $timestamp );
		$endTimestamp   = self::getEndTimestamp( $startTimestamp );

		$fromIndex = self::findViaIndex(
			[
				'require_end' => true,
				'end_min'     => $startTimestamp,
				'end_max'     => $endTimestamp,
			],
			$customArgs,
			[ 'confirmed', 'unconfirmed' ]
		);
		if ( $fromIndex !== null ) {
			return $fromIndex;
		}

		// Default query
		$args = array(
			'post_type'   => \CommonsBooking\Wordpress\CustomPostType\Booking::$postType,
			'meta_query'  => array(
				'relation' => 'AND',
				array(
					'key'     => \CommonsBooking\Model\Timeframe::REPETITION_END,
					'value'   => $endTimestamp,
					'compare' => '<=',
					'type'    => 'numeric',
				),
				array(
					'key'     => \CommonsBooking\Model\Timeframe::REPETITION_END,
					'value'   => $startTimestamp,
					'compare' => '>=',
					'type'    => 'numeric',
				),
				array(
					'key'     => 'type',
					'value'   => Timeframe::BOOKING_ID,
					'compare' => '=',
				),
			),
			'post_status' => array( 'confirmed', 'unconfirmed' ),
			'nopaging'    => true,
		);

		// Overwrite args with passed custom args
		$args = array_merge( $args, $customArgs );

		return self::getModelsFromQuery( $args );
	}

	/**
	 * Returns bookings beginning at day of timestamp.
	 *
	 * @since 2.11.4 Booster: uses the index via {@see self::findViaIndex()} if available, otherwise (or for unsupported
	 *               $customArgs) the original WP_Query.
	 *
	 * @param int                  $timestamp
	 * @param array<string, mixed> $customArgs WP_Query compatible args
	 *
	 * @return \CommonsBooking\Model\Booking[]
	 * @throws Exception
	 */
	public static function getBeginningBookingsByDate( int $timestamp, array $customArgs = [] ): array {
		$startTimestamp = self::getStartTimestamp( $timestamp );
		$endTimestamp   = self::getEndTimestamp( $startTimestamp );

		$fromIndex = self::findViaIndex(
			[
				'start_min' => $startTimestamp,
				'start_max' => $endTimestamp,
			],
			$customArgs,
			[ 'confirmed' ]
		);
		if ( $fromIndex !== null ) {
			return $fromIndex;
		}

		// Default query
		$args = array(
			'post_type'   => \CommonsBooking\Wordpress\CustomPostType\Booking::$postType,
			'meta_query'  => array(
				'relation' => 'AND',
				array(
					'key'     => \CommonsBooking\Model\Timeframe::REPETITION_START,
					'value'   => $endTimestamp,
					'compare' => '<=',
					'type'    => 'numeric',
				),
				array(
					'key'     => \CommonsBooking\Model\Timeframe::REPETITION_START,
					'value'   => $startTimestamp,
					'compare' => '>=',
					'type'    => 'numeric',
				),
				array(
					'key'     => 'type',
					'value'   => Timeframe::BOOKING_ID,
					'compare' => '=',
					'type'    => 'numeric',
				),
			),
			'post_status' => array( 'confirmed' ),
			'nopaging'    => true,
		);

		// Overwrite args with passed custom args
		$args = array_merge( $args, $customArgs );

		$query = new WP_Query( $args );
		if ( $query->have_posts() ) {
			$posts = $query->get_posts();
			foreach ( $posts as &$post ) {
				$post = new \CommonsBooking\Model\Booking( $post );
			}
			/** @var \CommonsBooking\Model\Booking[] $posts */
			return $posts;
		}

		return [];
	}

	/**
	 * @since 2.11.4 Booster: uses the index via {@see self::findViaIndex()} if available, otherwise (or for unsupported
	 *               $customArgs) the original WP_Query.
	 *
	 * @param int $startDateTimestamp
	 * @param int $endDateTimestamp
	 * @param int $locationId
	 * @param int $itemId
	 *
	 * @return null|\CommonsBooking\Model\Booking
	 * @throws Exception
	 */
	public static function getByDate( int $startDateTimestamp, int $endDateTimestamp, int $locationId, int $itemId ): ?\CommonsBooking\Model\Booking {
		$fromIndex = self::findViaIndex(
			[
				'start_min' => $startDateTimestamp,
				'start_max' => $startDateTimestamp,
				'end_exact' => $endDateTimestamp,
				'items'     => [ $itemId ],
				'locations' => [ $locationId ],
			],
			[],
			[ 'confirmed', 'unconfirmed' ]
		);
		if ( $fromIndex !== null ) {
			if ( count( $fromIndex ) > 1 ) {
				// This shouldn't happen.
				throw new Exception( __CLASS__ . '::' . __LINE__ . ': Found more than one bookings' );
			}

			return $fromIndex ? reset( $fromIndex ) : null;
		}

		$bookings = self::findForItemLegacy(
			$itemId,
			$locationId,
			[
				'start_exact' => $startDateTimestamp,
				'end_exact'   => $endDateTimestamp,
			],
			[ 'confirmed', 'unconfirmed' ]
		);
		if ( count( $bookings ) > 1 ) {
			// This shouldn't happen.
			throw new Exception( __CLASS__ . '::' . __LINE__ . ': Found more than one bookings' );
		}

		return $bookings ? reset( $bookings ) : null;
	}

	/**
	 * The former default query of {@see self::getByDate()}, kept to compare the results of
	 * {@see self::findForItemLegacy()} with it (tests, dev-bench parity check).
	 *
	 * @param int $startDateTimestamp
	 * @param int $endDateTimestamp
	 * @param int $locationId
	 * @param int $itemId
	 *
	 * @return null|\CommonsBooking\Model\Booking
	 * @throws Exception
	 * @internal
	 */
	public static function getByDateWithMetaQuery( int $startDateTimestamp, int $endDateTimestamp, int $locationId, int $itemId ): ?\CommonsBooking\Model\Booking {
		$args = array(
			'post_type'   => \CommonsBooking\Wordpress\CustomPostType\Booking::$postType,
			'meta_query'  => array(
				'relation' => 'AND',
				array(
					'key'     => \CommonsBooking\Model\Timeframe::REPETITION_START,
					'value'   => $startDateTimestamp,
					'compare' => '=',
					'type'    => 'numeric',
				),
				array(
					'key'     => \CommonsBooking\Model\Timeframe::REPETITION_END,
					'value'   => $endDateTimestamp,
					'compare' => '=',
				),
				array(
					'key'     => 'type',
					'value'   => Timeframe::BOOKING_ID,
					'compare' => '=',
				),
				array(
					'key'     => \CommonsBooking\Model\Timeframe::META_LOCATION_ID,
					'value'   => $locationId,
					'compare' => '=',
				),
				array(
					'key'     => \CommonsBooking\Model\Timeframe::META_ITEM_ID,
					'value'   => $itemId,
					'compare' => '=',
				),
			),
			'post_status' => array( 'confirmed', 'unconfirmed' ),
			'nopaging'    => true,
		);

		$query = new WP_Query( $args );
		if ( $query->have_posts() ) {
			$posts = $query->get_posts();
			$posts = array_filter(
				$posts,
				function ( $post ) {
					return in_array( $post->post_status, array( 'confirmed', 'unconfirmed' ) );
				}
			);

			// If there is exactly one result, return it.
			if ( count( $posts ) == 1 ) {
				$booking = new \CommonsBooking\Model\Booking( $posts[0] );
				if ( in_array( $booking->getPost()->post_status, array( 'confirmed', 'unconfirmed' ) ) ) {
					return $booking;
				}
			} elseif ( count( $posts ) > 1 ) {
				// This shouldn't happen.
				throw new Exception( __CLASS__ . '::' . __LINE__ . ': Found more than one bookings' );
			}
		}

		return null;
	}

	/**
	 * @since 2.11.4 Booster: uses the index via {@see self::findViaIndex()} if available, otherwise (or for unsupported
	 *               $customArgs) the original WP_Query.
	 *
	 * @param int                  $startDate
	 * @param int                  $endDate
	 * @param int|null             $locationId
	 * @param int|null             $itemId
	 * @param array<string, mixed> $customArgs
	 * @param string[]             $postStatus a valid postStatus for Booking
	 *
	 * @return \CommonsBooking\Model\Booking[]
	 * @throws Exception
	 */
	public static function getByTimerange(
		int $startDate,
		int $endDate,
		?int $locationId = null,
		?int $itemId = null,
		array $customArgs = [],
		array $postStatus = [ 'confirmed', 'unconfirmed' ]
	): array {
		$criteria = [
			'start_min'   => PHP_INT_MIN,
			'start_max'   => $endDate,
			'require_end' => true,
			'end_min'     => $startDate,
		];
		if ( $locationId ) {
			$criteria['locations'] = [ $locationId ];
		}
		if ( $itemId ) {
			$criteria['items'] = [ $itemId ];
		}
		$fromIndex = self::findViaIndex( $criteria, $customArgs, $postStatus );
		if ( $fromIndex !== null ) {
			return $fromIndex;
		}

		if ( $itemId && ! $customArgs ) {
			return self::findForItemLegacy(
				(int) $itemId,
				$locationId ? (int) $locationId : null,
				[
					'start_max' => $endDate,
					'end_min'   => $startDate,
				],
				$postStatus
			);
		}

		return self::getByTimerangeWithMetaQuery( $startDate, $endDate, $locationId, $itemId, $customArgs, $postStatus );
	}

	/**
	 * The former default query of {@see self::getByTimerange()}. Still used when no item is given or with custom
	 * WP_Query arguments, and to compare the results of {@see self::findForItemLegacy()} with it.
	 *
	 * @param int          $startDate
	 * @param int          $endDate
	 * @param mixed        $locationId
	 * @param mixed        $itemId
	 * @param array<mixed> $customArgs
	 * @param string[]     $postStatus
	 *
	 * @return \CommonsBooking\Model\Booking[]
	 * @throws Exception
	 * @internal
	 */
	public static function getByTimerangeWithMetaQuery(
		int $startDate,
		int $endDate,
		$locationId = null,
		$itemId = null,
		array $customArgs = [],
		array $postStatus = [ 'confirmed', 'unconfirmed' ]
	): array {
		$args = array(
			'post_type'   => \CommonsBooking\Wordpress\CustomPostType\Booking::$postType,
			'meta_query'  => array(
				'relation' => 'AND',
				array(
					'key'     => \CommonsBooking\Model\Timeframe::REPETITION_START,
					'value'   => $endDate,
					'compare' => '<=',
					'type'    => 'numeric',
				),
				array(
					'key'     => \CommonsBooking\Model\Timeframe::REPETITION_END,
					'value'   => $startDate,
					'compare' => '>=',
					'type'    => 'numeric',
				),
				array(
					'key'     => 'type',
					'value'   => Timeframe::BOOKING_ID,
					'compare' => '=',
				),
			),
			'post_status' => $postStatus,
			'nopaging'    => true,
		);

		if ( $locationId ) {
			$args['meta_query'][] = array(
				'key'     => 'location-id',
				'value'   => $locationId,
				'compare' => '=',
			);
		}

		if ( $itemId ) {
			$args['meta_query'][] = array(
				'key'     => 'item-id',
				'value'   => $itemId,
				'compare' => '=',
			);
		}

		// Overwrite args with passed custom args
		$args = array_merge( $args, $customArgs );

		return self::getModelsFromQuery( $args );
	}

	/**
	 * Returns all bookings, allowed to see for user.
	 * This are not just the bookings owned by the user but also managed items for admins / cb-managers.
	 *
	 * @since 2.11.4 Booster: loads only candidate bookings (own bookings and bookings of managed items/locations, {@see
	 *               self::getVisibleCandidates()}) instead of all bookings; the visibility filter is unchanged, the
	 *               result identical. Also active without the booster.
	 *
	 * @param \WP_User $user
	 * @param bool     $asModel if true, returns as Booking array, if false, return int array (defaults to false)
	 * @param int|null $minTimestamp
	 * @param string[] $postStatus
	 *
	 * @return \CommonsBooking\Model\Booking[]|int[]
	 * @throws Exception
	 */
	public static function getForUser(
		\WP_User $user,
		bool $asModel = false,
		?int $minTimestamp = null,
		array $postStatus = [ 'canceled', 'confirmed', 'unconfirmed' ]
	): array {
		$customId  = $user->ID;
		$cacheItem = Plugin::getCacheItem( $customId );
		if ( $cacheItem ) {
			return $cacheItem;
		} else {
			$posts = self::getVisibleCandidates( $user, $asModel, $minTimestamp, $postStatus );
			if ( $posts ) {
				// Check if it is the main query and one of our custom post types
				$posts = array_filter(
					$posts,
					function ( $post ) use ( $user ) {
						return commonsbooking_isUserAllowedToSee( $post, $user );
					}
				);
			}

			Plugin::setCacheItem(
				$posts,
				Wordpress::getTags( $posts ),
				$customId
			);
		}

		return $posts;
	}

	/**
	 * Returns a superset of the bookings the user is allowed to see ({@see commonsbooking_isUserAllowedToSee()}),
	 * without loading all bookings for users who are not CommonsBooking admins:
	 * - own bookings (post author)
	 * - bookings of items the user manages (item author or listed in the item admins)
	 * - bookings of locations the user manages (location author or listed in the location admins)
	 * This matches {@see \CommonsBooking\Model\Timeframe::getAdmins()}, which merges item and location admins.
	 *
	 * @since 2.11.4 Booster: candidates for getForUser(), see there. Also active without the booster.
	 *
	 * @param \WP_User $user
	 * @param bool     $asModel
	 * @param int|null $minTimestamp
	 * @param string[] $postStatus
	 *
	 * @return \CommonsBooking\Model\Booking[]|\WP_Post[] ordered by post id
	 * @throws Exception
	 */
	private static function getVisibleCandidates( \WP_User $user, bool $asModel, $minTimestamp, array $postStatus ): array {
		if ( commonsbooking_isUserAdmin( $user ) ) {
			return self::get( [], [], null, $asModel, $minTimestamp, $postStatus );
		}

		$minTimestamp = $minTimestamp ? (int) $minTimestamp : null;
		$candidates   = \CommonsBooking\Repository\Timeframe::getByAuthor(
			$user->ID,
			[ Timeframe::BOOKING_ID ],
			$asModel,
			$minTimestamp,
			$postStatus
		);

		$managedItems = self::getManagedPostIds( $user, \CommonsBooking\Wordpress\CustomPostType\Item::$postType );
		if ( $managedItems ) {
			$candidates = array_merge( $candidates, self::get( [], $managedItems, null, $asModel, $minTimestamp, $postStatus ) );
		}
		$managedLocations = self::getManagedPostIds( $user, \CommonsBooking\Wordpress\CustomPostType\Location::$postType );
		if ( $managedLocations ) {
			$candidates = array_merge( $candidates, self::get( $managedLocations, [], null, $asModel, $minTimestamp, $postStatus ) );
		}

		$unique = [];
		foreach ( $candidates as $candidate ) {
			$unique[ $candidate->ID ] = $candidate;
		}
		ksort( $unique );

		return array_values( $unique );
	}

	/**
	 * Returns ids of the items or locations the user manages: posts the user is author of or listed in the
	 * admins meta (`_{post type}_admins`, a serialized list or a single id, see Location::getAdmins()).
	 * Post status is not checked, as in getAdmins().
	 *
	 * Not {@see BookablePost::getByUserId()}: that one only finds published posts (WP_Query default) and misses an
	 * admins meta holding a single id instead of a list, so it would change which bookings a manager sees.
	 *
	 * @since 2.11.4 Booster: items/locations the user manages (author or _cb_*_admins), for getForUser(). Also active
	 *               without the booster.
	 *
	 * @param \WP_User $user
	 * @param string   $postType cb_item or cb_location
	 *
	 * @return int[]
	 */
	private static function getManagedPostIds( \WP_User $user, string $postType ): array {
		global $wpdb;

		$ids = array_map(
			'intval',
			$wpdb->get_col( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_type = %s AND post_author = %d", $postType, $user->ID ) )
		);

		// LIKE narrows the rows down, the exact check is done in PHP on the unserialized value
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT pm.post_id, pm.meta_value FROM $wpdb->postmeta pm
				INNER JOIN $wpdb->posts p ON p.ID = pm.post_id AND p.post_type = %s
				WHERE pm.meta_key = %s AND pm.meta_value LIKE %s",
				$postType,
				'_' . $postType . '_admins',
				'%' . $wpdb->esc_like( (string) $user->ID ) . '%'
			)
		);
		foreach ( $rows as $row ) {
			$admins = maybe_unserialize( $row->meta_value );
			$admins = is_array( $admins ) ? $admins : [ $admins ];
			if ( in_array( $user->ID, array_map( 'intval', $admins ), true ) ) {
				$ids[] = (int) $row->post_id;
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Returns all bookings, allowed to see/edit for current user.
	 *
	 * @param bool     $asModel
	 * @param int|null $startDate
	 * @param string[] $postStatus
	 *
	 * @return int[]|\CommonsBooking\Model\Booking[] array of postIds when asModel=false, otherwise \CommonsBooking\Model\Booking[]
	 * @throws Exception
	 */
	public static function getForCurrentUser(
		bool $asModel = false,
		?int $startDate = null,
		array $postStatus = [ 'canceled', 'confirmed', 'unconfirmed' ]
	): array {
		if ( ! is_user_logged_in() ) {
			return [];
		}

		$current_user = wp_get_current_user();

		return self::getForUser( $current_user, $asModel, $startDate, $postStatus );
	}

	/**
	 * Returns bookings. This uses the CommonsBooking\Repository\Timeframe::get() method which
	 * is not based on the WP_Query class but will perform its own SQL query.
	 *
	 * @param int[]       $locations an array of post IDs
	 * @param int[]       $items an array of post IDs
	 * @param string|null $date Date-String in format YYYY-mm-dd
	 * @param bool        $returnAsModel if true, returns booking model, if false return int array (defaults to false)
	 * @param int|null    $minTimestamp
	 * @param string[]    $postStatus valid postStatus for Booking
	 *
	 * @return int[]|\CommonsBooking\Model\Booking[]
	 * @throws Exception
	 */
	public static function get(
		array $locations = [],
		array $items = [],
		?string $date = null,
		bool $returnAsModel = false,
		?int $minTimestamp = null,
		array $postStatus = [ 'confirmed', 'unconfirmed', 'publish', 'inherit' ]
	): array {
		return \CommonsBooking\Repository\Timeframe::get(
			$locations,
			$items,
			[ Timeframe::BOOKING_ID ],
			$date,
			$returnAsModel,
			$minTimestamp,
			$postStatus
		);
	}

	/**
	 * We use this function instead of the getForUser() function when we need to paginate the results.
	 * This is to prevent timeouts for bigger queries such as data exports. As opposed to the getForUser() function,
	 * this function will use the WP_Query class to perform the query allowing us to use the pagination features of WP_Query.
	 *
	 * @param \WP_User             $user The user for which to get the bookings.
	 * @param int                  $page The current page that is processed.
	 * @param int                  $perPage The number of bookings per page. A lower number will result in faster queries.
	 * @param array<string, mixed> $customArgs Valid WP_Query args array.
	 * @param string[]             $postStatus Valid post statuses for Booking
	 *
	 * @return \CommonsBooking\Model\Booking[] An array of Booking models.
	 */
	public static function getForUserPaginated(
		\WP_User $user,
		int $page = 1,
		int $perPage = 10,
		array $customArgs = [],
		array $postStatus = [ 'confirmed', 'unconfirmed', 'canceled', 'publish', 'inherit' ]
	): array {
		$args = array(
			'author'         => $user->ID,
			'post_type'      => \CommonsBooking\Wordpress\CustomPostType\Booking::$postType,
			'meta_query'     => array(
				array(
					'key'     => 'type',
					'value'   => Timeframe::BOOKING_ID,
					'compare' => '=',
				),
			),
			'post_status'    => $postStatus,
			'posts_per_page' => $perPage,
			'paged'          => $page,
			'orderby'        => 'ID',
			'order'          => 'ASC',
		);
		// Overwrite args with passed custom args
		$args = array_merge( $args, $customArgs );

		return self::getModelsFromQuery( $args );
	}

	/**
	 * Gets all bookings that are affected by the given restriction.
	 *
	 * @param \CommonsBooking\Model\Restriction $restriction
	 *
	 * @return \CommonsBooking\Model\Booking[]|null
	 * @throws Exception
	 */
	public static function getByRestriction( \CommonsBooking\Model\Restriction $restriction ): ?array {
		return self::getByTimerange(
			$restriction->getStartDate(),
			$restriction->getEndDate(),
			$restriction->getLocationId(),
			$restriction->getItemId(),
			[],
			[ 'confirmed' ]
		);
	}

	/**
	 * Returns Array of overlapping Bookings as Booking-Model in relation to given $postID or given booking parameters
	 * This is used to check if the given parameters are overlapping with existing bookings.
	 * The given $postID will be excluded from the result so that the given booking will not be counted as overlapping.
	 *
	 * @param int      $itemId
	 * @param int      $locationId
	 * @param int      $startDate
	 * @param int      $endDate
	 * @param int|null $postId
	 *
	 * @return \CommonsBooking\Model\Booking[] empty array if none are found
	 */
	public static function getExistingBookings( int $itemId, int $locationId, int $startDate, int $endDate, ?int $postId = null ): array {

		// Get existing bookings for defined parameters
		$existingBookingsInRange = self::getByTimerange(
			$startDate,
			$endDate,
			$locationId,
			$itemId
		);

		// remove the given $postID from result
		// remove the given $postID from result
		foreach ( $existingBookingsInRange as $key => $val ) {
			if ( $val->ID === $postId ) {
				unset( $existingBookingsInRange[ $key ] );
			}
		}

		return $existingBookingsInRange;
	}

	/**
	 * Candidates for {@see \CommonsBooking\Model\Item::getClosestBooking()}: the confirmed bookings of the pair that
	 * ended before $now and have the latest start of those. Only these can win the sort by start date in
	 * getClosestBooking(), which then decides between them (start time, order by post id) exactly as before.
	 *
	 * Without the index all confirmed bookings of the pair are loaded and filtered in PHP, which grows with the whole
	 * booking history (about 10 MB and 95 ms per item on 167,000 bookings). With the index this reads index rows only
	 * and loads a single post in the usual case.
	 *
	 * Same semantics as the legacy path: Booking::isPast() compares the end meta as integer, so a missing end (index
	 * NULL) counts as past; a missing start counts as 0.
	 *
	 * @since 2.11.4 Booster: index query for Model\Item::getClosestBooking(); null without index, then the caller uses
	 *               the original path.
	 *
	 * @param int $itemId item of the pair
	 * @param int $locationId location of the pair
	 * @param int $now local timestamp, as current_time( 'timestamp' )
	 *
	 * @return \CommonsBooking\Model\Booking[]|null ordered by post id, null if the index is not available
	 */
	public static function getLatestPastConfirmed( int $itemId, int $locationId, int $now ): ?array {
		if ( ! Index::isAvailable() ) {
			return null;
		}
		\CommonsBooking\Service\Index\Indexer::flush();

		global $wpdb;
		$table = \CommonsBooking\Service\Index\Schema::table();
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery -- table name only, derived data
		$where       = $wpdb->prepare(
			"item_id = %d AND location_id = %d AND type = %d AND post_type = %s AND post_status = 'confirmed'
			AND (end_ts IS NULL OR end_ts < %d)",
			$itemId,
			$locationId,
			Timeframe::BOOKING_ID,
			\CommonsBooking\Wordpress\CustomPostType\Booking::$postType,
			$now
		);
		$latestStart = $wpdb->get_var( "SELECT MAX(COALESCE(start_ts, 0)) FROM $table WHERE $where" );
		if ( $latestStart === null ) {
			return [];
		}
		$ids = $wpdb->get_col(
			$wpdb->prepare( "SELECT post_id FROM $table WHERE $where AND COALESCE(start_ts, 0) = %d ORDER BY post_id", (int) $latestStart )
		);
		// phpcs:enable

		return array_map( fn( $post ) => new \CommonsBooking\Model\Booking( $post ), Index::loadPosts( array_map( 'intval', $ids ) ) );
	}

	/**
	 * Finds the bookings of one item (and location) in the postmeta, with the same conditions as the meta queries of
	 * {@see self::getByDateWithMetaQuery()} and {@see self::getByTimerangeWithMetaQuery()}.
	 *
	 * Used when the index can't be read, above all by the booking check, which always runs on the original data
	 * ({@see \CommonsBooking\Service\Booster\Booster::withoutBooster()}). WP_Query joins one postmeta alias per
	 * condition and MySQL starts at wp_posts, so it reads every booking of the site with five postmeta lookups each
	 * (about 1.3 and 2.2 seconds on 100,000 bookings). Starting at the item-id rows and joining the other conditions
	 * by post id reads only the bookings of the item (0.05 to 0.16 seconds). The values are compared exactly as the
	 * meta queries do: start and end as signed numbers, the exact end, type, item and location as strings.
	 *
	 * @param int                                                                       $itemId
	 * @param int|null                                                                  $locationId null: any location
	 * @param array{start_exact?: int, end_exact?: int, start_max?: int, end_min?: int} $range
	 * @param string[]                                                                  $postStatus
	 *
	 * @return \CommonsBooking\Model\Booking[] ordered by post date, newest first (WP_Query default)
	 * @throws Exception
	 */
	private static function findForItemLegacy( int $itemId, ?int $locationId, array $range, array $postStatus ): array {
		global $wpdb;

		if ( ! $postStatus ) {
			return [];
		}

		$joins  = [];
		$params = [];
		if ( $locationId ) {
			$joins[]  = "INNER JOIN {$wpdb->postmeta} ml ON ml.post_id = p.ID AND ml.meta_key = %s AND ml.meta_value = %s";
			$params[] = \CommonsBooking\Model\Timeframe::META_LOCATION_ID;
			$params[] = (string) $locationId;
		}
		$joins[]  = "INNER JOIN {$wpdb->postmeta} mt ON mt.post_id = p.ID AND mt.meta_key = 'type' AND mt.meta_value = %s";
		$params[] = (string) Timeframe::BOOKING_ID;

		if ( isset( $range['start_exact'] ) ) {
			$joins[]  = "INNER JOIN {$wpdb->postmeta} ms ON ms.post_id = p.ID AND ms.meta_key = %s AND CAST(ms.meta_value AS SIGNED) = %d";
			$params[] = \CommonsBooking\Model\Timeframe::REPETITION_START;
			$params[] = $range['start_exact'];
		} elseif ( isset( $range['start_max'] ) ) {
			$joins[]  = "INNER JOIN {$wpdb->postmeta} ms ON ms.post_id = p.ID AND ms.meta_key = %s AND CAST(ms.meta_value AS SIGNED) <= %d";
			$params[] = \CommonsBooking\Model\Timeframe::REPETITION_START;
			$params[] = $range['start_max'];
		}
		if ( isset( $range['end_exact'] ) ) {
			$joins[]  = "INNER JOIN {$wpdb->postmeta} me ON me.post_id = p.ID AND me.meta_key = %s AND me.meta_value = %s";
			$params[] = \CommonsBooking\Model\Timeframe::REPETITION_END;
			$params[] = (string) $range['end_exact'];
		} elseif ( isset( $range['end_min'] ) ) {
			$joins[]  = "INNER JOIN {$wpdb->postmeta} me ON me.post_id = p.ID AND me.meta_key = %s AND CAST(me.meta_value AS SIGNED) >= %d";
			$params[] = \CommonsBooking\Model\Timeframe::REPETITION_END;
			$params[] = $range['end_min'];
		}

		// WHERE clause
		array_push(
			$params,
			\CommonsBooking\Model\Timeframe::META_ITEM_ID,
			(string) $itemId,
			\CommonsBooking\Wordpress\CustomPostType\Booking::$postType,
			...array_values( $postStatus )
		);
		$statusFormat = implode( ',', array_fill( 0, count( $postStatus ), '%s' ) );

		// STRAIGHT_JOIN keeps the join order: item-id rows first, everything else by post id
		$sql = "SELECT STRAIGHT_JOIN DISTINCT p.ID, p.post_date
			FROM {$wpdb->postmeta} mi
			INNER JOIN {$wpdb->posts} p ON p.ID = mi.post_id
			" . implode( "\n\t\t\t", $joins ) . "
			WHERE mi.meta_key = %s AND mi.meta_value = %s
			AND p.post_type = %s AND p.post_status IN ($statusFormat)
			ORDER BY p.post_date DESC";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- placeholders only, table names from $wpdb
		$ids = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( $sql, $params ) ) );
		if ( ! $ids ) {
			return [];
		}
		_prime_post_caches( $ids, false, true );

		$bookings = [];
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( $post instanceof WP_Post ) {
				$bookings[] = new \CommonsBooking\Model\Booking( $post );
			}
		}

		return $bookings;
	}

	/**
	 * Finds bookings with the index, mirroring the WP_Query based methods of this class.
	 * Returns null if the index is not available or $customArgs contains arguments the index does not support;
	 * the caller then runs the legacy WP_Query.
	 *
	 * Supported custom args (same semantics as in WP_Query): author (single id), post_status, orderby=date, order.
	 *
	 * @since 2.11.4 Booster: shared index query of the date based getters; null if the index is not available or
	 *               $customArgs are not supported.
	 *
	 * @param array<mixed> $criteria see {@see Index::findPostIds()}
	 * @param array<mixed> $customArgs WP_Query args passed by the caller
	 * @param string[]     $postStatus
	 *
	 * @return \CommonsBooking\Model\Booking[]|null
	 */
	private static function findViaIndex( array $criteria, array $customArgs, array $postStatus ): ?array {
		if ( ! Index::isAvailable() ) {
			return null;
		}

		$order = 'DESC'; // WP_Query default: orderby date DESC
		foreach ( $customArgs as $key => $value ) {
			if ( $key === 'author' && is_numeric( $value ) ) {
				$criteria['authors'] = [ (int) $value ];
			} elseif ( $key === 'post_status' ) {
				$postStatus = (array) $value;
			} elseif ( $key === 'orderby' && $value === 'date' ) {
				continue;
			} elseif ( $key === 'order' && in_array( strtoupper( (string) $value ), [ 'ASC', 'DESC' ], true ) ) {
				$order = strtoupper( (string) $value );
			} else {
				return null;
			}
		}

		$criteria['post_types'] = [ \CommonsBooking\Wordpress\CustomPostType\Booking::$postType ];
		$criteria['types']      = [ Timeframe::BOOKING_ID ];
		$criteria['statuses']   = $postStatus;

		$posts = Index::sortByDate( Index::loadPosts( Index::findPostIds( $criteria ) ), $order );

		return array_map( fn( $post ) => new \CommonsBooking\Model\Booking( $post ), $posts );
	}

	/**
	 * Will take a valid WP_Query args array and return an array of Booking models.
	 *
	 * @param array<string, mixed> $args WP_Query compatible args array
	 *
	 * @return \CommonsBooking\Model\Booking[]
	 * @throws Exception
	 */
	private static function getModelsFromQuery( array $args ): array {
		$query = new WP_Query( $args );
		if ( $query->have_posts() ) {
			$posts = $query->get_posts();

			// Filter by post_status, query seems not to work reliable
			$posts = array_filter(
				$posts,
				function ( $post ) use ( $args ) {
					return in_array( $post->post_status, $args['post_status'] );
				}
			);

			foreach ( $posts as &$post ) {
				$post = new \CommonsBooking\Model\Booking( $post );
			}

			/** @var \CommonsBooking\Model\Booking[] $posts */
			return $posts;
		}

		return [];
	}

	/**
	 * Returns bookings for location and / or item that don't have a corresponding timeframe
	 * Will only consider bookings in the future
	 * This function is used to find orphaned bookings due to moving a location.
	 * It however will also show bookings whose corresponding timeframe has been shortened,
	 * and therefore do not have a valid timeframe anymore.
	 *
	 * @param int|null $minTimestamp
	 * @param int[]    $items
	 * @param int[]    $locations
	 *
	 * @return \CommonsBooking\Model\Booking[]|null
	 * @throws Exception
	 */
	public static function getOrphaned(
		?int $minTimestamp = null,
		array $items = [],
		array $locations = []
	): ?array {
		$minTimestamp ??= time(); // default to now if not provided

		$bookings = self::get( $locations, $items, null, true, $minTimestamp, [ 'confirmed' ] );

		// check for bookings where location does not exist anymore
		$bookings = array_filter(
			$bookings,
			function ( $booking ) {
				if ( $booking->getBookableTimeFrame() ) {
					return false;
				} else {
					return true;
				}
			}
		);

		return $bookings;
	}
}
