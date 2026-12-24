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
 * Database administration operations on the configured connection.
 * Callers must enforce authorization before invoking these operations.
 */
interface IDatabaseWorkbenchService {

	/**
	 * Read connection metadata and table count.
	 *
	 * @return array Database, version, charset, collation and tables count.
	 * @throws \Base3\DatabaseWorkbench\Exception\DatabaseWorkbenchException On detected database or input errors.
	 */
	public function getOverview(): array;

	/**
	 * List tables visible to the configured connection.
	 *
	 * @return array List of table metadata including name, engine, row count and sizes.
	 * @throws \Base3\DatabaseWorkbench\Exception\DatabaseWorkbenchException On detected database or input errors.
	 */
	public function getTables(): array;

	/**
	 * Read column, index and creation metadata for a known table.
	 *
	 * @param string $table Existing table name.
	 * @return array Table name, columns, indexes, primary_key and create_sql.
	 * @throws \Base3\DatabaseWorkbench\Exception\DatabaseWorkbenchException On detected database or input errors.
	 */
	public function getStructure(string $table): array;

	/**
	 * Read a page of rows and their primary key values.
	 *
	 * @param string $table Existing table name.
	 * @param int $page One-based page; values below one are clamped.
	 * @param int $pageSize Requested size, clamped to 1 through 200.
	 * @param string $orderBy Column name; empty or unknown selects the default column.
	 * @param string $orderDirection Descending for desc, otherwise ascending.
	 * @return array Rows, columns, primary key, ordering and pagination metadata.
	 * @throws \Base3\DatabaseWorkbench\Exception\DatabaseWorkbenchException On detected database or input errors.
	 */
	public function browse(
		string $table,
		int $page,
		int $pageSize,
		string $orderBy = '',
		string $orderDirection = 'asc'
	): array;

	/**
	 * Insert a row, ignoring unknown and generated columns.
	 *
	 * @param string $table Existing table name.
	 * @param array $values Column names mapped to input values.
	 * @param array $nullColumns Columns whose supplied values become SQL NULL.
	 * @return array affected_rows and insert_id.
	 * @throws \Base3\DatabaseWorkbench\Exception\DatabaseWorkbenchException On detected database or input errors.
	 */
	public function insert(string $table, array $values, array $nullColumns = []): array;

	/**
	 * Update at most one row identified by its complete primary key.
	 *
	 * @param string $table Existing table name.
	 * @param array $key Primary key column names mapped to values.
	 * @param array $values Column names mapped to replacement values.
	 * @param array $nullColumns Columns whose supplied values become SQL NULL.
	 * @return array affected_rows count.
	 * @throws \Base3\DatabaseWorkbench\Exception\DatabaseWorkbenchException On detected database or input errors.
	 */
	public function update(string $table, array $key, array $values, array $nullColumns = []): array;

	/**
	 * Delete at most one row identified by its complete primary key.
	 *
	 * @param string $table Existing table name.
	 * @param array $key Primary key column names mapped to values.
	 * @return array affected_rows count.
	 * @throws \Base3\DatabaseWorkbench\Exception\DatabaseWorkbenchException On detected database or input errors.
	 */
	public function delete(string $table, array $key): array;

	/**
	 * Remove all rows using TRUNCATE TABLE.
	 *
	 * @param string $table Existing table name.
	 * @return array The table name.
	 * @throws \Base3\DatabaseWorkbench\Exception\DatabaseWorkbenchException On detected database or input errors.
	 */
	public function truncate(string $table): array;

	/**
	 * Remove the table using DROP TABLE.
	 *
	 * @param string $table Existing table name.
	 * @return array The table name.
	 * @throws \Base3\DatabaseWorkbench\Exception\DatabaseWorkbenchException On detected database or input errors.
	 */
	public function drop(string $table): array;

	/**
	 * Execute nonempty SQL on the configured connection; may change database state.
	 *
	 * @param string $sql SQL statement to execute.
	 * @return array Result type and rows (at most 500), or mutation counts and insert ID.
	 * @throws \Base3\DatabaseWorkbench\Exception\DatabaseWorkbenchException On detected database or input errors.
	 */
	public function executeSql(string $sql): array;

	/**
	 * Generate SQL export including table definition and up to 5000 rows.
	 *
	 * @param string $table Existing table name.
	 * @return array filename, content, total_rows, exported_rows and truncated flag.
	 * @throws \Base3\DatabaseWorkbench\Exception\DatabaseWorkbenchException On detected database or input errors.
	 */
	public function exportTable(string $table): array;
}
