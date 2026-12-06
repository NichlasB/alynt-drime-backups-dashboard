<?php
/**
 * Single-operation options-table connection, independent of wpdb's reconnect path.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/trait-source-policy-application-transport.php';

/**
 * Owns one nonpersistent handle, never exposed to the caller.
 */
// phpcs:disable WordPress.DB.RestrictedFunctions -- This owner has no wpdb reconnect or query-filter dispatch.
trait Alynt_Drime_Backups_Dashboard_Source_Policy_Application_Session {
	use Alynt_Drime_Backups_Dashboard_Source_Policy_Application_Transport;

	/** Sole owned handle.
	 *
	 * @var mysqli|null
	 */
	private $handle;
	/** Ambient identity captured before opening.
	 *
	 * @var wpdb
	 */
	private $ambient;
	/** Code-validated options identifier.
	 *
	 * @var string
	 */
	private $table;
	/** Bound non-secret owner identity for the revision.
	 *
	 * @var string
	 */
	private $identity;
	/** Original monotonic work deadline.
	 *
	 * @var float
	 */
	private $deadline;
	/** One observation per operation.
	 *
	 * @var bool
	 */
	private $observed = false;
	/** One mutation per operation.
	 *
	 * @var bool
	 */
	private $submitted = false;

	/**
	 * Captures only stock WordPress runtime context, with no request input.
	 *
	 * @throws RuntimeException Unsupported configuration or unavailable session.
	 */
	private function open_session() {
		$this->observed  = false;
		$this->submitted = false;
		$this->deadline  = hrtime( true ) / 1e9 + 20;
		$this->ambient   = $GLOBALS['wpdb'] ?? null;
		$this->table     = $this->ambient->options ?? '';
		if ( ! extension_loaded( 'mysqli' ) || ! extension_loaded( 'mysqlnd' )
			|| is_multisite() || ! $this->context_valid() || ! defined( 'DB_HOST' )
			|| ! defined( 'DB_NAME' ) || ! defined( 'DB_USER' ) || ! defined( 'DB_PASSWORD' )
			|| ! is_string( DB_NAME ) || ! preg_match( '/\A[A-Za-z0-9_-]{1,64}\z/', DB_NAME ) ) {
			throw new RuntimeException( 'Policy writer unavailable' );
		}
		$this->identity = hash( 'sha256', DB_NAME . ':' . $this->table );
		$this->native(
			function () {
				$this->open();
			}
		);
	}

	/**
	 * Uses only a trusted socket, numeric loopback, or verified TLS TCP.
	 *
	 * @throws RuntimeException Unrecognized transport or connection state.
	 * @throws Throwable Native connection or setup failed.
	 */
	private function open() {
		$target = $this->endpoint();
		$handle = mysqli_init();
		if ( ! $handle instanceof mysqli ) {
			throw new RuntimeException( 'Policy driver unavailable' );
		}
		$this->handle = $handle;
		try {
			if ( ! $this->configure_tls( $target[3] )
				|| ! mysqli_options( $handle, MYSQLI_OPT_CONNECT_TIMEOUT, 2 )
				|| ! mysqli_options( $handle, MYSQLI_OPT_READ_TIMEOUT, 3 )
				|| ! mysqli_options( $handle, MYSQLI_OPT_LOCAL_INFILE, false )
				|| ! mysqli_real_connect( $handle, $target[0], DB_USER, DB_PASSWORD, DB_NAME, $target[1], $target[2], $target[3] )
				|| ! mysqli_set_charset( $handle, 'utf8mb4' ) ) {
				throw new RuntimeException( 'Policy connection unavailable' );
			}
			if ( 0 !== $target[3] ) {
				$rows = $this->query( "SHOW SESSION STATUS LIKE 'Ssl_cipher'", array(), true );
				if ( 1 !== count( $rows ) || empty( $rows[0]['Value'] ) ) {
					throw new RuntimeException( 'Policy transport unavailable' );
				}
			}
			$this->admit_schema();
		} catch ( Throwable $error ) {
			$this->close();
			throw $error;
		}
	}

