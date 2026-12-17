<?php

declare(strict_types=1);

use PhpCsFixer\Fixer\ArrayNotation\ArraySyntaxFixer;
use PhpCsFixer\Fixer\ArrayNotation\NoMultilineWhitespaceAroundDoubleArrowFixer;
use PhpCsFixer\Fixer\ArrayNotation\NormalizeIndexBraceFixer;
use PhpCsFixer\Fixer\ArrayNotation\NoTrailingCommaInSinglelineArrayFixer;
use PhpCsFixer\Fixer\ArrayNotation\NoWhitespaceBeforeCommaInArrayFixer;
use PhpCsFixer\Fixer\ArrayNotation\TrimArraySpacesFixer;
use PhpCsFixer\Fixer\ArrayNotation\WhitespaceAfterCommaInArrayFixer;
use PhpCsFixer\Fixer\ClassNotation\ClassDefinitionFixer;
use PhpCsFixer\Fixer\ClassNotation\OrderedClassElementsFixer;
use PhpCsFixer\Fixer\ControlStructure\ControlStructureBracesFixer;
use PhpCsFixer\Fixer\ControlStructure\ControlStructureContinuationPositionFixer;
use PhpCsFixer\Fixer\ControlStructure\ElseifFixer;
use PhpCsFixer\Fixer\FunctionNotation\MethodArgumentSpaceFixer;
use PhpCsFixer\Fixer\Import\NoUnusedImportsFixer;
use PhpCsFixer\Fixer\Import\OrderedImportsFixer;
use PhpCsFixer\Fixer\Import\SingleLineAfterImportsFixer;
use PhpCsFixer\Fixer\Operator\NotOperatorWithSuccessorSpaceFixer;
use PhpCsFixer\Fixer\Phpdoc\NoSuperfluousPhpdocTagsFixer;
use PhpCsFixer\Fixer\Phpdoc\PhpdocAlignFixer;
use PhpCsFixer\Fixer\Phpdoc\PhpdocAnnotationWithoutDotFixer;
use PhpCsFixer\Fixer\Phpdoc\PhpdocIndentFixer;
use PhpCsFixer\Fixer\Phpdoc\PhpdocLineSpanFixer;
use PhpCsFixer\Fixer\Phpdoc\PhpdocNoAliasTagFixer;
use PhpCsFixer\Fixer\Phpdoc\PhpdocOrderFixer;
use PhpCsFixer\Fixer\Phpdoc\PhpdocScalarFixer;
use PhpCsFixer\Fixer\Phpdoc\PhpdocSeparationFixer;
use PhpCsFixer\Fixer\Phpdoc\PhpdocTrimFixer;
use PhpCsFixer\Fixer\PhpTag\BlankLineAfterOpeningTagFixer;
use PhpCsFixer\Fixer\PhpTag\FullOpeningTagFixer;
use PhpCsFixer\Fixer\PhpTag\LinebreakAfterOpeningTagFixer;
use PhpCsFixer\Fixer\PhpTag\NoClosingTagFixer;
use PhpCsFixer\Fixer\Strict\DeclareStrictTypesFixer;
use PhpCsFixer\Fixer\Strict\StrictComparisonFixer;
use PhpCsFixer\Fixer\Strict\StrictParamFixer;
use PhpCsFixer\Fixer\Whitespace\BlankLineBeforeStatementFixer;
use PhpCsFixer\Fixer\Whitespace\BlankLineBetweenImportGroupsFixer;
use PhpCsFixer\Fixer\Whitespace\IndentationTypeFixer;
use PhpCsFixer\Fixer\Whitespace\NoExtraBlankLinesFixer;
use PhpCsFixer\Fixer\Whitespace\NoSpacesAroundOffsetFixer;
use PhpCsFixer\Fixer\Whitespace\NoTrailingWhitespaceFixer;
use PhpCsFixer\Fixer\Whitespace\SingleBlankLineAtEofFixer;
use PhpCsFixer\Fixer\Whitespace\StatementIndentationFixer;
use Symplify\CodingStandard\Fixer\ArrayNotation\ArrayListItemNewlineFixer;
use Symplify\CodingStandard\Fixer\ArrayNotation\ArrayOpenerAndCloserNewlineFixer;
use Symplify\CodingStandard\Fixer\ArrayNotation\StandaloneLineInMultilineArrayFixer;
use Symplify\CodingStandard\Fixer\LineLength\LineLengthFixer;
use Symplify\CodingStandard\Fixer\Spacing\MethodChainingNewlineFixer;
use Symplify\CodingStandard\Fixer\Spacing\SpaceAfterCommaHereNowDocFixer;
use Symplify\CodingStandard\Fixer\Spacing\StandaloneLinePromotedPropertyFixer;
use Symplify\CodingStandard\Fixer\Strict\BlankLineAfterStrictTypesFixer;
use Symplify\EasyCodingStandard\Config\ECSConfig;

