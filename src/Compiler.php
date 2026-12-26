<?php

namespace Tintin;

use Tintin\Exception\DirectiveNotAllowException;

class Compiler
{
    use Lexique\CompileIf;
    use Lexique\CompileLoop;
    use Lexique\CompileEchos;
    use Lexique\CompileRawPhp;
    use Lexique\CompileComments;
    use Lexique\CompileCustomDirective;
    use Lexique\CompileExtends;
    use Lexique\CompileHelpers;
    use Lexique\CompileVerbatim;
    use Lexique\CompileJson;
    use Lexique\CompileClass;
    use Lexique\CompileMacro;
    use Lexique\CompileSwitch;

    /**
     * The echo tags
     *
     * @var array
     */
    protected $echo_tags = ['{{', '}}'];

    /**
     * The raw echo tags
     *
     * @var array
     */
    protected $raw_echo_tags = ['{{{', '}}}'];

    /**
     * The valid token list
     *
     * @var array
     */
    protected $tokens = [
        'Comments',
        'RawPhp',
        'EchoStack',
        'IfStack',
        'SwitchStack',
        'LoopStack',
        'ExtendsStack',
        'HelpersStack',
        'CustomDirective',
        'Json',
        'Class',
        'Import'
    ];

    /**
     * List of default directive
     *
     * @var array
     */
    private array $directivesProtected = [
        'if',
        'else',
        'elseif',
        'elif',
        'endif',
        'verbatim',
        'endverbatim',
        'env',
        'endenv',
        'raw',
        'endraw',
        'production',
        'endproduction',
        'unlang',
        'endunlang',
        'unless',
        'endunless',
        'auth',
        'endauth',
        'guest',
        'endguest',
        'isset',
        'endisset',
        'extends',
        'inject',
        'include',
        'includeIf',
        'includeWhen',
        'block',
        'endblock',
        'while',
        'endwhile',
        'for',
        'endfor',
        'loop',
        'endloop',
        'stop',
        'jump',
        'json',
        'class',
        'import',
        'hasflash',
        'endhasflash',
        'empty',
        'endempty',
        'method',
        'service',
        'trans',
        'switch',
        'case',
        'default',
        'endswitch',
    ];

    /**
     * The compile result
     *
     * @var string
     */
    protected $result = '';

    /**
     * The expression pattern.
     *
     * Group 2 uses a recursive subpattern so the inner capture stops at the
     * matching `)` instead of greedily eating up to the last `)` on the line.
     * Without this, a single-line directive whose body also contains parens
     * (e.g. `%if ($x) <span>{{ $x }}</span> %endif`, where the echo pass has
     * already rewritten `{{ $x }}` into `<?php echo e($x); ?>`) would have its
     * head extended past the real close-paren, producing broken PHP like
     * `<?php if ($x) <span>...e($x): ?>; ?></span>`.
     *
     * @var string
     */
    protected $condition_pattern = '/(%s\s*\(((?:[^()]|\((?2)\))*)\))\s*/s';

    /**
     * The option expression pattern
     *
     * @var string
     */
    protected $option_condition_pattern = '/(%s\s*(\((.+?)?\))?)+/sm';

    /**
     * The reverse inclusion using for %extends
     *
     * @var array
     */
    protected array $extends_render = [];

    /**
     * The reverse inclusion using for %import
     *
     * @var array
     */
    protected array $imports_render = [];

    /**
     * The %verbatim accumulator
     *
     * @var array
     */
    protected array $verbatim_accumulator = [];

    /**
     * The not official directive accumulator
     *
     * @var array
     */
    protected array $custom_directives_accumulator = [];

    /**
     * Define the vertabim placeholder
     *
     * @var string
     */
    protected string $verbatim_placeholder = "@__tintin_verbatim__{index}__@";

    /**
     * Define the custom directive placeholder
     *
     * @var string
     */
    protected string $custom_directive_placeholder = "@__tintin_custom__{name}__directive__@";

    /**
     * The custom directive collector
     *
     * @var array
     */
    private array $directives = [];

