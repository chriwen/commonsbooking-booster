<?php

namespace CommonsBooking\Repository;

use CommonsBooking\Service\Index\Backfill;
use CommonsBooking\Service\Index\Indexer;
use CommonsBooking\Service\Index\Schema;

/**
 * Query layer for the timeframe index (cb_index / cb_index_rel).
 *
 * Only use when {@see self::isAvailable()} returns true, otherwise fall back to the postmeta based queries.
 *
 * Booster off, index incomplete or {@see \CommonsBooking\Service\Booster\Booster::withoutBooster()}: not used,
 * the repositories run their original postmeta queries. Downgrade: reads only the booster tables.
 *
 * @see \CommonsBooking\Service\Index\Projector for the meaning of the columns
 */
class Index {

	/**
	 * Returns true if the index is complete and enabled for reading.
	 *
	 * @return bool
	 */
	public static function isAvailable(): bool {
		return Backfill::isReady();
	}

	/**
	 * Returns post ids matching the criteria, ordered by post id.
	 *
	 * Item / location matching: a post matches if one of its items is in $items (and one of its locations in $locations).
	 * Empty lists mean "no filter".
	 *
	 * @param array{
	 *     post_types?: string[],
	 *     types?: int[],
	 *     statuses?: string[],
	 *     items?: int[],
	 *     locations?: int[],
	 *     start_min?: int|null,
	 *     start_max?: int|null,
	 *     end_min?: int|null,
	 *     end_max?: int|null,
	 *     end_exact?: int|null,
	 *     require_end?: bool,
	 *     authors?: int[],
	 *     restriction_states?: string[]
	 * } $criteria
	 *  - start_min / start_max: start_ts must be set and within the bounds
	 *  - end_min: end_ts >= end_min or open end
	 *  - end_max: end_ts <= end_max or open end
	 *  - end_exact: end_ts = end_exact
	 *  - require_end: exclude posts with open end
	 *
	 * @return int[]
	 */
	public static function findPostIds( array $criteria ): array {
		global $wpdb;

		// read-your-writes: changes of the current request must be visible
		Indexer::flush();

		$table    = Schema::table();
		$relTable = Schema::relTable();

		$items     = self::ids( $criteria['items'] ?? [] );
		$locations = self::ids( $criteria['locations'] ?? [] );

		$common = self::commonConditions( $criteria );

		if ( ! $items && ! $locations ) {
			$sql = "SELECT i.post_id FROM $table i WHERE $common ORDER BY i.post_id";
		} else {
			$single = [ 'i.is_multi = 0' ];
			$multi  = [ 'i.is_multi = 1' ];
			if ( $items ) {
				$single[] = 'i.item_id IN (' . implode( ',', $items ) . ')';
				$multi[]  = "EXISTS (SELECT 1 FROM $relTable ri WHERE ri.post_id = i.post_id AND ri.entity_type = 'item' AND ri.entity_id IN (" . implode( ',', $items ) . '))';
			}
			if ( $locations ) {
				$single[] = 'i.location_id IN (' . implode( ',', $locations ) . ')';
				$multi[]  = "EXISTS (SELECT 1 FROM $relTable rl WHERE rl.post_id = i.post_id AND rl.entity_type = 'location' AND rl.entity_id IN (" . implode( ',', $locations ) . '))';
			}
			$sql = "SELECT post_id FROM (
					SELECT i.post_id FROM $table i WHERE " . implode( ' AND ', $single ) . " AND $common
					UNION ALL
					SELECT i.post_id FROM $table i WHERE " . implode( ' AND ', $multi ) . " AND $common
				) matches ORDER BY post_id";
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- all values are prepared or cast to int above
		return array_map( 'intval', $wpdb->get_col( $sql ) );
	}

	/**
	 * Loads posts for the given ids with two queries (posts + meta) instead of two per post.
	 *
	 * @param int[] $postIds
	 *
	 * @return \WP_Post[] in the order of $postIds, missing posts are skipped
	 */
	public static function loadPosts( array $postIds ): array {
		if ( ! $postIds ) {
			return [];
		}
		_prime_post_caches( $postIds, false, true );

		return array_values( array_filter( array_map( 'get_post', $postIds ) ) );
	}

	/**
	 * Sorts posts like WP_Query with orderby=date: by post_date, ties by ascending ID.
	 *
	 * @param \WP_Post[] $posts
	 * @param string     $order ASC|DESC
	 *
	 * @return \WP_Post[]
	 */
	public static function sortByDate( array $posts, string $order = 'DESC' ): array {
		$direction = strtoupper( $order ) === 'ASC' ? 1 : -1;
		usort(
			$posts,
			function ( $a, $b ) use ( $direction ) {
				$byDate = strcmp( $a->post_date, $b->post_date );

				// ties: ascending ID, like MySQL returns rows with equal post_date
				return $byDate !== 0 ? $direction * $byDate : $a->ID <=> $b->ID;
			}
		);

		return $posts;
	}

