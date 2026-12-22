<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Deployment;

use Careminate\Deployment\Check\PrivatePermissionsCheck;
use Careminate\Deployment\Check\PublicDirectoryCheck;
use PHPUnit\Framework\TestCase;

final class FilesystemHardeningTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'caremi-'.bin2hex(random_bytes(8));
        if (!mkdir($this->root, 0700) || !mkdir($this->root.'/public', 0700)
            || file_put_contents($this->root.'/public/index.php', '<?php') === false) {
            throw new \RuntimeException('Cannot create fixture.');
        }
        if (PHP_OS_FAMILY !== 'Windows') {
            chmod($this->root.'/public/index.php', 0600);
        }
    }

    protected function tearDown(): void
    {
        foreach (new \FilesystemIterator($this->root.'/public', \FilesystemIterator::SKIP_DOTS) as $file) {
            if (!$file instanceof \SplFileInfo) {
                throw new \RuntimeException('Unexpected filesystem iterator value.');
            }

            if ($file->isDir()) {
                rmdir($file->getPathname());
            } else {
                unlink($file->getPathname());
            }
        }
        rmdir($this->root.'/public');
        rmdir($this->root);
    }

    public function testPublicDirectoryWithFrontController(): void
    {
        self::assertTrue((new PublicDirectoryCheck($this->root))->check());
    }

    public function testPublicEnvironmentFileRejected(): void
    {
        file_put_contents($this->root.'/public/.env', 'EXAMPLE=fixture');
        self::assertFalse((new PublicDirectoryCheck($this->root))->check());
    }

    public function testExtraPhpFileRejected(): void
    {
        file_put_contents($this->root.'/public/extra.PHP', '<?php');
        self::assertFalse((new PublicDirectoryCheck($this->root))->check());
    }

    public function testPublicStorageDirectoryRejected(): void
    {
        mkdir($this->root.'/public/storage');
        self::assertFalse((new PublicDirectoryCheck($this->root))->check());
    }

    public function testPermissionPolicy(): void
    {
        self::assertTrue(PrivatePermissionsCheck::directoryModeAllowed(0750));
        self::assertTrue(PrivatePermissionsCheck::directoryModeAllowed(0770));
        self::assertFalse(PrivatePermissionsCheck::directoryModeAllowed(0755));
        self::assertTrue(PrivatePermissionsCheck::secretModeAllowed(0600));
        self::assertTrue(PrivatePermissionsCheck::secretModeAllowed(0640));
        self::assertFalse(PrivatePermissionsCheck::secretModeAllowed(0644));
        self::assertFalse(PrivatePermissionsCheck::secretModeAllowed(0660));
    }

    public function testPublicDirectoryCannotBePrivateStorage(): void
    {
        self::assertFalse((new PrivatePermissionsCheck($this->root, [$this->root.'/public']))->check());
    }
}
