# Dependencies (pinned)

Every package is pinned to an exact version by the two lock files committed at the project root:

- `composer.lock` — 79 PHP packages + 33 development-only (content-hash `a5b91996d12a12ceb44450825f43dc86`)
- `package-lock.json` — 143 npm packages (lockfileVersion 3)

`composer install` and `npm ci` install exactly these versions; `package.json` lists exact versions
(no ranges) and the Node/npm `engines`, and `.nvmrc` names Node 22. Security status when this
list was generated (12 November 2026): `npm audit` reports 0 vulnerabilities.

## Direct dependencies

| Package | Version | Used for |
| --- | --- | --- |
| php | ^8.2 | Runtime |
| laravel/framework | 12.69.2 | Application framework |
| laravel/tinker | 2.11.1 | Console (development) |
| livewire/livewire | 4.4.5 | Admin interactive components |
| spatie/laravel-translatable | 6.11.4 | English/Arabic fields |
| fakerphp/faker | 1.24.1 | Development and tests only |
| laravel/pail | 1.2.7 | Development and tests only |
| laravel/pint | 1.30.4 | Development and tests only |
| mockery/mockery | 1.6.15 | Development and tests only |
| nunomaduro/collision | 8.9.5 | Development and tests only |
| phpunit/phpunit | 11.5.56 | Development and tests only |
| @fontsource/ibm-plex-sans (npm) | 5.3.0 | Admin text (OFL) |
| @fontsource/ibm-plex-sans-arabic (npm) | 5.3.0 | Arabic text, storefront and admin (OFL) |
| @fontsource/inter (npm) | 5.3.0 | Admin numbers (OFL) |
| @fontsource/montserrat (npm) | 5.3.0 | Storefront body text (self-hosted, OFL) |
| @fontsource/poppins (npm) | 5.3.0 | Storefront headings (self-hosted, OFL) |
| jodit (npm) | 4.17.2 | Admin HTML editor (MIT) |
| @tailwindcss/vite (npm) | 4.3.3 | Front-end build |
| concurrently (npm) | 9.2.5 | Front-end build |
| laravel-vite-plugin (npm) | 2.1.0 | Front-end build |
| tailwindcss (npm) | 4.3.3 | Front-end build |
| vite (npm) | 7.3.7 | Front-end build |

## Every locked PHP package (composer.lock)

