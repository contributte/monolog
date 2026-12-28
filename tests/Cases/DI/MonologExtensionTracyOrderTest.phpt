<?php declare(strict_types = 1);

use Contributte\Monolog\DI\MonologExtension;
use Contributte\Monolog\LoggerHolder;
use Contributte\Monolog\Tracy\LazyTracyLogger;
use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\ContainerBuilder;
use Monolog\Handler\HandlerInterface;
use Monolog\Handler\NullHandler;
use Monolog\Handler\PsrHandler;
use Monolog\Logger;
use Nette\DI\Compiler;
use Nette\DI\Container;
use Psr\Log\LoggerInterface;
use Tester\Assert;
use Tracy\Bridges\Nette\TracyExtension;
use Tracy\Debugger;
use Tracy\ILogger;
use Tracy\Logger as TracyLogger;

require __DIR__ . '/../../bootstrap.php';

/**
 * @return class-string[]
 */
function getHandlers(Container $container): array
{
	/** @var Logger $logger */
	$logger = $container->getByType(LoggerInterface::class);

	return array_values(array_map(static fn (HandlerInterface $handler): string => $handler::class, $logger->getHandlers()));
}

// Tracy registered after Monolog is not hooked
Toolkit::test(static function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(static function (Compiler $compiler): void {
			$compiler->loadConfig(__DIR__ . '/../../fixtures/config.neon');
			$compiler->addExtension('monolog', new MonologExtension());
			$compiler->addExtension('tracy', new TracyExtension());
		})
		->build();

	$container->initialize();

	Assert::type(Logger::class, $container->getByType(LoggerInterface::class));
	Assert::type(TracyLogger::class, $container->getByType(ILogger::class));
	Assert::same([NullHandler::class], getHandlers($container));
});

// Tracy is not used at all
Toolkit::test(static function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(static function (Compiler $compiler): void {
			$compiler->addExtension('monolog', new MonologExtension());
			$compiler->loadConfig(__DIR__ . '/../../fixtures/config.neon');
		})
		->build();

	$container->initialize();

	Assert::type(Logger::class, $container->getByType(LoggerInterface::class));
	Assert::null($container->getByType(ILogger::class, false));
	Assert::same('default', LoggerHolder::getInstance()->getLogger()->getName());
});

// Tracy registered before Monolog is not replaced when the hook is disabled
Toolkit::test(static function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(static function (Compiler $compiler): void {
			$compiler->addExtension('tracy', new TracyExtension());
			$compiler->addExtension('monolog', new MonologExtension());
			$compiler->addConfig(['monolog' => ['hook' => ['fromTracy' => false]]]);
			$compiler->loadConfig(__DIR__ . '/../../fixtures/config.neon');
		})
		->build();

	$container->initialize();

	Assert::type(TracyLogger::class, $container->getByType(ILogger::class));
	Assert::type(TracyLogger::class, Debugger::getLogger());
	Assert::same([NullHandler::class, PsrHandler::class], getHandlers($container));
});

// Tracy registered before Monolog is hooked, it has to be the last test because logger of Tracy is static
Toolkit::test(static function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(static function (Compiler $compiler): void {
			$compiler->addExtension('tracy', new TracyExtension());
			$compiler->addExtension('monolog', new MonologExtension());
			$compiler->loadConfig(__DIR__ . '/../../fixtures/config.neon');
		})
		->build();

	$container->initialize();

	Assert::type(LazyTracyLogger::class, $container->getByType(ILogger::class));
	Assert::same($container->getByType(ILogger::class), Debugger::getLogger());
	Assert::type(TracyLogger::class, $container->getService('tracy.logger'));
	Assert::same([NullHandler::class, PsrHandler::class], getHandlers($container));
});