	/**
	 * Verifies a full unique name index and bounded session before any policy read.
	 *
	 * @throws RuntimeException Unsupported schema or session limits.
	 */
	private function admit_schema() {
		$this->query( 'SET SESSION innodb_lock_wait_timeout=1, SESSION lock_wait_timeout=1', array() );
		$session = $this->query( 'SELECT DATABASE() AS db, @@autocommit AS ac, @@innodb_lock_wait_timeout AS row_wait, @@lock_wait_timeout AS meta_wait', array(), true );
		if ( 1 !== count( $session ) || DB_NAME !== $session[0]['db']
			|| 1 !== (int) $session[0]['ac'] || 1 !== (int) $session[0]['row_wait'] || 1 !== (int) $session[0]['meta_wait'] ) {
			throw new RuntimeException( 'Policy session unavailable' );
		}
		$tables = $this->query( 'SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? LIMIT 2', array( $this->table ), true );
		$keys   = $this->query( "SELECT INDEX_NAME AS name FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND NON_UNIQUE=0 GROUP BY INDEX_NAME HAVING COUNT(*)=1 AND SUM(COLUMN_NAME='option_name' AND SUB_PART IS NULL)=1 LIMIT 2", array( $this->table ), true );
		if ( 1 !== count( $tables ) || 'InnoDB' !== $tables[0]['engine'] || empty( $keys ) ) {
			throw new RuntimeException( 'Policy storage unavailable' );
		}
	}

	/**
	 * Dispatches only fixed owner statements.
	 *
	 * @param string $sql Internal statement.
	 * @param array  $values Bound string parameters.
	 * @param bool   $read Whether this expects rows.
	 * @return array|int
	 * @throws RuntimeException Failed admission or native statement.
	 */
	private function query( $sql, array $values, $read = false ) {
		if ( ! $this->context_valid() || hrtime( true ) / 1e9 + 3 >= $this->deadline ) {
			throw new RuntimeException( 'Policy context unavailable' );
		}
		$stmt = $this->handle->prepare( $sql );
		if ( ! $stmt instanceof mysqli_stmt ) {
			throw new RuntimeException( 'Policy prepare unavailable' );
		}
		try {
			// PHP 7.4 uses bind_param(), not execute(array).
			if ( $values && ! $stmt->bind_param( str_repeat( 's', count( $values ) ), ...$values ) ) {
				throw new RuntimeException( 'Policy binding unavailable' );
			}
			if ( ! $stmt->execute() ) {
				throw new RuntimeException( 'Policy statement unavailable', $stmt->errno );
			}
			if ( ! $read ) {
				return $stmt->affected_rows;
			}
			$result = $stmt->get_result();
			if ( ! $result instanceof mysqli_result || $result->num_rows > 2 ) {
				throw new RuntimeException( 'Invalid policy rows' );
			}
			return $result->fetch_all( MYSQLI_ASSOC );
		} finally {
			$stmt->close();
		}
	}

	/**
	 * Refuses foreign configuration and SQL rewriting.
	 *
	 * @return bool
	 */
	private function context_valid() {
		if ( ! is_object( $this->ambient ) || 'wpdb' !== get_class( $this->ambient )
			|| ( $GLOBALS['wpdb'] ?? null ) !== $this->ambient || $this->ambient->options !== $this->table
			|| ! is_string( $this->table ) || ! preg_match( '/\A[A-Za-z0-9_]{1,57}options\z/', $this->table )
			|| file_exists( WP_CONTENT_DIR . '/db.php' ) || is_link( WP_CONTENT_DIR . '/db.php' ) ) {
			return false;
		}
		$query = $GLOBALS['wp_filter']['query'] ?? null;
		if ( null !== $query && ( ! is_object( $query ) || 'WP_Hook' !== get_class( $query ) || ! is_array( $query->callbacks ) ) ) {
			return false;
		}
		$groups = $query->callbacks ?? array();
		foreach ( $groups as $priority => $callbacks ) {
			if ( 0 !== $priority || 1 !== count( $callbacks ) ) {
				return false;
			}
			foreach ( $callbacks as $callback ) {
				if ( array( $this->ambient, 'remove_placeholder_escape' ) !== ( $callback['function'] ?? null ) ) {
					return false;
				}
			}
		}
		return true;
	}

