<?php declare(strict_types=1);

/***********************************************************************
 * This file is part of DatabaseWorkbench for BASE3 Framework.
 *
 * DatabaseWorkbench provides embedded MySQL and MariaDB administration.
 * It supports browsing, schema inspection, row changes and SQL queries.
 * Server-side operations use a dedicated authorized JSON endpoint.
 *
 * Developed by Daniel Dahme
 * Licensed under GPL-3.0-or-later
 * https://www.gnu.org/licenses/gpl-3.0.en.html
 *
 * https://base3.de/v/databaseworkbench
 * https://github.com/ddbase3/DatabaseWorkbench
 **********************************************************************/

namespace Base3\DatabaseWorkbench\Api;

/**
 * Session-bound request token operations for the database workbench.
 */
interface IDatabaseWorkbenchCsrf {

	/**
	 * Issue or reuse the token stored in the current session.
	 *
	 * @return string The session token; a new token is generated when none is usable.
	 * @throws \Base3\DatabaseWorkbench\Exception\DatabaseWorkbenchCsrfException If session startup fails.
	 */
	public function issueToken(): string;

	/**
	 * Compare a nonempty token with the current session token.
	 *
	 * @param string $token Token supplied by the caller.
	 * @return bool True only when the token matches; false for empty or mismatched tokens.
	 * @throws \Base3\DatabaseWorkbench\Exception\DatabaseWorkbenchCsrfException If session startup fails.
	 */
	public function isValid(string $token): bool;

	/**
	 * Reject an invalid request token.
	 *
	 * @param string $token Token supplied by the caller.
	 * @return void Returns normally only for a valid token.
	 * @throws \Base3\DatabaseWorkbench\Exception\DatabaseWorkbenchCsrfException If session startup fails
	 * or the token is invalid.
	 */
	public function assertValid(string $token): void;
}
