<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\View;

use Careminate\View\Engine\PhpEngine;
use Careminate\View\Exception\ViewException;
use Careminate\View\Exception\ViewNotFoundException;
use Careminate\View\HtmlEscaper;
use Careminate\View\ViewFactory;
use Careminate\View\ViewFinder;
use PHPUnit\Framework\TestCase;

final class ViewTest extends TestCase
{
    private string $directory;
    private ViewFactory $factory;
    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/caremi-view-' . bin2hex(random_bytes(12));
        mkdir($this->directory);
        $this->factory = new ViewFactory(new PhpEngine(new ViewFinder($this->directory)));
    }
    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*.php') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->directory);
    }
    private function template(string $name, string $source): void
    {
        file_put_contents($this->directory . '/' . $name . '.php', $source);
    }
    public function testRendering(): void
    {
        $this->template('hello', 'Hello <?= $view->escape($data["name"]) ?>');
        self::assertSame('Hello &lt;World&gt;', $this->factory->render('hello', ['name' => '<World>']));
    }
    public function testSharedData(): void
    {
        $this->template('hello', '<?= $data["name"] ?>');
        $this->factory->share('name', 'shared');
        self::assertSame('local', $this->factory->render('hello', ['name' => 'local']));
        self::assertSame('shared', $this->factory->render('hello'));
    }
    public function testLayout(): void
    {
        $this->template('layout', '<main><?= $view->yieldSection("content") ?></main><?= $view->yieldSection("title") ?>');
        $this->template('page', '<?php $view->extend("layout"); $view->section("title", "Title"); ?>Body');
        self::assertSame('<main>Body</main>Title', $this->factory->render('page'));
    }
    public function testPartial(): void
    {
        $this->template('part', '<?= $data["name"] ?>');
        $this->template('page', '<?= $view->partial("part", ["name"=>"override"]) ?>');
        self::assertSame('override', $this->factory->render('page', ['name' => 'original']));
    }
    public function testMissing(): void
    {
        $this->expectException(ViewNotFoundException::class);
        $this->factory->render('missing');
    }
    public function testTraversal(): void
    {
        $this->expectException(ViewException::class);
        $this->factory->render('../outside');
    }
    public function testRecursion(): void
    {
        $this->template('loop', '<?= $view->partial("loop") ?>');
        $this->expectException(ViewException::class);
        $this->factory->render('loop');
    }
    public function testExceptionCleansBuffer(): void
    {
        $this->template('bad', 'discard<?php throw new RuntimeException("failure"); ?>');
        $level = ob_get_level();
        try {
            $this->factory->render('bad');
            self::fail('Exception expected');
        } catch (\RuntimeException $e) {
            self::assertSame('failure', $e->getMessage());
        }
        self::assertSame($level, ob_get_level());
    }
    public function testEscaping(): void
    {
        self::assertSame('&lt;&amp;&quot;&apos;', HtmlEscaper::escape('<&"\''));
    }
    public function testCsrfField(): void
    {
        $this->template('form', '<?= $view->csrfField($data["token"]) ?>');
        self::assertSame('<input type="hidden" name="_token" value="&quot;">', $this->factory->render('form', ['token' => '"']));
    }
}