	/**
	 * Builds the conditions on the main table that don't depend on items / locations.
	 *
	 * @param array<mixed> $criteria
	 *
	 * @return string SQL condition
	 */
	private static function commonConditions( array $criteria ): string {
		global $wpdb;
		$conditions = [];

		if ( ! empty( $criteria['post_types'] ) ) {
			$conditions[] = 'i.post_type IN (' . self::strings( $criteria['post_types'] ) . ')';
		}
		if ( ! empty( $criteria['types'] ) ) {
			$conditions[] = 'i.type IN (' . implode( ',', array_map( 'intval', $criteria['types'] ) ) . ')';
		}
		if ( ! empty( $criteria['statuses'] ) ) {
			$conditions[] = 'i.post_status IN (' . self::strings( $criteria['statuses'] ) . ')';
		}
		if ( isset( $criteria['start_min'] ) ) {
			$conditions[] = $wpdb->prepare( 'i.start_ts >= %d', $criteria['start_min'] );
		}
		if ( isset( $criteria['start_max'] ) ) {
			$conditions[] = $wpdb->prepare( 'i.start_ts <= %d', $criteria['start_max'] );
		}
		if ( isset( $criteria['end_min'] ) ) {
			$conditions[] = $wpdb->prepare( '(i.end_ts IS NULL OR i.end_ts >= %d)', $criteria['end_min'] );
		}
		if ( isset( $criteria['end_max'] ) ) {
			$conditions[] = $wpdb->prepare( '(i.end_ts IS NULL OR i.end_ts <= %d)', $criteria['end_max'] );
		}
		if ( isset( $criteria['end_exact'] ) ) {
			$conditions[] = $wpdb->prepare( 'i.end_ts = %d', $criteria['end_exact'] );
		}
		if ( ! empty( $criteria['require_end'] ) ) {
			$conditions[] = 'i.end_ts IS NOT NULL';
		}
		if ( ! empty( $criteria['authors'] ) ) {
			$conditions[] = 'i.post_author IN (' . implode( ',', array_map( 'intval', $criteria['authors'] ) ) . ')';
		}
		if ( ! empty( $criteria['restriction_states'] ) ) {
			$conditions[] = 'i.restriction_state IN (' . self::strings( $criteria['restriction_states'] ) . ')';
		}

		return $conditions ? implode( ' AND ', $conditions ) : '1=1';
	}

	/**
	 * Same sanitizing as the legacy queries: empty values are dropped (no filter), all others are cast to int.
	 * A non-empty list of invalid values therefore results in IN (0), which matches nothing.
	 *
	 * @param array<mixed> $values
	 *
	 * @return int[]
	 */
	public static function ids( array $values ): array {
		return array_values( array_unique( array_map( 'intval', array_filter( $values ) ) ) );
	}

