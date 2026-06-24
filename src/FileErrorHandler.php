<?php declare(strict_types=1);

namespace ComponoKit\ErrorHandlers\Files;

use ComponoKit\ErrorHandlers\Files\Configs\ConfiguresFileErrorHandler;
use ComponoKit\ErrorHandlers\Interfaces\HandlesErrors;

class FileErrorHandler implements HandlesErrors
{

	public function __construct( private ConfiguresFileErrorHandler $config )
	{
	}

	public function install(): void
	{
		$path = dirname( $this->config->getFilePathName() );

		if ( !is_dir( $path ) )
		{
			if ( !mkdir( $path, 0755, true ) && !is_dir( $path ) )
			{
				throw new \RuntimeException( sprintf( 'Directory "%s" was not created', $path ) );
			}
		}
	}

	public function exception( \Throwable $throwable, string $message = '', array $context = [], array $tags = [] ): void
	{
		$this->logMessage(
			sprintf(
				"%s [Message]: %s\n[Exception]: (%s) %s\n%s\n",
				(new \DateTime())->format( 'Y-m-d H:i:s' ),
				$message,
				get_class( $throwable ),
				$throwable->getMessage(),
				$throwable->getTraceAsString()
			)
		);
	}

	public function emergency( string $message, array $context = [], array $tags = [] ): void
	{
		$this->logMessage( sprintf( "%s [Emergency]: %s\n", (new \DateTime())->format( 'Y-m-d H:i:s' ), $message ) );
	}

	public function alert( string $message, array $context = [], array $tags = [] ): void
	{
		$this->logMessage( sprintf( "%s [Alert]: %s\n", (new \DateTime())->format( 'Y-m-d H:i:s' ), $message ) );
	}

	public function critical( string $message, array $context = [], array $tags = [] ): void
	{
		$this->logMessage( sprintf( "%s [Critical]: %s\n", (new \DateTime())->format( 'Y-m-d H:i:s' ), $message ) );
	}

	public function error( string $message, array $context = [], array $tags = [] ): void
	{
		$this->logMessage( sprintf( "%s [Error]: %s\n", (new \DateTime())->format( 'Y-m-d H:i:s' ), $message ) );
	}

	public function warning( string $message, array $context = [], array $tags = [] ): void
	{
		$this->logMessage( sprintf( "%s [Warning]: %s\n", (new \DateTime())->format( 'Y-m-d H:i:s' ), $message ) );
	}

	private function logMessage( string $message ): void
	{
		$file = new \SplFileObject( $this->config->getFilePathName(), $this->config->appendingModeEnabled() ? 'a' : 'w' );
		$file->fwrite( $message );
	}
}
