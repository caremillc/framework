<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Development;

use Careminate\Console\CommandRegistry;
use Careminate\Console\ConsoleApplication;
use Careminate\Console\ConsoleServiceProvider;
use Careminate\Console\Input\Input;
use Careminate\Database\Migration\Command\MakeMigrationCommand;
use Careminate\Development\ClassName;
use Careminate\Development\Exception\GenerationException;
use Careminate\Development\Exception\InvalidGenerationInput;
use Careminate\Development\ExclusiveSourceWriter;
use Careminate\Development\GeneratorKind;
use Careminate\Development\GeneratorServiceProvider;
use Careminate\Development\SourceGenerator;
use Careminate\Development\TemplateRepository;
use Careminate\Foundation\Application;
use Careminate\Tests\Fixtures\Console\BufferedOutput;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class GeneratorTest extends TestCase
{
    private string $root;

    private SourceGenerator $generator;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/careminate-generator-'.bin2hex(random_bytes(8));
        if (!mkdir($this->root)) {
            self::fail('Cannot create test workspace.');
        }

        $this->generator = new SourceGenerator(
            new ExclusiveSourceWriter($this->root),
            new TemplateRepository(),
        );
    }

    protected function tearDown(): void
    {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->root, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            if (!$file instanceof SplFileInfo) {
                throw new \RuntimeException('Invalid directory iterator entry.');
            }
            if ($file->isLink() || !$file->isDir()) {
                unlink($file->getPathname());
            } else {
                rmdir($file->getPathname());
            }
        }
        rmdir($this->root);
    }

    public function testAllTemplatesProduceLoadableClasses(): void
    {
        foreach (GeneratorKind::cases() as $kind) {
            $option = match ($kind) {
                GeneratorKind::Model => 'sample_records',
                GeneratorKind::Command => 'sample:run',
                GeneratorKind::Listener => 'App/Events/Milestone057/Sample',
                default => null,
            };
            $relative = $this->generator->generate($kind, 'Milestone057/Sample', $option);
            self::assertSame($kind->directory().'/Milestone057/Sample.php', $relative);
            $path = $this->root.'/'.$relative;
            self::assertFileExists($path);
            require $path;
            self::assertTrue(class_exists($kind->baseNamespace().'\\Milestone057\\Sample', false));
        }
    }

    public function testDryRunDoesNotCreateDirectories(): void
    {
        self::assertSame(
            'app/Http/Controllers/Reports/SalesController.php',
            $this->generator->generate(GeneratorKind::Controller, 'Reports/SalesController', dryRun: true),
        );
        self::assertDirectoryDoesNotExist($this->root.'/app');
    }

    public function testExistingFileIsPreserved(): void
    {
        $relative = $this->generator->generate(GeneratorKind::Event, 'InvoiceCreated');
        $before = file_get_contents($this->root.'/'.$relative);
        try {
            $this->generator->generate(GeneratorKind::Event, 'InvoiceCreated');
            self::fail('An existing file was accepted.');
        } catch (GenerationException $exception) {
            self::assertStringContainsString('conflicting', $exception->getMessage());
        }
        self::assertSame($before, file_get_contents($this->root.'/'.$relative));
    }

    public function testCaseConflictsAreRejected(): void
    {
        $this->generator->generate(GeneratorKind::Event, 'InvoiceCreated');
        $this->expectException(GenerationException::class);
        $this->generator->generate(GeneratorKind::Event, 'Invoicecreated', dryRun: true);
    }

    public function testTraversalIsRejected(): void
    {
        $this->expectException(InvalidGenerationInput::class);
        $this->generator->generate(GeneratorKind::Event, '../Escape');
    }

    public function testReservedClassNameIsRejected(): void
    {
        $this->expectException(InvalidGenerationInput::class);
        ClassName::segments('String');
    }

    public function testMissingModelTableIsRejected(): void
    {
        $this->expectException(InvalidGenerationInput::class);
        $this->generator->generate(GeneratorKind::Model, 'Invoice');
    }

    public function testTableInjectionIsRejected(): void
    {
        $this->expectException(InvalidGenerationInput::class);
        $this->generator->generate(GeneratorKind::Model, 'Invoice', "invoices';");
    }

    public function testWriterRejectsFrameworkDestination(): void
    {
        $this->expectException(GenerationException::class);
        new ExclusiveSourceWriter($this->root)->write('framework/src/Bad.php', 'untrusted');
    }

    public function testLinkDestinationIsRejected(): void
    {
        mkdir($this->root.'/target');
        if (!function_exists('symlink') || !@symlink($this->root.'/target', $this->root.'/app')) {
            self::markTestSkipped('Symbolic links are unavailable.');
        }
        $this->expectException(GenerationException::class);
        $this->generator->generate(GeneratorKind::Event, 'InvoiceCreated');
    }

    public function testCustomTemplate(): void
    {
        $stub = $this->root.'/event.stub';
        file_put_contents($stub, '<?php namespace {{namespace}}; final class {{class}} {}');
        $generator = new SourceGenerator(
            new ExclusiveSourceWriter($this->root),
            new TemplateRepository(['event' => $stub]),
        );
        $relative = $generator->generate(GeneratorKind::Event, 'Custom');
        self::assertSame(
            "<?php namespace App\\Events; final class Custom {}\n",
            file_get_contents($this->root.'/'.$relative),
        );
    }

    public function testTemplateAtSizeLimitIsAccepted(): void
    {
        $stub = $this->root.'/event.stub';
        $template = str_pad('<?php namespace {{namespace}}; final class {{class}} {}', 65536);
        self::assertSame(65536, file_put_contents($stub, $template));

        $generator = new SourceGenerator(
            new ExclusiveSourceWriter($this->root),
            new TemplateRepository(['event' => $stub]),
        );

        $relative = $generator->generate(GeneratorKind::Event, 'Boundary');
        self::assertSame(
            "<?php namespace App\\Events; final class Boundary {}\n",
            file_get_contents($this->root.'/'.$relative),
        );
    }

    public function testOversizedTemplateIsRejectedWithoutCreatingFiles(): void
    {
        $stub = $this->root.'/event.stub';
        $template = str_pad('<?php namespace {{namespace}}; final class {{class}} {}', 65537);
        self::assertSame(65537, file_put_contents($stub, $template));

        $generator = new SourceGenerator(
            new ExclusiveSourceWriter($this->root),
            new TemplateRepository(['event' => $stub]),
        );

        try {
            $generator->generate(GeneratorKind::Event, 'Oversized');
            self::fail('A template larger than the size limit was accepted.');
        } catch (GenerationException $exception) {
            self::assertStringContainsString('exceeds 65536 bytes', $exception->getMessage());
        }

        self::assertDirectoryDoesNotExist($this->root.'/app');
    }

    public function testUtf8BomTemplateIsRejectedWithoutCreatingFiles(): void
    {
        $stub = $this->root.'/event.stub';
        file_put_contents($stub, "\xEF\xBB\xBF".'<?php namespace {{namespace}}; final class {{class}} {}');
        $generator = new SourceGenerator(
            new ExclusiveSourceWriter($this->root),
            new TemplateRepository(['event' => $stub]),
        );

        try {
            $generator->generate(GeneratorKind::Event, 'Custom');
            self::fail('A template with a UTF-8 BOM was accepted.');
        } catch (GenerationException $exception) {
            self::assertStringContainsString('UTF-8 BOM', $exception->getMessage());
        }

        self::assertDirectoryDoesNotExist($this->root.'/app');
    }

    public function testUnresolvedPlaceholderDoesNotWriteFile(): void
    {
        $stub = $this->root.'/event.stub';
        file_put_contents($stub, '<?php namespace {{namespace}}; class {{class}} { {{unknown}} }');
        $generator = new SourceGenerator(
            new ExclusiveSourceWriter($this->root),
            new TemplateRepository(['event' => $stub]),
        );
        try {
            $generator->generate(GeneratorKind::Event, 'Custom');
            self::fail('Invalid template accepted.');
        } catch (GenerationException $exception) {
            self::assertStringContainsString('placeholder', $exception->getMessage());
        }
        self::assertDirectoryDoesNotExist($this->root.'/app');
    }

    public function testConsoleIntegrationAndExitCodes(): void
    {
        $application = new Application($this->root);
        $application->register(ConsoleServiceProvider::class);
        $application->register(GeneratorServiceProvider::class);
        $registry = $application->container()->make(CommandRegistry::class);
        $registry->register(MakeMigrationCommand::class);
        $application->boot();

        foreach (GeneratorKind::cases() as $kind) {
            self::assertTrue($registry->has('make:'.$kind->value));
        }
        self::assertSame(MakeMigrationCommand::class, $registry->definition('make:migration'));

        $console = $application->container()->make(ConsoleApplication::class);
        $output = new BufferedOutput();
        self::assertSame(0, $console->run(new Input('make:model', [], ['help' => true]), $output));
        self::assertStringContainsString('--table', $output->stdout());
        self::assertSame(2, $console->run(new Input('make:model', ['Invoice']), $output));
        self::assertSame(0, $console->run(new Input('make:controller', ['InvoiceController'], ['dry-run' => true]), $output));
        self::assertDirectoryDoesNotExist($this->root.'/app');
        self::assertSame(0, $console->run(new Input('make:controller', ['InvoiceController']), $output));
        self::assertFileExists($this->root.'/app/Http/Controllers/InvoiceController.php');
        self::assertSame(1, $console->run(new Input('make:controller', ['InvoiceController']), $output));
    }
}