return ECSConfig::configure()
    ->withoutParallel()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
        __DIR__ . '/config',
        __DIR__ . '/public',
    ])

    ->withPreparedSets(cleanCode: true, common: true, psr12: true)

    ->withRules([
        // PhpCsFixer
        BlankLineAfterOpeningTagFixer::class,
        FullOpeningTagFixer::class,
        LinebreakAfterOpeningTagFixer::class,
        NoClosingTagFixer::class,
        PhpdocIndentFixer::class,
        PhpdocAlignFixer::class,
        PhpdocScalarFixer::class,
        PhpdocSeparationFixer::class,
        PhpdocNoAliasTagFixer::class,
        PhpdocOrderFixer::class,
        PhpdocTrimFixer::class,
        NoSuperfluousPhpdocTagsFixer::class,
        ElseifFixer::class,
        ControlStructureBracesFixer::class,
        ControlStructureContinuationPositionFixer::class,
        StatementIndentationFixer::class,
        BlankLineBetweenImportGroupsFixer::class,
        BlankLineBeforeStatementFixer::class,
        NoExtraBlankLinesFixer::class,
        NoSpacesAroundOffsetFixer::class,
        NoTrailingWhitespaceFixer::class,
        SingleBlankLineAtEofFixer::class,
        IndentationTypeFixer::class,
        DeclareStrictTypesFixer::class,
        StrictComparisonFixer::class,
        StrictParamFixer::class,
        NoUnusedImportsFixer::class,
        SingleLineAfterImportsFixer::class,
        OrderedClassElementsFixer::class,

        // Symplify fixers
        SpaceAfterCommaHereNowDocFixer::class,
        ArrayListItemNewlineFixer::class,
        ArrayOpenerAndCloserNewlineFixer::class,
        StandaloneLineInMultilineArrayFixer::class,
        BlankLineAfterStrictTypesFixer::class,

        ArraySyntaxFixer::class,
        TrimArraySpacesFixer::class,
        WhitespaceAfterCommaInArrayFixer::class,
        NoWhitespaceBeforeCommaInArrayFixer::class,
        NoTrailingCommaInSinglelineArrayFixer::class,
        NoMultilineWhitespaceAroundDoubleArrowFixer::class,
        NormalizeIndexBraceFixer::class,
        LineLengthFixer::class,
    ])

    ->withConfiguredRule(PhpdocAlignFixer::class, [
        'align' => 'vertical',
    ])
    ->withConfiguredRule(PhpdocSeparationFixer::class, [
        'groups' => [['Doctrine\ORM\Mapping\Column', 'ORM\Column']],
    ])
    ->withConfiguredRule(MethodArgumentSpaceFixer::class, [
        // Keep method calls with multiline arguments fully multiline.
        'on_multiline' => 'ensure_fully_multiline',
    ])
    ->withConfiguredRule(OrderedImportsFixer::class, [
        'imports_order' => ['class', 'function', 'const'],
    ])
    ->withConfiguredRule(ArraySyntaxFixer::class, [
        'syntax' => 'short',
    ])
    ->withConfiguredRule(LineLengthFixer::class, [
        'break_long_lines' => true,
        'inline_short_lines' => false,
        'line_length' => 120,
    ])
    ->withConfiguredRule(OrderedClassElementsFixer::class, [
        'order' => [
            'use_trait',
            'constant_public',
            'constant_protected',
            'constant_private',
            'property_public',
            'property_protected',
            'property_private',
            'construct',
            'method_abstract',
            'method_public',
            'method_protected',
            'method_private',
            'magic',
        ],
        'sort_algorithm' => 'none',
    ])
    ->withSkip([
        __DIR__ . '/config/reference.php',
        PhpdocLineSpanFixer::class => null,
        NoSuperfluousPhpdocTagsFixer::class => null,
        MethodChainingNewlineFixer::class => null,
        NotOperatorWithSuccessorSpaceFixer::class => null,
        StandaloneLinePromotedPropertyFixer::class => null,
        PhpdocAnnotationWithoutDotFixer::class,
        OrderedClassElementsFixer::class => ['*/Enum/*'],
        ClassDefinitionFixer::class => ['*/tests/PhpUnit/*'],
    ])
    ;
