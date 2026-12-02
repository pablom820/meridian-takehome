<?php
/**
 * Staff directory department filter.
 *
 * @package MeridianTheme
 */

namespace MeridianTheme\People;

use TenupFramework\Module;
use TenupFramework\ModuleInterface;

/**
 * Registers the query var the staff directory is filtered by.
 *
 * The filter lives in the page address (`/team/?department={slug}`) so a
 * filtered view can be shared and reloaded. It deliberately does not use the
 * `staff_department` taxonomy's own query var: WordPress applies that one to the
 * main query (narrowing it and making `is_tax()` true), so the filter would leak
 * into everything that reads the main query. This var is read only by a Staff
 * List block that has the filter enabled, so it never changes the main query or
 * any other listing.
 *
 * @package MeridianTheme
 */
class DepartmentFilter implements ModuleInterface {

	use Module;

	/**
	 * Query var holding the selected department's slug.
	 *
	 * @var string
	 */
	public const QUERY_VAR = 'department';

	/**
	 * Can this module be registered?
	 *
	 * @return bool
	 */
	public function can_register() {
		return true;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'query_vars', [ $this, 'add_query_var' ] );
	}

	/**
	 * Make the department query var public so WordPress parses it from the URL.
	 *
	 * @param array<int, string> $vars Public query vars.
	 * @return array<int, string>
	 */
	public function add_query_var( $vars ) {
		$vars[] = self::QUERY_VAR;

		return $vars;
	}
}
