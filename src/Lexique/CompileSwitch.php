<?php

namespace Tintin\Lexique;

trait CompileSwitch
{
    /**
     * Compile the switch directive stack
     *
     * %switch runs before %case so that it can absorb the first case label.
     *
     * @param string $expression
     * @return string
     */
    protected function compileSwitchStack(string $expression): string
    {
        foreach (['Switch', 'Case', 'Default', 'EndSwitch'] as $token) {
            $out = $this->{'compile' . $token}($expression);

            if (strlen($out) !== 0) {
                $expression = $out;
            }
        }

        return $expression;
    }

    /**
     * Move the first %case / %default of each %switch onto the switch line.
     *
     * PHP refuses any output, even indentation, between `switch (...):` and the
     * first case label. Joining them lets compileSwitch emit both in one tag.
     *
     * @param string $data
     * @return string
     */
    protected function joinSwitchWithFirstCase(string $data): string
    {
        return preg_replace(
            '/(%switch\s*(\((?:[^()]|(?2))*\)))\s*(?=%case\b|%default\b)/s',
            '$1 ',
            $data
        );
    }

    /**
     * Compile the %switch directive
     *
     * Groups: 1 = switch subject, 3 = first case value, 4 = first %default.
     *
     * @param string $expression
     * @return string
     */
    protected function compileSwitch(string $expression): string
    {
        $regex = '/%switch\s*\(((?:[^()]|\((?1)\))*)\)'
            . '(?:\s*(?:%case\s*(\(((?:[^()]|\((?3)\))*)\))|(%default\b)))?/s';

        $output = preg_replace_callback($regex, function ($match) {
            $head = "<?php switch ({$match[1]}):";

            if (($match[4] ?? '') !== '') {
                return "$head default: ?>";
            }

            if (($match[2] ?? '') !== '') {
                return "$head case ({$match[3]}): ?>";
            }

            return "$head ?>";
        }, $expression);

        return $output == $expression ? '' : $output;
    }

    /**
     * Compile the %case directive
     *
     * @param string $expression
     * @return string
     */
    protected function compileCase(string $expression): string
    {
        $output = preg_replace_callback('/%case\s*\(((?:[^()]|\((?1)\))*)\)/s', function ($match) {
            return "<?php case ({$match[1]}): ?>";
        }, $expression);

        return $output == $expression ? '' : $output;
    }

    /**
     * Compile the %default directive
     *
     * @param string $expression
     * @return string
     */
    protected function compileDefault(string $expression): string
    {
        $output = preg_replace('/%default\b/', '<?php default: ?>', $expression);

        return $output == $expression ? '' : $output;
    }

    /**
     * Compile the %endswitch directive
     *
     * @param string $expression
     * @return string
     */
    protected function compileEndSwitch(string $expression): string
    {
        $output = preg_replace('/%endswitch\b/', '<?php endswitch; ?>', $expression);

        return $output == $expression ? '' : $output;
    }
}
