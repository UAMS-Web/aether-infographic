<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Aether Infographic configuration
|--------------------------------------------------------------------------
|
| Statamic merges this file into the application's config under the add-on's
| handle, so `config('aether-infographic.limits.tiles')` reads it. The host
| publishes it to its own `config/` directory with:
|
|     php artisan vendor:publish --tag=aether-infographic-config
|
| The limits bound what one Infographic block holds.
|
*/

return [

    'limits' => [

        // The most stat tiles one block shows, as a whole number of 1 or more.
        'tiles' => 8,

        // The most bar charts one block shows, as a whole number of 1 or more.
        'charts' => 3,

        // The most rows (bars) one chart shows, as a whole number of 2 or more,
        // since a chart needs at least two rows to compare.
        'rows' => 12,

        // The lowest and highest level an editor may give the block's heading,
        // as numbers from 2 to 6; the page title is the level 1 heading.
        'heading_levels' => [
            'min' => 2,
            'max' => 5,
        ],

    ],

];
