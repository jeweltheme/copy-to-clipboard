<?php
namespace Pxlabsc2c\Pro\Rules;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Copy events: the table, writing to it, reports from it and its daily clean-up.
 *
 * Times are stored in UTC; reports group them by the site's own days and hours.
 */
class Pxlabsc2c_Database {

	const CRON    = 'pxlabsc2c_analytics_cleanup';
	const SOURCES = array( 'injector', 'shortcode', 'block', 'elementor', 'automatic' );

	/**
	 * Construct method
	 */
	public function __construct() {
		add_action( self::CRON, array( $this, 'cleanup' ) );
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'pxlabsc2c_events';
	}

	/**
	 * Create or update the table.
	 */
	public static function create_table() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			rule_id bigint(20) unsigned NOT NULL DEFAULT 0,
			source varchar(20) NOT NULL DEFAULT 'injector',
			success tinyint(1) NOT NULL DEFAULT 1,
			failure_reason varchar(100) NOT NULL DEFAULT '',
			post_id bigint(20) unsigned NOT NULL DEFAULT 0,
			post_type varchar(20) NOT NULL DEFAULT '',
			page_url varchar(500) NOT NULL DEFAULT '',
			device varchar(20) NOT NULL DEFAULT '',
			browser varchar(20) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at),
			KEY rule_created (rule_id,created_at)
			) {$charset};"
		);
	}

	/**
	 * Store one event. Values are already clean.
	 *
	 * @param array $event Column values.
	 *
	 * @return bool
	 */
	public static function insert( $event ) {
		global $wpdb;
		$event['created_at'] = gmdate( 'Y-m-d H:i:s' );

		return false !== $wpdb->insert( self::table(), $event ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Drop events older than the retention window (about 13 months), in batches.
	 */
	public function cleanup() {
		global $wpdb;
		$days   = max( 1, (int) apply_filters( 'pxlabsc2c_analytics_retention_days', 395 ) );
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );

		do {
			$deleted = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s LIMIT 1000', self::table(), $cutoff ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		} while ( 1000 === $deleted );
	}

	/**
	 * Successful copies per rule in a number of days, keyed by rule ID.
	 *
	 * @param int $days Length of the period.
	 * @param int $ago  Days ago that it ended; 0 for until now.
	 *
	 * @return array<int,int>
	 */
	public static function copies_per_rule( $days = 30, $ago = 0 ) {
		$to   = time() + 1 - $ago * DAY_IN_SECONDS;
		$rows = self::rows( 'rule_id AS name', $to - $days * DAY_IN_SECONDS, $to, "source = 'injector' AND success = 1", 'rule_id', 1000 );
		return array_column( $rows, 'count', 'name' );
	}

	/**
	 * Copies in the last 30 days and in all.
	 *
	 * @return array
	 */
	public static function summary() {
		return array(
			'total_30d' => self::count( time() - 30 * DAY_IN_SECONDS, time() + 1 ),
			'total_all' => self::count( 0, time() + 1 ),
		);
	}

	/**
	 * Everything the Analytics screen shows for a period.
	 *
	 * @param int $from    Start, Unix time.
	 * @param int $to      End, Unix time.
	 * @param int $rule_id Only this rule; 0 for everything.
	 *
	 * @return array
	 */
	public static function report( $from, $to, $rule_id = 0 ) {
		global $wpdb;
		$where    = $rule_id ? $wpdb->prepare( 'rule_id = %d', $rule_id ) : '1=1';
		$copied   = $where . ' AND success = 1';
		$total    = self::count( $from, $to, $copied );
		$previous = self::count( $from - ( $to - $from ), $from, $copied );
		$pages    = 'page_url AS name, MAX(post_id) AS post_id';

		$rules = array();
		foreach ( self::rows( 'rule_id AS name', $from, $to, $copied . " AND source = 'injector'", 'rule_id', 10 ) as $row ) {
			$post    = Pxlabsc2c_Rules::post( (int) $row['name'], Pxlabsc2c_Rules::RULE );
			$rules[] = array(
				'id'    => $post ? $post->ID : 0,
				'name'  => $post ? $post->post_title : __( 'Deleted rule', 'copy-to-clipboard' ),
				'count' => $row['count'],
			);
		}

		return array(
			'total'           => $total,
			'previous'        => $previous,
			'change_percent'  => $previous ? round( ( $total - $previous ) / $previous * 100, 1 ) : ( $total ? 100 : 0 ),
			'failures'        => self::count( $from, $to, $where . ' AND success = 0' ),
			'active_rules'    => count( self::rows( 'rule_id AS name', $from, $to, $copied . " AND source = 'injector'", 'rule_id', 1000 ) ),
			'trend'           => self::trend( $from, $to, $copied ),
			'peak_hours'      => self::peak_hours( $from, $to, $copied ),
			'top_rules'       => $rules,
			'sources'         => self::rows( 'source AS name', $from, $to, $copied, 'source' ),
			'devices'         => self::rows( 'device AS name', $from, $to, $copied, 'device' ),
			'browsers'        => self::rows( 'browser AS name', $from, $to, $copied, 'browser' ),
			'post_types'      => self::rows( 'post_type AS name', $from, $to, $copied, 'post_type' ),
			'failure_reasons' => self::rows( 'failure_reason AS name', $from, $to, $where . ' AND success = 0', 'failure_reason' ),
			'top_pages'       => self::rows( $pages, $from, $to, $copied, 'page_url' ),
			'shortcode_pages' => self::rows( $pages, $from, $to, $copied . " AND source = 'shortcode'", 'page_url' ),
			'block_pages'     => self::rows( $pages, $from, $to, $copied . " AND source = 'block'", 'page_url' ),
		);
	}

	/**
	 * Number of events in a period.
	 *
	 * @param int    $from  Start.
	 * @param int    $to    End.
	 * @param string $where Prepared SQL condition.
	 *
	 * @return int
	 */
	private static function count( $from, $to, $where = 'success = 1' ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB -- $where is built from literals and prepare() in this class.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE created_at >= %s AND created_at < %s AND {$where}", self::table(), gmdate( 'Y-m-d H:i:s', $from ), gmdate( 'Y-m-d H:i:s', $to ) ) );
	}

	/**
	 * Events grouped by a column, most first: `name` and `count`.
	 *
	 * @param string $select Literal select list, with the group as `name`.
	 * @param int    $from   Start.
	 * @param int    $to     End.
	 * @param string $where  Prepared SQL condition.
	 * @param string $group  Literal column.
	 * @param int    $limit  Rows.
	 *
	 * @return array[]
	 */
	private static function rows( $select, $from, $to, $where, $group, $limit = 10 ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB -- every interpolated part is a literal from this class or prepared.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT {$select}, COUNT(*) AS count FROM %i WHERE created_at >= %s AND created_at < %s AND {$where} GROUP BY {$group} ORDER BY count DESC LIMIT %d", self::table(), gmdate( 'Y-m-d H:i:s', $from ), gmdate( 'Y-m-d H:i:s', $to ), $limit ), ARRAY_A );

		foreach ( (array) $rows as $i => $row ) {
			$rows[ $i ]['count'] = (int) $row['count'];
		}
		return (array) $rows;
	}

	/**
	 * Copies per hour (up to two days) or per day, with the empty ones filled in.
	 *
	 * @param int    $from  Start.
	 * @param int    $to    End.
	 * @param string $where Prepared SQL condition.
	 *
	 * @return array[] `date` (site time) and `count`.
	 */
	private static function trend( $from, $to, $where ) {
		$format = $to - $from <= 2 * DAY_IN_SECONDS ? 'Y-m-d H:00' : 'Y-m-d';
		$counts = array();
		foreach ( self::slots( $from, $to, $where ) as $time => $count ) {
			$key            = wp_date( $format, $time );
			$counts[ $key ] = ( isset( $counts[ $key ] ) ? $counts[ $key ] : 0 ) + $count;
		}

		$out = array();
		// Hourly steps, so a day that daylight saving makes shorter or longer is still listed once.
		for ( $time = $from; $time < $to; $time += HOUR_IN_SECONDS ) {
			$key         = wp_date( $format, $time );
			$out[ $key ] = array(
				'date'  => $key,
				'count' => isset( $counts[ $key ] ) ? $counts[ $key ] : 0,
			);
		}
		return array_values( $out );
	}

	/**
	 * Copies for each hour of the day, 0 to 23.
	 *
	 * @param int    $from  Start.
	 * @param int    $to    End.
	 * @param string $where Prepared SQL condition.
	 *
	 * @return int[]
	 */
	private static function peak_hours( $from, $to, $where ) {
		$hours = array_fill( 0, 24, 0 );
		foreach ( self::slots( $from, $to, $where ) as $time => $count ) {
			$hours[ (int) wp_date( 'G', $time ) ] += $count;
		}
		return $hours;
	}

	/**
	 * Copies per UTC quarter hour, keyed by its start: every time zone's hours and days are made of these.
	 *
	 * @param int    $from  Start.
	 * @param int    $to    End.
	 * @param string $where Prepared SQL condition.
	 *
	 * @return array<int,int>
	 */
	private static function slots( $from, $to, $where ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB -- $where is built from literals and prepare() in this class.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT TIMESTAMPDIFF(MINUTE, '1970-01-01', created_at) DIV 15 AS slot, COUNT(*) AS count FROM %i WHERE created_at >= %s AND created_at < %s AND {$where} GROUP BY slot", self::table(), gmdate( 'Y-m-d H:i:s', $from ), gmdate( 'Y-m-d H:i:s', $to ) ), ARRAY_A );

		$out = array();
		foreach ( (array) $rows as $row ) {
			$out[ (int) $row['slot'] * 900 ] = (int) $row['count'];
		}
		return $out;
	}
}
