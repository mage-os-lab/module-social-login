<?php
declare(strict_types=1);

namespace MageOS\SocialLogin\Test\Unit\Etc;

use Magento\Config\Model\Config\Backend\Encrypted;
use Magento\Config\Model\Config\TypePool;
use PHPUnit\Framework\TestCase;

/**
 * Credentials must have a type in di.xml, otherwise app:config:dump writes them to config.php.
 * The fields are read from system.xml, so a new provider without its types fails here.
 */
class ConfigTypesTest extends TestCase
{
    private const ETC_DIR = __DIR__ . '/../../../etc';

    public function testEveryEncryptedFieldIsSensitive(): void
    {
        $paths = $this->fieldPaths(sprintf('backend_model="%s"', Encrypted::class));

        self::assertContains('mageos_sociallogin/google/client_secret', $paths);
        self::assertSame([], $this->pathsWithoutType($paths, TypePool::TYPE_SENSITIVE));
    }

    public function testEveryClientIdIsEnvironmentSpecific(): void
    {
        $paths = $this->fieldPaths('@id="client_id"');

        self::assertContains('mageos_sociallogin/google/client_id', $paths);
        self::assertSame([], $this->pathsWithoutType($paths, TypePool::TYPE_ENVIRONMENT));
    }

    /**
     * @return list<string>
     */
    private function fieldPaths(string $condition): array
    {
        $paths = [];
        foreach ($this->xpath('adminhtml/system.xml', '//section/group/field[' . $condition . ']') as $field) {
            $group = $field->xpath('..')[0];
            $section = $group->xpath('..')[0];
            $paths[] = $section['id'] . '/' . $group['id'] . '/' . $field['id'];
        }

        return $paths;
    }

    /**
     * @param list<string> $paths
     * @return list<string>
     */
    private function pathsWithoutType(array $paths, string $type): array
    {
        $typePool = new TypePool(
            $this->typePoolArgument(TypePool::TYPE_SENSITIVE),
            $this->typePoolArgument(TypePool::TYPE_ENVIRONMENT)
        );

        return array_values(array_filter(
            $paths,
            static fn (string $path): bool => !$typePool->isPresent($path, $type)
        ));
    }

    /**
     * @return array<string, string>
     */
    private function typePoolArgument(string $name): array
    {
        $items = [];
        $query = sprintf('//type[@name="%s"]/arguments/argument[@name="%s"]/item', TypePool::class, $name);
        foreach ($this->xpath('di.xml', $query) as $item) {
            $items[(string) $item['name']] = (string) $item;
        }

        return $items;
    }

    /**
     * @return list<\SimpleXMLElement>
     */
    private function xpath(string $file, string $query): array
    {
        $xml = simplexml_load_file(self::ETC_DIR . '/' . $file);
        self::assertNotFalse($xml, $file);

        return $xml->xpath($query) ?: [];
    }
}
