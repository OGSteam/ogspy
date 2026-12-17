<?php declare(strict_types=1);

use PHPUnit\Framework\TestCase;

if (!defined('IN_SPYOGAME')) {
    define('IN_SPYOGAME', true);
}
require_once dirname(__DIR__, 2) . '/includes/mod.php';

final class ModManifestTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/ogspy_mod_manifest_' . bin2hex(random_bytes(6));
        mkdir($this->directory);
        file_put_contents($this->directory . '/entry.php', '<?php');
    }

    protected function tearDown(): void
    {
        foreach (['composer.json', 'version.txt', 'entry.php'] as $name) {
            if (is_file($this->directory . '/' . $name)) {
                unlink($this->directory . '/' . $name);
            }
        }
        rmdir($this->directory);
    }

    private function legacyManifest(): void
    {
        $root = basename($this->directory);
        file_put_contents($this->directory . '/version.txt', "Legacy\n1.2.0\nLegacy,Legacy,legacy,$root,entry.php,1,0\n4.0.0\n");
    }

    private function composerManifest(array $override = [], ?string $version = '2.0.0'): void
    {
        $manifest = array_replace([
            'title' => 'Modern',
            'menu' => 'Modern',
            'action' => 'modern',
            'root' => basename($this->directory),
            'link' => 'entry.php',
            'active' => true,
            'admin_only' => false,
            'requires_ogspy' => '4.1.0',
        ], $override);
        $composer = ['name' => 'ogsteam/mod-modern', 'extra' => ['ogspy' => $manifest]];
        if ($version !== null) {
            $composer['version'] = $version;
        }
        file_put_contents($this->directory . '/composer.json', json_encode($composer, JSON_THROW_ON_ERROR));
    }

    public function testComposerManifestNormalizesFlags(): void
    {
        $this->composerManifest();

        $manifest = mod_read_manifest($this->directory);
        self::assertSame('Modern', $manifest['title']);
        self::assertSame('2.0.0', $manifest['version']);
        self::assertSame(1, $manifest['active']);
        self::assertSame(0, $manifest['admin_only']);
    }

    public function testLegacyManifestIsSupportedAlone(): void
    {
        $this->legacyManifest();

        $manifest = mod_read_manifest($this->directory);
        self::assertSame('Legacy', $manifest['title']);
        self::assertSame('1.2.0', $manifest['version']);
    }

    public function testBothManifestFilesAreRejected(): void
    {
        $this->legacyManifest();
        $this->composerManifest();

        self::assertNull(mod_read_manifest($this->directory));
    }

    public function testComposerWithoutOgspyMetadataIsRejected(): void
    {
        file_put_contents($this->directory . '/composer.json', '{"scripts":{"test":"phpunit"}}');

        self::assertNull(mod_read_manifest($this->directory));
    }

    public function testMalformedComposerManifestIsRejected(): void
    {
        $this->composerManifest(['link' => '../entry.php']);

        self::assertNull(mod_read_manifest($this->directory));
    }

    public function testComposerVersionMustBeTopLevelOnly(): void
    {
        $this->composerManifest([], null);
        self::assertNull(mod_read_manifest($this->directory));

        $this->composerManifest(['version' => '2.0.0']);
        self::assertNull(mod_read_manifest($this->directory));
    }

    public function testLegacyManifestKeepsHistoricalOptionalFields(): void
    {
        $root = basename($this->directory);
        file_put_contents($this->directory . '/version.txt', "Legacy\n1.2.0\nLegacy,,legacy,$root,missing.php,1,0\n4.0.0\n");

        $manifest = mod_read_manifest($this->directory);
        self::assertSame('', $manifest['menu']);
        self::assertSame('missing.php', $manifest['link']);
    }

    public function testMissingEntrypointOrMismatchedRootIsRejected(): void
    {
        $this->composerManifest(['link' => 'missing.php']);
        self::assertNull(mod_read_manifest($this->directory));

        $this->composerManifest(['root' => 'other']);
        self::assertNull(mod_read_manifest($this->directory));
    }
}
