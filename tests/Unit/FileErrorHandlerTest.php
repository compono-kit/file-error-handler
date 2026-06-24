<?php declare(strict_types=1);

namespace ComponoKit\ErrorHandlers\Sentry\Tests\Unit;

use ComponoKit\ErrorHandlers\Files\Configs\ConfiguresFileErrorHandler;
use ComponoKit\ErrorHandlers\Files\FileErrorHandler;
use ComponoKit\ErrorHandlers\Interfaces\HandlesErrors;
use PHPUnit\Framework\TestCase;

class FileErrorHandlerTest extends TestCase
{
	private string $tempDirectory;
	private string $logFile;

	protected function setUp(): void
	{
		$this->tempDirectory = sys_get_temp_dir() . '/file-error-handler-test-' . uniqid();
		$this->logFile       = $this->tempDirectory . '/test.log';
	}

	protected function tearDown(): void
	{
		if ( file_exists( $this->logFile ) )
		{
			unlink( $this->logFile );
		}

		if ( is_dir( $this->tempDirectory ) )
		{
			rmdir( $this->tempDirectory );
		}
	}

	public function testImplementsHandlesErrorsInterface(): void
	{
		$handler = new FileErrorHandler( $this->createConfig( $this->logFile ) );

		$this->assertInstanceOf( HandlesErrors::class, $handler );
	}

	public function testInstallCreatesDirectoryIfNotExists(): void
	{
		$handler = new FileErrorHandler( $this->createConfig( $this->logFile ) );

		$this->assertDirectoryDoesNotExist( $this->tempDirectory );

		$handler->install();

		$this->assertDirectoryExists( $this->tempDirectory );
	}

	public function testInstallDoesNotThrowIfDirectoryAlreadyExists(): void
	{
		mkdir( $this->tempDirectory, 0755, true );

		$handler = new FileErrorHandler( $this->createConfig( $this->logFile ) );

		$handler->install();

		$this->assertDirectoryExists( $this->tempDirectory );
	}

	public function testErrorWritesMessageToFile(): void
	{
		$this->prepareDirectory();

		$handler = new FileErrorHandler( $this->createConfig( $this->logFile ) );
		$handler->error( 'Something went wrong' );

		$content = file_get_contents( $this->logFile );
		$this->assertStringContainsString( '[Error]: Something went wrong', $content );
	}

	public function testWarningWritesMessageToFile(): void
	{
		$this->prepareDirectory();

		$handler = new FileErrorHandler( $this->createConfig( $this->logFile ) );
		$handler->warning( 'Low disk space' );

		$content = file_get_contents( $this->logFile );
		$this->assertStringContainsString( '[Warning]: Low disk space', $content );
	}

	public function testCriticalWritesMessageToFile(): void
	{
		$this->prepareDirectory();

		$handler = new FileErrorHandler( $this->createConfig( $this->logFile ) );
		$handler->critical( 'Database unreachable' );

		$content = file_get_contents( $this->logFile );
		$this->assertStringContainsString( '[Critical]: Database unreachable', $content );
	}

	public function testAlertWritesMessageToFile(): void
	{
		$this->prepareDirectory();

		$handler = new FileErrorHandler( $this->createConfig( $this->logFile ) );
		$handler->alert( 'Action required immediately' );

		$content = file_get_contents( $this->logFile );
		$this->assertStringContainsString( '[Alert]: Action required immediately', $content );
	}

	public function testEmergencyWritesMessageToFile(): void
	{
		$this->prepareDirectory();

		$handler = new FileErrorHandler( $this->createConfig( $this->logFile ) );
		$handler->emergency( 'System is down' );

		$content = file_get_contents( $this->logFile );
		$this->assertStringContainsString( '[Emergency]: System is down', $content );
	}

	public function testExceptionWritesThrowableDetailsToFile(): void
	{
		$this->prepareDirectory();

		$throwable = new \RuntimeException( 'Test exception message' );

		$handler = new FileErrorHandler( $this->createConfig( $this->logFile ) );
		$handler->exception( $throwable, 'An exception occurred' );

		$content = file_get_contents( $this->logFile );
		$this->assertStringContainsString( '[Message]: An exception occurred', $content );
		$this->assertStringContainsString( '[Exception]: (RuntimeException) Test exception message', $content );
	}

	public function testExceptionWritesStackTrace(): void
	{
		$this->prepareDirectory();

		$throwable = new \LogicException( 'Logic error' );

		$handler = new FileErrorHandler( $this->createConfig( $this->logFile ) );
		$handler->exception( $throwable );

		$content = file_get_contents( $this->logFile );
		$this->assertStringContainsString( '#0', $content );
	}

	public function testExceptionUsesFullyQualifiedExceptionClass(): void
	{
		$this->prepareDirectory();

		$throwable = new \InvalidArgumentException( 'Bad argument' );

		$handler = new FileErrorHandler( $this->createConfig( $this->logFile ) );
		$handler->exception( $throwable );

		$content = file_get_contents( $this->logFile );
		$this->assertStringContainsString( 'InvalidArgumentException', $content );
	}

	public function testLogEntryContainsTimestamp(): void
	{
		$this->prepareDirectory();

		$handler = new FileErrorHandler( $this->createConfig( $this->logFile ) );
		$handler->error( 'Timed message' );

		$content = file_get_contents( $this->logFile );
		$this->assertMatchesRegularExpression( '/\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $content );
	}

	public function testAppendModeKeepsPreviousEntries(): void
	{
		$this->prepareDirectory();

		$handler = new FileErrorHandler( $this->createConfig( $this->logFile ) );
		$handler->error( 'First entry' );
		$handler->error( 'Second entry' );

		$content = file_get_contents( $this->logFile );
		$this->assertStringContainsString( 'First entry', $content );
		$this->assertStringContainsString( 'Second entry', $content );
	}

	public function testOverwriteModeReplacesFileContent(): void
	{
		$this->prepareDirectory();

		$handler = new FileErrorHandler( $this->createConfig( $this->logFile, false ) );
		$handler->error( 'First entry' );
		$handler->error( 'Second entry' );

		$content = file_get_contents( $this->logFile );
		$this->assertStringNotContainsString( 'First entry', $content );
		$this->assertStringContainsString( 'Second entry', $content );
	}

	private function createConfig( string $filePathName, bool $appendingMode = true ): ConfiguresFileErrorHandler
	{
		return new class($filePathName, $appendingMode) implements ConfiguresFileErrorHandler {
			public function __construct(
				private readonly string $filePathName,
				private readonly bool $appendingMode,
			) {}

			public function getFilePathName(): string
			{
				return $this->filePathName;
			}

			public function appendingModeEnabled(): bool
			{
				return $this->appendingMode;
			}
		};
	}

	private function prepareDirectory(): void
	{
		mkdir( $this->tempDirectory, 0755, true );
	}
}