| Package | Version | Licence |
| --- | --- | --- |
| brick/math | 0.14.8 | MIT |
| carbonphp/carbon-doctrine-types | 3.2.1 | MIT |
| dflydev/dot-access-data | v3.0.3 | MIT |
| doctrine/inflector | 2.1.0 | MIT |
| doctrine/lexer | 3.0.2 | MIT |
| dragonmantank/cron-expression | v3.6.0 | MIT |
| egulias/email-validator | 4.0.4 | MIT |
| fakerphp/faker | v1.24.1 | MIT |
| filp/whoops | 2.18.5 | MIT |
| fruitcake/php-cors | v1.4.0 | MIT |
| graham-campbell/result-type | v1.2.0 | MIT |
| guzzlehttp/guzzle | 7.15.5 | MIT |
| guzzlehttp/promises | 2.5.3 | MIT |
| guzzlehttp/psr7 | 2.13.1 | MIT |
| guzzlehttp/uri-template | v1.0.11 | MIT |
| hamcrest/hamcrest-php | v3.0.0 | BSD-3-Clause |
| laravel/framework | v12.69.2 | MIT |
| laravel/pail | v1.2.7 | MIT |
| laravel/pint | v1.30.4 | MIT |
| laravel/prompts | v0.3.24 | MIT |
| laravel/serializable-closure | v2.0.16 | MIT |
| laravel/tinker | v2.11.1 | MIT |
| league/commonmark | 2.10.2 | BSD-3-Clause |
| league/config | v1.2.0 | BSD-3-Clause |
| league/flysystem | 3.36.0 | MIT |
| league/flysystem-local | 3.35.3 | MIT |
| league/mime-type-detection | 1.17.0 | MIT |
| league/uri | 7.8.1 | MIT |
| league/uri-interfaces | 7.8.1 | MIT |
| livewire/livewire | v4.4.5 | MIT |
| mockery/mockery | 1.6.15 | BSD-3-Clause |
| monolog/monolog | 3.12.0 | MIT |
| myclabs/deep-copy | 1.14.0 | MIT |
| nesbot/carbon | 3.14.0 | MIT |
| nette/schema | v1.3.6 | BSD-3-Clause, GPL-2.0-only, GPL-3.0-only |
| nette/utils | v4.1.5 | BSD-3-Clause, GPL-2.0-only, GPL-3.0-only |
| nikic/php-parser | v5.9.0 | BSD-3-Clause |
| nunomaduro/collision | v8.9.5 | MIT |
| nunomaduro/termwind | v2.4.0 | MIT |
| phar-io/manifest | 2.0.4 | BSD-3-Clause |
| phar-io/version | 3.2.1 | BSD-3-Clause |
| phpoption/phpoption | 1.10.0 | Apache-2.0 |
| phpunit/php-code-coverage | 11.0.12 | BSD-3-Clause |
| phpunit/php-file-iterator | 5.1.1 | BSD-3-Clause |
| phpunit/php-invoker | 5.0.1 | BSD-3-Clause |
| phpunit/php-text-template | 4.0.1 | BSD-3-Clause |
| phpunit/php-timer | 7.0.1 | BSD-3-Clause |
| phpunit/phpunit | 11.5.56 | BSD-3-Clause |
| psr/clock | 1.0.0 | MIT |
| psr/container | 2.0.2 | MIT |
| psr/event-dispatcher | 1.0.0 | MIT |
| psr/http-client | 1.0.3 | MIT |
| psr/http-factory | 1.1.0 | MIT |
| psr/http-message | 2.0 | MIT |
| psr/log | 3.0.2 | MIT |
| psr/simple-cache | 3.0.0 | MIT |
| psy/psysh | v0.12.24 | MIT |
| ralouphie/getallheaders | 3.0.3 | MIT |
| ramsey/collection | 2.1.1 | MIT |
| ramsey/uuid | 4.9.4 | MIT |
| sebastian/cli-parser | 3.0.2 | BSD-3-Clause |
| sebastian/code-unit | 3.0.3 | BSD-3-Clause |
| sebastian/code-unit-reverse-lookup | 4.0.1 | BSD-3-Clause |
| sebastian/comparator | 6.3.3 | BSD-3-Clause |
| sebastian/complexity | 4.0.1 | BSD-3-Clause |
| sebastian/diff | 6.0.2 | BSD-3-Clause |
| sebastian/environment | 7.2.1 | BSD-3-Clause |
| sebastian/exporter | 6.3.2 | BSD-3-Clause |
| sebastian/global-state | 7.0.2 | BSD-3-Clause |
| sebastian/lines-of-code | 3.0.1 | BSD-3-Clause |
| sebastian/object-enumerator | 6.0.1 | BSD-3-Clause |
| sebastian/object-reflector | 4.0.1 | BSD-3-Clause |
| sebastian/recursion-context | 6.0.3 | BSD-3-Clause |
| sebastian/type | 5.1.3 | BSD-3-Clause |
| sebastian/version | 5.0.2 | BSD-3-Clause |
| spatie/laravel-package-tools | 1.93.2 | MIT |
| spatie/laravel-translatable | 6.11.4 | MIT |
| staabm/side-effects-detector | 1.0.5 | MIT |
| symfony/clock | v7.4.8 | MIT |
| symfony/console | v7.4.19 | MIT |
| symfony/css-selector | v7.4.18 | MIT |
| symfony/deprecation-contracts | v3.7.1 | MIT |
| symfony/error-handler | v7.4.17 | MIT |
| symfony/event-dispatcher | v7.4.17 | MIT |
| symfony/event-dispatcher-contracts | v3.7.1 | MIT |
| symfony/finder | v7.4.19 | MIT |
| symfony/http-foundation | v7.4.19 | MIT |
| symfony/http-kernel | v7.4.19 | MIT |
| symfony/mailer | v7.4.19 | MIT |
| symfony/mime | v7.4.19 | MIT |
| symfony/polyfill-ctype | v1.37.0 | MIT |
| symfony/polyfill-intl-grapheme | v1.41.0 | MIT |
| symfony/polyfill-intl-idn | v1.42.0 | MIT |
| symfony/polyfill-intl-normalizer | v1.42.0 | MIT |
| symfony/polyfill-mbstring | v1.38.2 | MIT |
| symfony/polyfill-php80 | v1.37.0 | MIT |
| symfony/polyfill-php83 | v1.41.0 | MIT |
| symfony/polyfill-php84 | v1.38.1 | MIT |
| symfony/polyfill-php85 | v1.41.0 | MIT |
| symfony/polyfill-uuid | v1.37.0 | MIT |
| symfony/process | v7.4.19 | MIT |
| symfony/routing | v7.4.18 | MIT |
| symfony/service-contracts | v3.7.3 | MIT |
| symfony/string | v7.4.19 | MIT |
| symfony/translation | v7.4.17 | MIT |
| symfony/translation-contracts | v3.7.1 | MIT |
| symfony/uid | v7.4.17 | MIT |
| symfony/var-dumper | v7.4.18 | MIT |
| theseer/tokenizer | 1.3.1 | BSD-3-Clause |
| tijsverkoyen/css-to-inline-styles | v2.4.0 | BSD-3-Clause |
| vlucas/phpdotenv | v5.7.0 | BSD-3-Clause |
| voku/portable-ascii | 2.1.1 | MIT |

