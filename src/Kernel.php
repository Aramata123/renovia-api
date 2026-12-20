<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public function boot(): void
    {
        // MySQL DATETIME has no timezone: use the same reference on Windows and workers.
        date_default_timezone_set('UTC');
        parent::boot();
    }
}
