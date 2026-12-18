<?php

declare(strict_types=1);

namespace AppFrameworkTests\ErrorDetails;

use Application\ErrorDetails\ExceptionRenderer;
use AppFrameworkTestClasses\ApplicationTestCase;
use LogicException;
use RuntimeException;

/**
 * Unit tests for {@see ExceptionRenderer::describeChain()}.
 */
final class ExceptionRendererTest extends ApplicationTestCase
{
    public function test_threeLevelChain() : void
    {
        $inner = new LogicException('Inner message', 3);
        $middle = new RuntimeException('Middle message', 2, $inner);
        $outer = new RuntimeException('Outer message', 1, $middle);

        $lines = explode("\n", ExceptionRenderer::describeChain($outer));

        $this->assertSame(
            array(
                'RuntimeException (code 1): Outer message',
                'RuntimeException (code 2): Middle message',
                'LogicException (code 3): Inner message',
            ),
            $lines
        );
    }

    public function test_singleException() : void
    {
        $result = ExceptionRenderer::describeChain(new RuntimeException('Only one', 7));

        $this->assertSame('RuntimeException (code 7): Only one', $result);
        $this->assertStringNotContainsString("\n", $result);
    }
}
