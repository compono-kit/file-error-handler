<?php declare(strict_types=1);

namespace ComponoKit\ErrorHandlers\Files\Configs;

interface ConfiguresFileErrorHandler
{
	public function getFilePathName(): string;

	public function appendingModeEnabled(): bool;
}
