<?php

declare(strict_types=1);

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

/**
 * Loads the application's Symfony configuration.
 */
final class Kernel extends BaseKernel
{
    use MicroKernelTrait;
}
