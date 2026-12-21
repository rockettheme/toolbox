<?php

use PHPUnit\Framework\TestCase;
use RocketTheme\Toolbox\File\MarkdownFile;
use RocketTheme\Toolbox\File\YamlFile;

/**
 * The PECL YAML extension (YAML 1.1) reads plain `y`, `n`, `yes`, `no`, `on` and `off` keys as booleans,
 * so `y: 20` came back as `1: 20` and was saved that way. A document with such a key is parsed by Symfony.
 * The decode tests need the extension; the key check runs everywhere.
 */
class YamlFileTest extends TestCase
{
    /** @var string */
    private $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/toolbox-yaml-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir . '/*') ?: []);
        rmdir($this->dir);
    }

    /**
     * @dataProvider booleanLikeKeys
     */
    public function testHasBooleanLikeKey(string $yaml, bool $expected): void
    {
        self::assertSame($expected, YamlFile::hasBooleanLikeKey($yaml));
    }

    public static function booleanLikeKeys(): array
    {
        return [
            'top-level y' => ["y: 1\n", true],
            'nested n' => ["point:\n  x: 10\n  n: 30\n", true],
            'list item key' => ["- on: 1\n", true],
            'flow mapping' => ["point: {x: 1, y: 2}\n", true],
            'yes key' => ["YES: 'Yes'\n", true],
            'off key' => ["off: true\n", true],
            'value no' => ["option: no\n", false],
            'longer key' => ["yaml: 1\nnone: 2\nonly: 3\n", false],
            'quoted key' => ["'y': 1\n\"n\": 2\n", false],
            'inside value' => ["title: 'a, y: b'\n", true],
            'plain text' => ["title: Hello\n", false],
        ];
    }

    public function testBooleanLikeKeysStayStrings(): void
    {
        $this->requireExtension();

        $file = YamlFile::instance($this->dir . '/point.yaml');
        $file->save(['point' => ['x' => 10, 'y' => 20, 'n' => 30]]);
        $file->free();

        $content = YamlFile::instance($this->dir . '/point.yaml')->content();
        self::assertSame(['x' => 10, 'y' => 20, 'n' => 30], $content['point']);

        file_put_contents($this->dir . '/raw.yaml', "point:\n  x: 10\n  y: 20\n  n: 30\n");
        self::assertSame(['x' => 10, 'y' => 20, 'n' => 30], YamlFile::instance($this->dir . '/raw.yaml')->content()['point']);
    }

    public function testValuesStillUseTheExtension(): void
    {
        $this->requireExtension();

        file_put_contents($this->dir . '/values.yaml', "option: no\n");
        self::assertFalse(YamlFile::instance($this->dir . '/values.yaml')->content()['option']);
    }

    public function testMarkdownFrontmatterKeepsBooleanLikeKeys(): void
    {
        $this->requireExtension();

        file_put_contents($this->dir . '/page.md', "---\ntitle: Keys\npoint:\n  x: 10\n  y: 20\n---\n\nBody\n");
        $file = MarkdownFile::instance($this->dir . '/page.md');
        $file->settings(['native' => true]);

        self::assertSame(['x' => 10, 'y' => 20], $file->header()['point']);
    }

    private function requireExtension(): void
    {
        if (!function_exists('yaml_parse')) {
            self::markTestSkipped('The yaml extension is not loaded.');
        }
    }
}
