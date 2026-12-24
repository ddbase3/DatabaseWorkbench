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

namespace Base3\DatabaseWorkbench\Display;

use Base3\CoreFoundation\Api\IAssetResolver;
use Base3\CoreFoundation\Api\IDisplay;
use Base3\CoreFoundation\Api\IMvcView;
use Base3\CoreFoundation\Authorization\Api\IAuthorizationService;
use Base3\CoreFoundation\Authorization\Dto\AuthorizationRequest;
use Base3\CoreFoundation\LinkTarget\Api\ILinkTargetService;
use Base3\CoreFoundation\Usermanager\Api\IUsermanager;
use Base3\CoreFoundation\Usermanager\Permission;
use Base3\DatabaseWorkbench\Api\IDatabaseWorkbenchCsrf;
use Base3\DatabaseWorkbench\Feature\DatabaseWorkbenchFeature;
use Throwable;

final class DatabaseWorkbenchDisplay implements IDisplay {

	private array $data = [];

	public function __construct(
		private readonly IMvcView $view,
		private readonly IAssetResolver $assetResolver,
		private readonly ILinkTargetService $linkTargetService,
		private readonly IDatabaseWorkbenchCsrf $csrf,
		private readonly IUsermanager $userManager,
		private readonly IAuthorizationService $authorization
	) {}

	public static function getName(): string {
		return 'databaseworkbenchdisplay';
	}

	public function setData($data) {
		$this->data = is_array($data) ? $data : [];
	}

	public function getOutput(string $out = 'html', bool $final = false): string {
		$this->view->setPath(dirname(__DIR__, 2));
		$this->view->loadBricks('Display');
		$translations = $this->view->getBricks('databaseworkbench_display');
		$translations = is_array($translations) ? $translations : [];

		if (!$this->isAuthenticated()) {
			return $this->renderError((string)($translations['authentication_required'] ?? ''));
		}

		$authorized = false;
		try {
			$authorized = $this->authorization->decide(
				new AuthorizationRequest(
					$this->authorization->getDefaultAuthority(),
					Permission::for('feature', DatabaseWorkbenchFeature::getName())
				)
			)->isAllowed();
		} catch (Throwable) {
			// Do not render the workbench if feature authorization is unavailable.
		}
		if (!$authorized) {
			return $this->renderError((string)($translations['access_denied'] ?? ''));
		}

		try {
			$token = $this->csrf->issueToken();
		}
		catch (Throwable) {
			return $this->renderError((string)($translations['session_required'] ?? ''));
		}

		$title = trim((string)($translations['title'] ?? ''));
		$config = array_merge(
			[
				'title' => $title !== '' ? $title : 'Database Workbench',
				'page_size' => 50,
			],
			$this->data
		);

		$this->view->setTemplate('Display/DatabaseWorkbenchDisplay.php');
		$this->view->assign('title', (string) $config['title']);
		$this->view->assign('page_size', max(1, min(200, (int) $config['page_size'])));
		$this->view->assign(
			'endpoint',
			$this->linkTargetService->getLink(
				[
					'name' => 'databaseworkbenchapi',
					'out' => 'json',
				]
			)
		);
		$this->view->assign('csrf', $token);
		$this->view->assign('translations', $translations);
		$this->view->assign('resolve', fn(string $path): string => $this->assetResolver->resolve($path));

		return $this->view->loadTemplate();
	}

	private function renderError(string $message): string {
		return '<div class="databaseworkbench-error" role="alert">'
			. htmlspecialchars($message, ENT_QUOTES, 'UTF-8')
			. '</div>';
	}

	private function isAuthenticated(): bool {
		$user = $this->userManager->getUser();
		if ($user === null) return false;
		$userId = $user->id;
		return (is_int($userId) && $userId > 0)
			|| (is_string($userId) && trim($userId) !== '' && trim($userId) !== '0');
	}
}
