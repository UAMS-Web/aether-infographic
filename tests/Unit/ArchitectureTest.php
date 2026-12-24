<?php

declare(strict_types=1);

use UAMSWeb\Aether\Infographic\ApDate;
use UAMSWeb\Aether\Infographic\BarScale;
use UAMSWeb\Aether\Infographic\BlockFieldset;
use UAMSWeb\Aether\Infographic\InlineHtml;
use UAMSWeb\Aether\Infographic\Limits;
use UAMSWeb\Aether\Infographic\Normalizer;
use UAMSWeb\Aether\Infographic\NumberFormat;
use UAMSWeb\Aether\Infographic\Renderer;
use UAMSWeb\Aether\Infographic\Sort;
use UAMSWeb\Aether\Infographic\Tests\Fixtures\ArchViolation;
use UAMSWeb\Aether\Infographic\Tests\Fixtures\FrameworkCall;
use UAMSWeb\Aether\Infographic\Unit;

/**
 * The add-on's code ships no debugging or process-ending call.
 *
 * `arch()` is static and reads direct references only: a class name built in a
 * string or reached by dynamic dispatch is not seen, and a passing rule says
 * nothing about behavior. A rule to keep `src/` out of the host site's `App\`
 * namespace is not here: the matcher did not report a reference to a class in
 * that namespace in this package, so such a rule could not fail.
 *
 * @command  vendor/bin/pest tests/Unit/ArchitectureTest.php
 */
arch('the add-on ships no debugging or process-ending call')
    ->expect('UAMSWeb\Aether\Infographic')
    ->not->toUse(['dd', 'dump', 'var_dump', 'print_r', 'ray', 'die', 'exit', 'eval'])
    ->ignoring('UAMSWeb\Aether\Infographic\Tests');

// Control for the call rule: the matcher sees a debugging call where one is made
arch('the call check sees a debugging call where one is made')
    ->expect(ArchViolation::class)
    ->toUse('var_dump');

/**
 * The framework a pure formatter must not reach: Laravel, Statamic, Carbon and
 * the global helpers Laravel defines.
 *
 * @return list<string> Namespaces and function names.
 */
function frameworkReferences(): array
{
    return ['Illuminate', 'Statamic', 'Carbon', 'app', 'config', 'collect', 'now', 'today', 'trans', '__', 'data_get', 'value', 'optional', 'rescue', 'tap', 'str', 'cache', 'logger'];
}

arch('the formatters call no framework class or helper')
    ->expect([NumberFormat::class, ApDate::class, BarScale::class, Unit::class])
    ->not->toUse(frameworkReferences());

arch('the model, normalizer, renderer and block fieldset call no framework class or helper')
    ->expect(['UAMSWeb\\Aether\\Infographic\\Model', Normalizer::class, Renderer::class, InlineHtml::class, Sort::class, BlockFieldset::class])
    ->not->toUse(frameworkReferences());

// Limits reads the config for the limits, and nothing else of the framework
arch('the limits read config and call no other framework class or helper')
    ->expect(Limits::class)
    ->not->toUse(array_values(array_diff(frameworkReferences(), ['config'])));

// Controls for the formatter rule: the matcher sees a framework class and a helper where they are used
arch('the framework check sees a framework class where one is used')
    ->expect(FrameworkCall::class)
    ->toUse('Illuminate');

arch('the framework check sees a helper where one is called')
    ->expect(FrameworkCall::class)
    ->toUse('config');
