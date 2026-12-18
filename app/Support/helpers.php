<?php

declare(strict_types=1);

use App\Support\Template;

if (! function_exists('template')) {
    function template(): Template
    {
        return resolve(Template::class);
    }
}