    /**
     * Launch the compilation
     *
     * @param string $data
     * @return string
     */
    public function compile(string $data): string
    {
        $data = $this->compileCustomDirective($data);
        $data = $this->compileVerbatim($data);
        $data = $this->compileComments($data);
        $data = $this->collapseMultilineDirectives($data);
        $data = $this->joinSwitchWithFirstCase($data);
        $this->scanLoopEmpty($data);

        $data = preg_split('/\n|\r\n/', $data);

        foreach ($data as $value) {
            if (strlen($value) === 0) {
                $this->result .= "\n";
                continue;
            }
            $value = $this->compileToken($value);
            $this->result .= strlen($value) == 0 || $value == ' ' ? $value . " " : $value . "\n";
        }

        // Apply the verbatim
        $this->applyAccumulatorContent();
        $result = $this->applyImportTemplate();

        return $result;
    }

    /**
     * Compile All define token
     *
     * @param string $value
     * @return string
     */
    private function compileToken(string $value): string
    {
        foreach ($this->tokens as $token) {
            if (in_array($token, ["CustomDirective", "Verbatim"])) {
                continue;
            }

            $out = $this->{'compile' . $token}($value);

            if (in_array($token, ['Import']) && strlen($out) == 0) {
                return "";
            }

            if (strlen($out) !== 0) {
                $value = $out;
            }
        }

        return $value;
    }

    /**
     * Collapse newlines inside %directive(...) parens so multi-line directive
     * heads survive the per-line compile pass below.
     */
    private function collapseMultilineDirectives(string $data): string
    {
        return preg_replace_callback(
            '/(%[a-zA-Z_]\w*\s*)(\((?:[^()]|(?2))*\))/s',
            fn ($m) => $m[1] . preg_replace('/\s*\r?\n\s*/', ' ', $m[2]),
            $data
        );
    }

    /**
     * Apply the importation template
     *
     * @return string
     */
    private function applyImportTemplate(): string
    {
        $result = implode("\n", $this->imports_render) . $this->result;
        $result = $result . "\n" . implode("\n", $this->extends_render);

        $this->result = '';

        $this->imports_render = [];
        $this->extends_render = [];

        return $result;
    }

    /**
     * Apply accumulator content
     *
     * @return void
     */
    private function applyAccumulatorContent(): void
    {
        foreach ($this->verbatim_accumulator as $index => $verbatim) {
            $placeholder = $this->generateVerbatimPlaceholder($index + 1);
            $this->result = str_replace($placeholder, $verbatim, $this->result);
        }

        foreach ($this->custom_directives_accumulator as $name => $value) {
            $placeholder = $this->generateCustomDirectivePlaceholder($name);
            $this->result = str_replace($placeholder, $value, $this->result);
        }

        $this->verbatim_accumulator = [];
        $this->custom_directives_accumulator = [];
    }

    /**
     * Generate the verbatim placeholder
     *
     * @param integer $index
     * @return string
     */
    private function generateVerbatimPlaceholder(int $index): string
    {
        return str_replace("{index}", $index, $this->verbatim_placeholder);
    }

    /**
     * Generate the custom directive placeholder
     *
     * @param integer $index
     * @return string
     */
    private function generateCustomDirectivePlaceholder(string $name): string
    {
        return str_replace("{name}", $name, $this->custom_directive_placeholder);
    }

    /**
     * Push more directive in template system
     *
     * @param string $name
     * @param callable $handler
     * @param boolean $broken
     * @return void
     * @throws DirectiveNotAllowException
     */
    public function pushDirective(string $name, callable $handler, bool $broken = false)
    {
        if (in_array($name, $this->directivesProtected)) {
            throw new DirectiveNotAllowException('The ' . $name . ' directive is not allow.');
        }

        $this->directives[$name] = compact('handler', 'broken');
    }

    /**
     * Execute custom directory
     *
     * @param string $name
     * @param array $params
     * @return mixed
     * @throws DirectiveNotAllowException
     */
    public function _____executeCustomDirectory(string $name, ...$params): mixed
    {
        if (!isset($this->directives[$name])) {
            throw new DirectiveNotAllowException("The %$name is not found");
        }

        $directive = $this->directives[$name];

        return call_user_func_array($directive['handler'], $params);
    }
}
