<?php

declare(strict_types=1);

namespace RinyVT\FluidLsp\Tests\Unit\ViewHelper;

use Composer\Autoload\ClassLoader;
use PHPUnit\Framework\TestCase;
use RinyVT\FluidLsp\ViewHelper\ViewHelperRegistry;
use TYPO3Fluid\Fluid\Core\Component\AbstractComponentCollection;
use TYPO3Fluid\Fluid\Core\ViewHelper\ViewHelperResolver;
use TYPO3Fluid\Fluid\View\TemplatePaths;

final class ViewHelperRegistryTest extends TestCase
{
    public function testReadsNamespacesDeclaredInTemplate(): void
    {
        $template = <<<'HTML'
            {namespace my=Vendor\My\ViewHelpers}
            <html xmlns:f="http://typo3.org/ns/TYPO3/CMS/Fluid/ViewHelpers"
                  xmlns="http://www.w3.org/1999/xhtml"
                  data-namespace-typo3-fluid="true">
            HTML;

        self::assertSame(
            ['f' => 'TYPO3\CMS\Fluid\ViewHelpers', 'my' => 'Vendor\My\ViewHelpers'],
            ViewHelperRegistry::declaredNamespaces($template),
        );
    }

    public function testListsComponentsOfCollections(): void
    {
        $collection = new class () extends AbstractComponentCollection {
            public function getTemplatePaths(): TemplatePaths
            {
                $templatePaths = new TemplatePaths();
                $templatePaths->setTemplateRootPaths([dirname(__DIR__, 2) . '/Fixtures/my_ext/Resources/Private/Components/']);

                return $templatePaths;
            }
        };
        $resolver = new ViewHelperResolver();
        $resolver->addNamespace('my', $collection);
        $registry = new ViewHelperRegistry(ClassLoader::getRegisteredLoaders()[dirname(__DIR__, 3) . '/vendor'], $resolver);

        $component = $registry->all($registry->namespacesFor(''))['my:card'] ?? '';
        self::assertSame(['title', 'size'], array_keys($registry->argumentsOf($component)));
        self::assertSame('', ViewHelperRegistry::descriptionOf($component));
        self::assertStringEndsWith('/Components/Card/Card.html', (string)$registry->componentTemplateOf($component));
    }
}
