<?php

namespace App\Services\Demo;

/**
 * A theme's demo shop, for Settings → Demo data. The theme names its class in
 * config('store.themes.<theme>.demo'); a theme without one cannot import demo data.
 *
 * The work is split into short steps, so each fits in one web request on any host (no queue
 * worker needed): the page asks for the next step until there is none.
 */
interface DemoSource
{
    /** What can be imported. @return list<string> e.g. catalogue, content, history */
    public function items(): array;

    /** The steps an import of these items takes, in order. @param  list<string>  $items  @return list<string> */
    public function steps(array $items): array;

    /** Do one step. @return string a short note of what was done, for the progress line */
    public function run(string $step): string;

    /** How the theme's demo pictures are named in the media library (LIKE patterns). @return list<string> */
    public function pictureNames(): array;
}