	/**
	 * Authoritatively reads the one owned option; no object-cache lookup.
	 *
	 * @return array|WP_Error
	 * @throws RuntimeException A second observation is forbidden.
	 */
	private function observe() {
		if ( $this->observed || $this->submitted ) {
			throw new RuntimeException( 'Policy observation already used' );
		}
		$this->observed = true;
		$name           = Alynt_Drime_Backups_Dashboard_Source_Policy::OPTION_SOURCE_POLICIES;
		$rows           = $this->native(
			function () use ( $name ) {
				return $this->query( "SELECT IF(OCTET_LENGTH(option_value)<=16384,CAST(option_value AS BINARY),NULL) AS option_value,autoload FROM `{$this->table}` WHERE option_name=? AND CAST(option_name AS BINARY)=CAST(? AS BINARY) LIMIT 1", array( $name, $name ), true );
			}
		);
		return Alynt_Drime_Backups_Dashboard_Source_Policy_Stored_Map::decode( $rows[0] ?? null, $this->identity, array( 'yes', 'no', 'on', 'off', 'auto', 'auto-on', 'auto-off' ) );
	}

	/** Submits one private native write.
	 *
	 * @param array|null $row Internal observation.
	 * @param string     $value Replacement bytes.
	 * @return int|string
	 */
	private function mutate( $row, $value ) {
		return $this->native(
			function () use ( $row, $value ) {
				return $this->mutation( $row, $value );
			}
		);
	}

	/**
	 * Submits one mutation for the observed row.
	 *
	 * @param array|null $row Internal observation.
	 * @param string     $value Replacement bytes.
	 * @return int|string
	 * @throws RuntimeException Unavailable write.
	 * @throws Throwable Unconfirmed mutation.
	 */
	private function mutation( $row, $value ) {
		if ( ! $this->observed || $this->submitted || strlen( $value ) > 16384 ) {
			throw new RuntimeException( 'Policy mutation unavailable' );
		}
		$this->submitted = true;
		$name            = Alynt_Drime_Backups_Dashboard_Source_Policy::OPTION_SOURCE_POLICIES;
		try {
			if ( null !== $row ) {
				return $this->query( "UPDATE `{$this->table}` SET option_value=?, autoload='no' WHERE option_name=? AND CAST(option_name AS BINARY)=CAST(? AS BINARY) AND CAST(option_value AS BINARY)=CAST(? AS BINARY) AND OCTET_LENGTH(option_value)=? AND CAST(autoload AS BINARY)=CAST(? AS BINARY) AND OCTET_LENGTH(autoload)=?", array( $value, $name, $name, $row['option_value'], (string) strlen( $row['option_value'] ), $row['autoload'], (string) strlen( $row['autoload'] ) ) );
			}
			return $this->query( "INSERT INTO `{$this->table}` (option_name,option_value,autoload) VALUES (?,?,'no')", array( $name, $value ) );
		} catch ( Throwable $error ) {
			if ( null === $row && 1062 === $error->getCode() ) {
				return 'duplicate';
			}
			if ( in_array( $error->getCode(), array( 1205, 1213 ), true ) ) {
				return 'lock-failed';
			}
			throw $error;
		}
	}

	/** Closes exactly this connection, once. */
	private function close() {
		$handle       = $this->handle;
		$this->handle = null;
		return null === $handle || $this->native(
			static function () use ( $handle ) {
				return $handle->close();
			}
		);
	}

	/**
	 * Keeps native warnings out of logs and UI without a report-mode change.
	 *
	 * @param callable $operation Fixed internal operation.
	 * @return mixed
	 */
	private function native( $operation ) {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Scoped to private native operations and immediately restored.
		set_error_handler(
			static function () {
				throw new RuntimeException( 'Policy driver unavailable' );
			}
		);
		try {
			return $operation();
		} finally {
			restore_error_handler();
		}
	}
}
