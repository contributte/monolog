<?php declare(strict_types = 1);

use Contributte\Monolog\Exception\Logic\InvalidStateException;
use Contributte\Monolog\LoggerHolder;
use Contributte\Tester\Toolkit;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Nette\DI\Container;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';

// Logger is not set
Toolkit::test(static function (): void {
	Assert::exception(
		static fn () => LoggerHolder::getInstance(),
		InvalidStateException::class,
		sprintf('Call %1$s::setLogger to use %1$s::getInstance', LoggerHolder::class)
	);
});

// Logger of the last set container is used
Toolkit::test(static function (): void {
	foreach (['first', 'second'] as $name) {
		$container = new Container();
		$container->addService('logger', new Logger($name));

		LoggerHolder::setLogger('logger', $container);

		/** @var Logger $logger */
		$logger = LoggerHolder::getInstance()->getLogger();
		Assert::same($name, $logger->getName());
		Assert::same(LoggerHolder::getInstance(), LoggerHolder::getInstance());
	}
});

// Another logger of the same container, instance obtained before keeps its logger
Toolkit::test(static function (): void {
	$container = new Container();
	$container->addService('app', new Logger('app'));
	$container->addService('mailer', new Logger('mailer'));

	LoggerHolder::setLogger('app', $container);
	$app = LoggerHolder::getInstance();
	LoggerHolder::setLogger('mailer', $container);

	Assert::same('app', $app->getLogger()->getName());
	Assert::same('mailer', LoggerHolder::getInstance()->getLogger()->getName());
});

// Caller is added to records and the original logger is not changed
Toolkit::test(static function (): void {
	$handler = new TestHandler();
	$logger = new Logger('app', [$handler]);
	$container = new Container();
	$container->addService('app', $logger);

	LoggerHolder::setLogger('app', $container);
	LoggerHolder::getInstance()->getLogger()->info('Mail sent');
	$logger->info('Mail received');

	Assert::same(['calledBy' => __FILE__], $handler->getRecords()[0]['extra']);
	Assert::same([], $handler->getRecords()[1]['extra']);
});