## Every locked npm package (package-lock.json)

| Package | Version | Licence |
| --- | --- | --- |
| @esbuild/aix-ppc64 | 0.28.2 | MIT |
| @esbuild/android-arm | 0.28.2 | MIT |
| @esbuild/android-arm64 | 0.28.2 | MIT |
| @esbuild/android-x64 | 0.28.2 | MIT |
| @esbuild/darwin-arm64 | 0.28.2 | MIT |
| @esbuild/darwin-x64 | 0.28.2 | MIT |
| @esbuild/freebsd-arm64 | 0.28.2 | MIT |
| @esbuild/freebsd-x64 | 0.28.2 | MIT |
| @esbuild/linux-arm | 0.28.2 | MIT |
| @esbuild/linux-arm64 | 0.28.2 | MIT |
| @esbuild/linux-ia32 | 0.28.2 | MIT |
| @esbuild/linux-loong64 | 0.28.2 | MIT |
| @esbuild/linux-mips64el | 0.28.2 | MIT |
| @esbuild/linux-ppc64 | 0.28.2 | MIT |
| @esbuild/linux-riscv64 | 0.28.2 | MIT |
| @esbuild/linux-s390x | 0.28.2 | MIT |
| @esbuild/linux-x64 | 0.28.2 | MIT |
| @esbuild/netbsd-arm64 | 0.28.2 | MIT |
| @esbuild/netbsd-x64 | 0.28.2 | MIT |
| @esbuild/openbsd-arm64 | 0.28.2 | MIT |
| @esbuild/openbsd-x64 | 0.28.2 | MIT |
| @esbuild/openharmony-arm64 | 0.28.2 | MIT |
| @esbuild/sunos-x64 | 0.28.2 | MIT |
| @esbuild/win32-arm64 | 0.28.2 | MIT |
| @esbuild/win32-ia32 | 0.28.2 | MIT |
| @esbuild/win32-x64 | 0.28.2 | MIT |
| @fontsource/ibm-plex-sans | 5.3.0 | OFL-1.1 |
| @fontsource/ibm-plex-sans-arabic | 5.3.0 | OFL-1.1 |
| @fontsource/inter | 5.3.0 | OFL-1.1 |
| @fontsource/montserrat | 5.3.0 | OFL-1.1 |
| @fontsource/poppins | 5.3.0 | OFL-1.1 |
| @jridgewell/gen-mapping | 0.3.13 | MIT |
| @jridgewell/remapping | 2.3.5 | MIT |
| @jridgewell/resolve-uri | 3.1.2 | MIT |
| @jridgewell/sourcemap-codec | 1.6.0 | MIT |
| @jridgewell/trace-mapping | 0.3.31 | MIT |
| @napi-rs/lzma-linux-x64-gnu | 1.5.1 | MIT |
| @rollup/rollup-android-arm-eabi | 4.63.4 | MIT |
| @rollup/rollup-android-arm64 | 4.63.4 | MIT |
| @rollup/rollup-darwin-arm64 | 4.63.4 | MIT |
| @rollup/rollup-darwin-x64 | 4.63.4 | MIT |
| @rollup/rollup-freebsd-arm64 | 4.63.4 | MIT |
| @rollup/rollup-freebsd-x64 | 4.63.4 | MIT |
| @rollup/rollup-linux-arm-gnueabihf | 4.63.4 | MIT |
| @rollup/rollup-linux-arm-musleabihf | 4.63.4 | MIT |
| @rollup/rollup-linux-arm64-gnu | 4.63.4 | MIT |
| @rollup/rollup-linux-arm64-musl | 4.63.4 | MIT |
| @rollup/rollup-linux-loong64-gnu | 4.63.4 | MIT |
| @rollup/rollup-linux-loong64-musl | 4.63.4 | MIT |
| @rollup/rollup-linux-ppc64-gnu | 4.63.4 | MIT |
| @rollup/rollup-linux-ppc64-musl | 4.63.4 | MIT |
| @rollup/rollup-linux-riscv64-gnu | 4.63.4 | MIT |
| @rollup/rollup-linux-riscv64-musl | 4.63.4 | MIT |
| @rollup/rollup-linux-s390x-gnu | 4.63.4 | MIT |
| @rollup/rollup-linux-x64-gnu | 4.63.4 | MIT |
| @rollup/rollup-linux-x64-musl | 4.63.4 | MIT |
| @rollup/rollup-openbsd-x64 | 4.63.4 | MIT |
| @rollup/rollup-openharmony-arm64 | 4.63.4 | MIT |
| @rollup/rollup-win32-arm64-msvc | 4.63.4 | MIT |
| @rollup/rollup-win32-ia32-msvc | 4.63.4 | MIT |
| @rollup/rollup-win32-x64-gnu | 4.63.4 | MIT |
| @rollup/rollup-win32-x64-msvc | 4.63.4 | MIT |
| @tailwindcss/node | 4.3.3 | MIT |
| @tailwindcss/oxide | 4.3.3 | MIT |
| @tailwindcss/oxide-android-arm64 | 4.3.3 | MIT |
| @tailwindcss/oxide-darwin-arm64 | 4.3.3 | MIT |
| @tailwindcss/oxide-darwin-x64 | 4.3.3 | MIT |
| @tailwindcss/oxide-freebsd-x64 | 4.3.3 | MIT |
| @tailwindcss/oxide-linux-arm-gnueabihf | 4.3.3 | MIT |
| @tailwindcss/oxide-linux-arm64-gnu | 4.3.3 | MIT |
| @tailwindcss/oxide-linux-arm64-musl | 4.3.3 | MIT |
| @tailwindcss/oxide-linux-x64-gnu | 4.3.3 | MIT |
| @tailwindcss/oxide-linux-x64-musl | 4.3.3 | MIT |
| @tailwindcss/oxide-wasm32-wasi | 4.3.3 | MIT |
| @tailwindcss/oxide-wasm32-wasi/node_modules/@emnapi/core | 1.11.1 | MIT |
| @tailwindcss/oxide-wasm32-wasi/node_modules/@emnapi/runtime | 1.11.1 | MIT |
| @tailwindcss/oxide-wasm32-wasi/node_modules/@emnapi/wasi-threads | 1.2.2 | MIT |
| @tailwindcss/oxide-wasm32-wasi/node_modules/@napi-rs/wasm-runtime | 1.1.4 | MIT |
| @tailwindcss/oxide-wasm32-wasi/node_modules/@tybys/wasm-util | 0.10.2 | MIT |
| @tailwindcss/oxide-wasm32-wasi/node_modules/tslib | 2.8.1 | 0BSD |
| @tailwindcss/oxide-win32-arm64-msvc | 4.3.3 | MIT |
| @tailwindcss/oxide-win32-x64-msvc | 4.3.3 | MIT |
| @tailwindcss/vite | 4.3.3 | MIT |
| @types/estree | 1.0.9 | MIT |
| ansi-regex | 5.0.1 | MIT |
| ansi-styles | 4.3.0 | MIT |
| chalk | 4.1.2 | MIT |
| chalk/node_modules/supports-color | 7.2.0 | MIT |
| cliui | 8.0.1 | ISC |
| color-convert | 2.0.1 | MIT |
| color-name | 1.1.4 | MIT |
| concurrently | 9.2.5 | MIT |
| detect-libc | 2.1.2 | Apache-2.0 |
| emoji-regex | 8.0.0 | MIT |
| enhanced-resolve | 5.25.1 | MIT |
| esbuild | 0.28.2 | MIT |
| escalade | 3.2.0 | MIT |
| fdir | 6.5.0 | MIT |
| fsevents | 2.3.3 | MIT |
| get-caller-file | 2.0.5 | ISC |
| graceful-fs | 4.2.11 | ISC |
| has-flag | 4.0.0 | MIT |
| is-fullwidth-code-point | 3.0.0 | MIT |
| jiti | 2.7.0 | MIT |
| jodit | 4.17.2 | MIT |
| laravel-vite-plugin | 2.1.0 | MIT |
| lightningcss | 1.32.0 | MPL-2.0 |
| lightningcss-android-arm64 | 1.32.0 | MPL-2.0 |
| lightningcss-darwin-arm64 | 1.32.0 | MPL-2.0 |
| lightningcss-darwin-x64 | 1.32.0 | MPL-2.0 |
| lightningcss-freebsd-x64 | 1.32.0 | MPL-2.0 |
| lightningcss-linux-arm-gnueabihf | 1.32.0 | MPL-2.0 |
| lightningcss-linux-arm64-gnu | 1.32.0 | MPL-2.0 |
| lightningcss-linux-arm64-musl | 1.32.0 | MPL-2.0 |
| lightningcss-linux-x64-gnu | 1.32.0 | MPL-2.0 |
| lightningcss-linux-x64-musl | 1.32.0 | MPL-2.0 |
| lightningcss-win32-arm64-msvc | 1.32.0 | MPL-2.0 |
| lightningcss-win32-x64-msvc | 1.32.0 | MPL-2.0 |
| magic-string | 0.30.21 | MIT |
| nanoid | 3.3.19 | MIT |
| picocolors | 1.1.1 | ISC |
| picomatch | 4.0.7 | MIT |
| postcss | 8.5.28 | MIT |
| require-directory | 2.1.1 | MIT |
| rollup | 4.63.4 | MIT |
| rxjs | 7.8.2 | Apache-2.0 |
| shell-quote | 1.12.0 | MIT |
| source-map-js | 1.2.2 | BSD-3-Clause |
| string-width | 4.2.3 | MIT |
| strip-ansi | 6.0.1 | MIT |
| supports-color | 8.1.1 | MIT |
| tailwindcss | 4.3.3 | MIT |
| tapable | 2.3.3 | MIT |
| tinyglobby | 0.2.17 | MIT |
| tree-kill | 1.2.2 | MIT |
| tslib | 2.8.1 | 0BSD |
| vite | 7.3.7 | MIT |
| vite-plugin-full-reload | 1.2.0 | MIT |
| vite-plugin-full-reload/node_modules/picomatch | 2.3.2 | MIT |
| wrap-ansi | 7.0.0 | MIT |
| y18n | 5.0.8 | ISC |
| yargs | 17.7.2 | MIT |
| yargs-parser | 21.1.1 | ISC |
