<?php

declare(strict_types=1);

namespace AppFrameworkTests\API\Parameters;

use Application\API\Parameters\APIParameterException;
use Application\API\Parameters\Type\StringParameter;
use Mistralys\AppFrameworkTests\TestClasses\APITestCase;

final class SetDescriptionTest extends APITestCase
{
    private function createParam() : StringParameter
    {
        return new StringParameter('foo', 'Param Label');
    }

    public function test_escapedPercentWithoutArguments() : void
    {
        $this->assertSame('50% off', $this->createParam()->setDescription('50%% off')->getDescription());
    }

    public function test_formattingWithArguments() : void
    {
        $this->assertSame('Value: bar', $this->createParam()->setDescription('Value: %s', 'bar')->getDescription());
    }

    public function test_malformedFormatThrows() : void
    {
        foreach(array('50% off', '100%') as $text)
        {
            try {
                $this->createParam()->setDescription($text);
                $this->fail('Exception expected for: '.$text);
            } catch (APIParameterException $e) {
                $this->assertSame(APIParameterException::ERROR_INVALID_DESCRIPTION_FORMAT, $e->getCode());
                $this->assertStringContainsString('[foo]', $e->getMessage());
                $this->assertStringContainsString($text, $e->getDeveloperInfo());
            }
        }
    }

    public function test_tooFewArgumentsThrows() : void
    {
        $this->expectException(APIParameterException::class);
        $this->expectExceptionCode(APIParameterException::ERROR_INVALID_DESCRIPTION_FORMAT);

        $this->createParam()->setDescription('%s and %s', 'one');
    }

    public function test_appendDescriptionIsLiteral() : void
    {
        $param = $this->createParam()->setDescription('First.')->appendDescription('100% sure %s.');

        $this->assertSame('First. 100% sure %s.', $param->getDescription());
    }

    public function test_appendDescriptionSetsWhenEmpty() : void
    {
        $this->assertSame('50% off', $this->createParam()->appendDescription('50% off')->getDescription());
    }
}
