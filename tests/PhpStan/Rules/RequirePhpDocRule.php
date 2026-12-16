<?php

declare(strict_types=1);

namespace App\Tests\PhpStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Trait_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * PHPStan rule that requires PHPDoc comments.
 *
 * @implements Rule<Node>
 */
final class RequirePhpDocRule implements Rule
{
    /**
     * Returns the node type that this rule applies to.
     *
     * @return class-string<Node>
     */
    public function getNodeType(): string
    {
        return Node::class;
    }

    /**
     * Reports missing PHPDoc on the given node.
     *
     * @param Node  $node
     * @param Scope $scope
     *
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (
            $node instanceof Class_
            || $node instanceof Interface_
            || $node instanceof Trait_
            || $node instanceof Property
            || $node instanceof ClassMethod
        ) {
            if ($node instanceof ClassMethod && $node->name->toString() === '__toString') {
                return [];
            }

            if ($node->getDocComment() === null) {
                return [
                    RuleErrorBuilder::message(
                        $this->describeNode($node) . ' "' . $this->resolveName($node) . '" is missing PHPDoc.',
                    )
                        ->identifier('requirePhpDoc')
                        ->build(),
                ];
            }
        }

        return [];
    }

    /**
     * Returns a readable label for the node type, such as Class, Interface, or Method.
     *
     * @param Node $node
     *
     * @return string
     */
    private function describeNode(Node $node): string
    {
        return match (true) {
            $node instanceof Class_ => 'Class',
            $node instanceof Interface_ => 'Interface',
            $node instanceof Trait_ => 'Trait',
            $node instanceof Property => 'Property',
            $node instanceof ClassMethod => 'Method',
            default => 'Element',
        };
    }

    /**
     * Returns the name of the class, method, or other declaration.
     *
     * @param Node $node
     *
     * @return string
     */
    private function resolveName(Node $node): string
    {
        if ($node instanceof Class_ || $node instanceof Interface_ || $node instanceof Trait_) {
            if ($node->name === null) {
                return 'anonymous';
            }

            return $node->name->toString();
        }

        if ($node instanceof Property) {
            $names = [];

            foreach ($node->props as $p) {
                $names[] = $p->name->toString();
            }

            return implode(', ', $names);
        }

        if ($node instanceof ClassMethod) {
            return $node->name->toString();
        }

        return 'unknown';
    }
}
