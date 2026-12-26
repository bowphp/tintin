<?php

use Tintin\Compiler;
use Tintin\Exception\DirectiveNotAllowException;

class CompileSwitchTest extends \PHPUnit\Framework\TestCase
{
    use CompileClassReflection;

    /**
     * @var Compiler
     */
    private Compiler $compiler;

    public function setUp(): void
    {
        $this->compiler = new Compiler();
    }

    /**
     * A %switch with no %case on its line opens the switch alone.
     */
    public function testCompileSwitch()
    {
        $compile_switch = $this->makeReflectionFor('compileSwitch');

        $this->assertEquals(
            '<?php switch ($role): ?>',
            $compile_switch->invoke($this->compiler, '%switch ($role)')
        );
        $this->assertEquals(
            '<?php switch ($user->role()): ?>',
            $compile_switch->invoke($this->compiler, '%switch($user->role())')
        );
    }

    /**
     * The first %case (or %default) is merged into the switch head, because PHP
     * forbids any output between `switch (...):` and the first case label.
     */
    public function testCompileSwitchMergesFirstCase()
    {
        $compile_switch = $this->makeReflectionFor('compileSwitch');

        $this->assertEquals(
            '<?php switch ($role): case ("admin"): ?>',
            $compile_switch->invoke($this->compiler, '%switch($role) %case("admin")')
        );
        $this->assertEquals(
            '<?php switch ($role): default: ?>',
            $compile_switch->invoke($this->compiler, '%switch($role) %default')
        );
    }

    public function testCompileCase()
    {
        $compile_case = $this->makeReflectionFor('compileCase');

        $this->assertEquals('<?php case (1): ?>', $compile_case->invoke($this->compiler, '%case(1)'));
        $this->assertEquals('<?php case ("admin"): ?>', $compile_case->invoke($this->compiler, '%case ("admin")'));
        $this->assertEquals('<?php case (max(1, 2)): ?>', $compile_case->invoke($this->compiler, '%case(max(1, 2))'));
    }

    public function testCompileDefaultAndEndSwitch()
    {
        $compile_default = $this->makeReflectionFor('compileDefault');
        $compile_endswitch = $this->makeReflectionFor('compileEndSwitch');

        $this->assertEquals('<?php default: ?>', $compile_default->invoke($this->compiler, '%default'));
        $this->assertEquals('<?php endswitch; ?>', $compile_endswitch->invoke($this->compiler, '%endswitch'));
    }

    public function testSwitchCompilersReturnEmptyStringWhenNothingMatches()
    {
        foreach (['compileSwitch', 'compileCase', 'compileDefault', 'compileEndSwitch'] as $method) {
            $this->assertSame('', $this->makeReflectionFor($method)->invoke($this->compiler, '<p>Hello</p>'));
        }

        $this->assertSame('', $this->makeReflectionFor('compileDefault')->invoke($this->compiler, '%defaults'));
        $this->assertSame('', $this->makeReflectionFor('compileEndSwitch')->invoke($this->compiler, '%endswitches'));
    }

    /**
     * A full, indented template compiles to valid PHP and picks the right branch.
     */
    public function testCompileFullSwitch()
    {
        $source = <<<TINTIN
%switch(\$role)
    %case("admin")
        <p>Administrator</p>
        %stop
    %case("editor")
        <p>Editor</p>
        %stop
    %default
        <p>Guest</p>
%endswitch
TINTIN;

        $render = $this->compiler->compile($source);

        $this->assertStringContainsString('<?php switch ($role): case ("admin"): ?>', $render);
        $this->assertStringContainsString('<?php case ("editor"): ?>', $render);
        $this->assertStringContainsString('<?php default: ?>', $render);
        $this->assertStringContainsString('<?php endswitch; ?>', $render);

        $this->assertSame('<p>Administrator</p>', $this->evaluate($render, ['role' => 'admin']));
        $this->assertSame('<p>Editor</p>', $this->evaluate($render, ['role' => 'editor']));
        $this->assertSame('<p>Guest</p>', $this->evaluate($render, ['role' => 'visitor']));
    }

    /**
     * Without %stop, a case falls through to the next one, like in PHP.
     */
    public function testSwitchCaseFallsThroughWithoutStop()
    {
        $source = "%switch(\$n)\n%case(1)\none\n%case(2)\ntwo\n%stop\n%default\nother\n%endswitch";

        $render = $this->compiler->compile($source);

        $this->assertSame('one two', $this->evaluate($render, ['n' => 1]));
        $this->assertSame('two', $this->evaluate($render, ['n' => 2]));
        $this->assertSame('other', $this->evaluate($render, ['n' => 3]));
    }

    /**
     * A switch can start with %default, sit inside a %loop and nest another switch.
     */
    public function testCompileNestedSwitchInsideLoop()
    {
        $source = <<<TINTIN
%loop(\$items as \$item)
    %switch(\$item['type'])
        %case('a')
            %switch(\$item['size'])
                %default
                    A-{{ \$item['size'] }}
            %endswitch
            %stop
        %default
            other
    %endswitch
%endloop
TINTIN;

        $render = $this->compiler->compile($source);

        $items = [
            ['type' => 'a', 'size' => 'xl'],
            ['type' => 'b', 'size' => 's'],
            ['type' => 'a', 'size' => 's'],
        ];

        $this->assertSame('A-xl other A-s', $this->evaluate($render, ['items' => $items]));
    }

    /**
     * The switch head and the first case may span several lines.
     */
    public function testCompileMultilineSwitchHead()
    {
        $source = "%switch(\n    \$status\n)\n\n    %case(\n        'on'\n    )\nOn\n%endswitch";

        $render = $this->compiler->compile($source);

        $this->assertSame('On', $this->evaluate($render, ['status' => 'on']));
        $this->assertSame('', $this->evaluate($render, ['status' => 'off']));
    }

    /**
     * A %case that holds an echo on the same line keeps its own parenthesis.
     */
    public function testInlineCaseWithEchoBody()
    {
        $source = "%switch(\$n)\n%case(1) <b>{{ \$label }}</b>\n%endswitch";

        $render = $this->compiler->compile($source);

        $this->assertSame('<b>One</b>', $this->evaluate($render, ['n' => 1, 'label' => 'One']));
    }

    public function testSwitchDirectivesCannotBeOverridden()
    {
        foreach (['switch', 'case', 'default', 'endswitch'] as $name) {
            try {
                $this->compiler->pushDirective($name, fn () => '');
                $this->fail("The %$name directive should be protected");
            } catch (DirectiveNotAllowException $e) {
                $this->assertStringContainsString($name, $e->getMessage());
            }
        }
    }

    /**
     * Evaluate the compiled template and collapse its whitespace
     *
     * @param string $php
     * @param array $data
     * @return string
     */
    private function evaluate(string $php, array $data): string
    {
        extract($data);
        ob_start();
        eval('?>' . $php);

        return trim(preg_replace('/\s+/', ' ', ob_get_clean()));
    }
}