	/**
	 * Returns true if one of the posts is a timeframe restricted to user roles.
	 *
	 * @since 2.11.4 Booster: moved here from Availability\Calculator (data access belongs in the repository).
	 *
	 * @param int[] $postIds
	 *
	 * @return bool
	 */
	public static function hasRoleLimit( array $postIds ): bool {
		global $wpdb;
		if ( ! $postIds ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- only integers
		return (bool) $wpdb->get_var( 'SELECT 1 FROM ' . Schema::table() . ' WHERE has_role_limit = 1 AND post_id IN (' . implode( ',', array_map( 'intval', $postIds ) ) . ') LIMIT 1' );
	}

	/**
	 * Returns the ids of published restrictions that apply to the item or location (or to all of them).
	 *
	 * @since 2.11.4 Booster: moved here from Repository\AssignedTimeframes.
	 *
	 * @param string $entity item|location
	 * @param int    $entityId
	 *
	 * @return int[]
	 */
	public static function findRestrictionIds( string $entity, int $entityId ): array {
		global $wpdb;
		$column = $entity === 'item' ? 'item_id' : 'location_id';
		$table  = Schema::table();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table and column are fixed
		$sql = $wpdb->prepare( "SELECT post_id FROM $table WHERE post_type = %s AND post_status = 'publish' AND $column IN (0, %d) ORDER BY post_id", \CommonsBooking\Wordpress\CustomPostType\Restriction::$postType, $entityId );

		return array_map( 'intval', $wpdb->get_col( $sql ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was built with $wpdb->prepare() above
	}

	/**
	 * Item/location pairs with a published bookable timeframe that has not ended before the given time.
	 *
	 * @since 2.11.4 Booster: moved here from Availability\Maintenance.
	 *
	 * @param int $fromTimestamp
	 *
	 * @return array<int, array{0:int,1:int}> [itemId, locationId]
	 */
	public static function findBookablePairs( int $fromTimestamp ): array {
		global $wpdb;
		$table = Schema::table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- only table names are interpolated, all values are passed through prepare()
		$sql  = $wpdb->prepare(
			"SELECT DISTINCT item_id, location_id FROM $table WHERE post_type = %s AND type = %d AND post_status = 'publish' AND item_id IS NOT NULL AND location_id IS NOT NULL AND (end_ts IS NULL OR end_ts >= %d)",
			\CommonsBooking\Wordpress\CustomPostType\Timeframe::$postType,
			\CommonsBooking\Wordpress\CustomPostType\Timeframe::BOOKABLE_ID,
			$fromTimestamp
		);
		$rows = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was built with $wpdb->prepare() above

		return array_map( fn( $row ) => [ (int) $row['item_id'], (int) $row['location_id'] ], $rows );
	}

	/**
	 * Bookable timeframes of the items that overlap the range: whether one of them has several items or locations,
	 * and the item/location pairs of the others.
	 *
	 * @since 2.11.4 Booster: moved here from Availability\SlotReader.
	 *
	 * @param int[] $items
	 * @param int   $startTimestamp
	 * @param int   $endTimestamp
	 *
	 * @return array{multi: bool, rows: array<int, array{item_id: string, location_id: string|null, is_multi: string}>}
	 */
	public static function findBookableRowsOfItems( array $items, int $startTimestamp, int $endTimestamp ): array {
		global $wpdb;
		$table    = Schema::table();
		$relTable = Schema::relTable();
		$itemList = implode( ',', array_map( 'intval', $items ) );

		$common = $wpdb->prepare(
			"i.post_type = %s AND i.type = %d AND i.post_status IN ('publish', 'confirmed') AND (i.start_ts IS NULL OR i.start_ts <= %d) AND (i.end_ts IS NULL OR i.end_ts >= %d)",
			\CommonsBooking\Wordpress\CustomPostType\Timeframe::$postType,
			\CommonsBooking\Wordpress\CustomPostType\Timeframe::BOOKABLE_ID,
			$endTimestamp,
			$startTimestamp
		);

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- prepared above, only integers
		$multi = (bool) $wpdb->get_var(
			"SELECT 1 FROM $table i INNER JOIN $relTable r ON r.post_id = i.post_id AND r.entity_type = 'item' AND r.entity_id IN ($itemList)
			WHERE i.is_multi = 1 AND $common LIMIT 1"
		);
		$rows  = $multi ? [] : $wpdb->get_results( "SELECT DISTINCT i.item_id, i.location_id, i.is_multi FROM $table i WHERE i.item_id IN ($itemList) AND $common", ARRAY_A );
		// phpcs:enable

		return [
			'multi' => $multi,
			'rows'  => $rows,
		];
	}

	/**
	 * Published timeframes with a role limit that may affect the pairs, with the entities of timeframes that have
	 * several items or locations.
	 *
	 * @since 2.11.4 Booster: moved here from Availability\AccessProfile.
	 *
	 * @param int[] $itemIds
	 * @param int[] $locationIds
	 *
	 * @return array{rows: array<int, array>, entities: array<int, array<string, int[]>>} rows of the index; entities by
	 *         post id and type (item|location) for the rows with is_multi = 1
	 *
	 * @return array<mixed>
	 */
	public static function findRoleLimitedTimeframes( array $itemIds, array $locationIds ): array {
		global $wpdb;
		$table        = Schema::table();
		$relTable     = Schema::relTable();
		$itemList     = implode( ',', array_map( 'intval', $itemIds ) );
		$locationList = implode( ',', array_map( 'intval', $locationIds ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- prepared, only integers
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_id, item_id, location_id, is_multi FROM $table
				WHERE post_type = %s AND post_status IN ('publish', 'confirmed') AND has_role_limit = 1
				AND ( is_multi = 1 OR ( item_id IN ($itemList) AND location_id IN ($locationList) ) )",
				\CommonsBooking\Wordpress\CustomPostType\Timeframe::$postType
			),
			ARRAY_A
		);

		$entities = [];
		$multiIds = array_map( 'intval', array_column( array_filter( $rows, fn( $row ) => (int) $row['is_multi'] === 1 ), 'post_id' ) );
		if ( $multiIds ) {
			foreach ( $wpdb->get_results( "SELECT post_id, entity_type, entity_id FROM $relTable WHERE post_id IN (" . implode( ',', $multiIds ) . ')', ARRAY_A ) as $rel ) {
				$entities[ (int) $rel['post_id'] ][ $rel['entity_type'] ][] = (int) $rel['entity_id'];
			}
		}
		// phpcs:enable

		return [
			'rows'     => $rows,
			'entities' => $entities,
		];
	}

	/**
	 * Placeholders for an SQL IN (...) list whose values are passed to $wpdb->prepare().
	 *
	 * @param array<mixed> $values the values the list is built for (only the count matters)
	 * @param string       $format %s or %d
	 *
	 * @return string e.g. "%s,%s,%s"
	 */
	public static function placeholders( array $values, string $format = '%s' ): string {
		return implode( ',', array_fill( 0, count( $values ), $format ) );
	}

	/**
	 * Quotes and escapes string values with $wpdb->prepare() and joins them for an SQL IN (...) list.
	 *
	 * @param string[] $values
	 *
	 * @return string comma separated, escaped and quoted
	 */
	private static function strings( array $values ): string {
		global $wpdb;

		return implode(
			',',
			array_map( fn( $value ) => $wpdb->prepare( '%s', (string) $value ), $values )
		);
	}
}
