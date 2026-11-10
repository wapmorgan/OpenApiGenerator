<?php

namespace wapmorgan\OpenApiGenerator\Tests\Integration;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use wapmorgan\OpenApiGenerator\Generator\ClassDescriber;
use wapmorgan\OpenApiGenerator\Integration\Yii2CodeScraper;
use wapmorgan\OpenApiGenerator\Scraper\Endpoint;

class Yii2CodeScraperTest extends TestCase
{
    public function testMarshallerIsIgnoredByDefault(): void
    {
        $scraper = new TestableYii2CodeScraper();
        $endpoint = new Endpoint();

        $scraper->detectMarshaller(TestActionWithMarshaller::class, [], $endpoint);

        $this->assertNull($endpoint->result);
    }

    public function testConfiguredActionMarshallerCanDefineResultSchema(): void
    {
        $scraper = new TestableYii2CodeScraper();
        $scraper->useActionMarshallerAsResult = true;
        $endpoint = new Endpoint();

        $scraper->detectMarshaller(TestActionWithMarshaller::class, [], $endpoint);

        $this->assertSame(TestResponseMarshaller::class, $endpoint->result);
    }

    public function testActionConfigMarshallerOverridesDefault(): void
    {
        $scraper = new TestableYii2CodeScraper();
        $scraper->useActionMarshallerAsResult = true;
        $endpoint = new Endpoint();

        $scraper->detectMarshaller(TestActionWithMarshaller::class, [
            TestActionWithMarshaller::class,
            'run',
            ['marshaller' => ['class' => TestConfiguredResponseMarshaller::class]],
        ], $endpoint);

        $this->assertSame(TestConfiguredResponseMarshaller::class, $endpoint->result);
    }

    public function testConfiguredMarshallerBaseClassUsesPhpDocProperties(): void
    {
        $scraper = new TestableYii2CodeScraper();
        $scraper->useActionMarshallerAsResult = true;
        $scraper->marshallerBaseClass = TestMarshallerBase::class;

        $options = $scraper->getClassDescribingOptions();

        $this->assertFalse($options[TestMarshallerBase::class][ClassDescriber::CLASS_PUBLIC_PROPERTIES]);
        $this->assertArrayHasKey(
            'property',
            $options[TestMarshallerBase::class][ClassDescriber::CLASS_VIRTUAL_PROPERTIES]
        );
    }
}

class TestableYii2CodeScraper extends Yii2CodeScraper
{
    public function detectMarshaller(string $actionClass, array $actionConfig, Endpoint $endpoint): void
    {
        $this->checkForDifferentReturnType(new ReflectionClass($actionClass), $actionConfig, $endpoint);
    }
}

class TestActionWithMarshaller
{
    public string $marshaller = TestResponseMarshaller::class;
}

class TestResponseMarshaller
{
}

class TestConfiguredResponseMarshaller
{
}

class TestMarshallerBase
{
}
