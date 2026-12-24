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

namespace Base3\DatabaseWorkbench\Test\Feature;

use Base3\CoreFoundation\Authorization\Api\IFeature;
use Base3\CoreFoundation\Translation\Api\ITranslation;
use Base3\DatabaseWorkbench\Feature\DatabaseWorkbenchFeature;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DatabaseWorkbenchFeature::class)]
final class DatabaseWorkbenchFeatureTest extends TestCase {

	public function testDeclaresOneUnassignedWorkbenchPermission(): void {
		$feature = new DatabaseWorkbenchFeature($this->createStub(ITranslation::class));
		$permissions = $feature->getPermissions();

		self::assertInstanceOf(IFeature::class, $feature);
		self::assertSame('databaseworkbenchfeature', DatabaseWorkbenchFeature::getName());
		self::assertCount(1, $permissions);
		self::assertSame('feature', $permissions[0]->scope);
		self::assertSame(DatabaseWorkbenchFeature::getName(), $permissions[0]->permission);
		self::assertSame([], $feature->getDefaultAudience());
	}

	public function testFeatureMetadataUsesPluginOwnedTranslations(): void {
		$translation = $this->createMock(ITranslation::class);
		$translation->expects(self::exactly(2))->method('translate')->willReturnCallback(
			static function(string $set, string $section, string $key, string $fallback = ''): string {
				self::assertSame('Administration', $set);
				self::assertSame('feature', $section);
				self::assertSame('', $fallback);
				return $key;
			}
		);
		$feature = new DatabaseWorkbenchFeature($translation);

		self::assertSame('label_databaseworkbench', $feature->getLabel());
		self::assertSame('description_databaseworkbench', $feature->getDescription());
	}

	public function testEverySupportedLanguageContainsSecurityAndFeatureTexts(): void {
		$root = dirname(__DIR__, 2);
		$languages = array_map(
			static fn(string $file): string => basename($file, '.ini'),
			glob($root . '/lang/Display/*.ini') ?: []
		);
		self::assertNotEmpty($languages);

		foreach ($languages as $language) {
			$administration = parse_ini_file(
				$root . '/lang/Administration/' . $language . '.ini',
				true,
				INI_SCANNER_RAW
			);
			$display = parse_ini_file($root . '/lang/Display/' . $language . '.ini', true, INI_SCANNER_RAW);
			self::assertIsArray($administration, $language);
			self::assertIsArray($display, $language);
			foreach (['label_databaseworkbench', 'description_databaseworkbench'] as $key) {
				self::assertNotEmpty($administration['feature'][$key] ?? '', $language . '/' . $key);
			}
			foreach (['access_denied', 'authentication_required', 'session_required'] as $key) {
				self::assertNotEmpty(
					$display['databaseworkbench_display'][$key] ?? '',
					$language . '/' . $key
				);
			}
		}
	}
}
