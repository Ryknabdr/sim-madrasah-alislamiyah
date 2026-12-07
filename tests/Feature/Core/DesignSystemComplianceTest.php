<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Extract the top-level <template>...</template> body outside <script> blocks.
 */
$extractVueTemplate = static function (string $contents): string {
    $withoutScript = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $contents) ?? $contents;

    if (preg_match('/<template\b[^>]*>(.*)<\/template>/is', $withoutScript, $matches) !== 1) {
        return '';
    }

    return $matches[1];
};

/**
 * Extract class="..." and :class="..." attribute values from a tag's attribute string.
 */
$extractClassExpressions = static function (string $tagAttributes): string {
    preg_match_all('/(?:^|\s):?class\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/is', $tagAttributes, $matches);

    return trim(implode(' ', array_filter(array_merge($matches[1], $matches[2]))));
};

/**
 * Match forbidden Design System surface/color override tokens inside component class attributes.
 */
$findCardClassViolation = static function (string $classText): bool {
    $pattern = '/(?<![\w-])(rounded|rounded-(?:none|sm|md|lg|xl|2xl|3xl|full)|rounded-\[[^\]]+\]|shadow-(?:none|2?xs|sm|md|lg|xl|2xl)|shadow-\[[^\]]+\]|border|border-(?:white|black|transparent|(?:slate|gray|zinc|neutral|emerald|rose|red|amber|blue)-\d+(?:\/\d+)?)|border-\[[^\]]+\])(?![\w-])/';

    return preg_match($pattern, $classText) === 1;
};

$findButtonClassViolation = static function (string $classText): bool {
    $pattern = '/(?<![\w-])(bg-(?:white|black|transparent|(?:slate|gray|zinc|neutral|emerald|rose|red|amber|blue)-\d+(?:\/\d+)?)|bg-\[[^\]]+\]|border-(?:white|black|transparent|(?:slate|gray|zinc|neutral|emerald|rose|red|amber|blue)-\d+(?:\/\d+)?)|border-\[[^\]]+\])(?![\w-])/';

    return preg_match($pattern, $classText) === 1;
};

/**
 * Collect Vue or TypeScript files under a base relative path, skipping generated directories.
 *
 * @param  list<string>  $extensions
 * @param  list<string>  $excludedPathFragments
 * @return list<SplFileInfo>
 */
$collectFrontendFiles = static function (
    string $relativeDirectory,
    array $extensions = ['vue'],
    array $excludedPathFragments = [],
): array {
    $absoluteDirectory = base_path($relativeDirectory);

    if (! File::isDirectory($absoluteDirectory)) {
        return [];
    }

    $files = array_values(array_filter(
        File::allFiles($absoluteDirectory),
        static function (SplFileInfo $file) use ($extensions, $excludedPathFragments): bool {
            if (! in_array($file->getExtension(), $extensions, true)) {
                return false;
            }

            $normalizedPath = str_replace('\\', '/', $file->getPathname());

            foreach ($excludedPathFragments as $fragment) {
                if (str_contains($normalizedPath, $fragment)) {
                    return false;
                }
            }

            return true;
        },
    ));

    usort($files, static fn (SplFileInfo $a, SplFileInfo $b): int => strcmp($a->getPathname(), $b->getPathname()));

    return $files;
};

test('every vue page under resources/js/pages imports from the official design system', function () use ($collectFrontendFiles): void {
    $pageFiles = $collectFrontendFiles('resources/js/pages', ['vue']);

    expect($pageFiles)->not->toBeEmpty();

    foreach ($pageFiles as $file) {
        $relativePath = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
        $contents = File::get($file->getPathname());

        expect(str_contains($contents, '@/components/design-system'))
            ->toBeTrue("Halaman [{$relativePath}] wajib mengimpor komponen dari @/components/design-system.");
    }
});

test('vue pages and feature components forbid raw html controls direct reka-ui imports and legacy auth wrappers', function () use ($collectFrontendFiles, $extractVueTemplate): void {
    $vueFiles = array_merge(
        $collectFrontendFiles('resources/js/pages', ['vue']),
        $collectFrontendFiles('resources/js/components', ['vue'], ['/components/design-system/']),
    );
    $featureTsFiles = $collectFrontendFiles(
        'resources/js',
        ['ts'],
        ['/resources/js/components/design-system/', '/resources/js/actions/', '/resources/js/routes/', '/resources/js/wayfinder/'],
    );

    expect($vueFiles)->not->toBeEmpty();

    foreach ($vueFiles as $file) {
        $relativePath = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
        $contents = File::get($file->getPathname());
        $template = $extractVueTemplate($contents);

        expect(preg_match('/<(button|input|select|textarea|table|label)\b/i', $template))
            ->toBe(0, "Berkas [{$relativePath}] tidak boleh memakai kontrol HTML mentah (<button>/<input>/<select>/<textarea>/<table>/<label>).")
            ->and(preg_match('/from\s+[\'"]reka-ui(?:\/[^\'"]+)?[\'"]/i', $contents))
            ->toBe(0, "Berkas [{$relativePath}] dilarang mengimpor reka-ui langsung; gunakan AppModal atau ConfirmDialog.")
            ->and(preg_match('/\b(AuthButton|AuthLogo|AuthPasswordInput)\b/', $contents))
            ->toBe(0, "Berkas [{$relativePath}] masih merujuk komponen auth lama yang sudah digabung ke Design System.");
    }

    foreach ($featureTsFiles as $file) {
        $relativePath = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
        $contents = File::get($file->getPathname());

        expect(preg_match('/from\s+[\'"]reka-ui(?:\/[^\'"]+)?[\'"]/i', $contents))
            ->toBe(0, "Berkas TypeScript [{$relativePath}] dilarang mengimpor reka-ui langsung.");
    }
});

test('frontend vue and typescript sources forbid native browser alert confirm and prompt dialogs', function () use ($collectFrontendFiles): void {
    $frontendFiles = $collectFrontendFiles(
        'resources/js',
        ['vue', 'ts'],
        ['/resources/js/actions/', '/resources/js/routes/', '/resources/js/wayfinder/'],
    );

    expect($frontendFiles)->not->toBeEmpty();

    foreach ($frontendFiles as $file) {
        $relativePath = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
        $contents = File::get($file->getPathname());

        expect(preg_match('/window\.(alert|confirm|prompt)\s*\(|(?<![\w$.])(alert|confirm|prompt)\s*\(/', $contents))
            ->toBe(0, "Berkas [{$relativePath}] terindikasi memakai dialog native browser (alert/confirm/prompt).");
    }
});

test('vue pages do not declare inline domain interfaces or type aliases', function () use ($collectFrontendFiles): void {
    $pageFiles = $collectFrontendFiles('resources/js/pages', ['vue']);

    foreach ($pageFiles as $file) {
        $relativePath = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
        $contents = File::get($file->getPathname());

        expect(preg_match('/^\s*(export\s+)?(interface|type)\s+[A-Z]/m', $contents))
            ->toBe(0, "Halaman [{$relativePath}] wajib memusatkan type domain di resources/js/types/modules/*.ts.");
    }
});

test('app card and app button usages avoid redundant border shadow radius or manual color overrides', function () use (
    $collectFrontendFiles,
    $extractClassExpressions,
    $extractVueTemplate,
    $findButtonClassViolation,
    $findCardClassViolation,
): void {
    $vueFiles = array_merge(
        $collectFrontendFiles('resources/js/pages', ['vue']),
        $collectFrontendFiles('resources/js/components', ['vue'], ['/components/design-system/']),
    );

    foreach ($vueFiles as $file) {
        $relativePath = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
        $template = $extractVueTemplate(File::get($file->getPathname()));

        preg_match_all('/<AppCard\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>/is', $template, $cardMatches);
        foreach ($cardMatches[1] as $attributes) {
            $classText = $extractClassExpressions($attributes);

            expect($findCardClassViolation($classText))
                ->toBeFalse("Penggunaan <AppCard> di [{$relativePath}] membawa kelas border/shadow/radius redundan pada class [{$classText}].");
        }

        preg_match_all('/<AppButton\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>/is', $template, $buttonMatches);
        foreach ($buttonMatches[1] as $attributes) {
            $classText = $extractClassExpressions($attributes);

            expect($findButtonClassViolation($classText))
                ->toBeFalse("Penggunaan <AppButton> di [{$relativePath}] membawa kelas warna tombol manual pada class [{$classText}].");
        }
    }
});

test('guardrail matchers reject bg-white shadow-2xl rounded-md and ignore non-class prop copy', function () use (
    $extractClassExpressions,
    $findButtonClassViolation,
    $findCardClassViolation,
): void {
    expect($findButtonClassViolation($extractClassExpressions('variant="outline" class="bg-white"')))->toBeTrue()
        ->and($findButtonClassViolation($extractClassExpressions('class="border-transparent bg-slate-500/20"')))->toBeTrue()
        ->and($findCardClassViolation($extractClassExpressions('class="shadow-2xl rounded-md"')))->toBeTrue()
        ->and($findCardClassViolation($extractClassExpressions('class="shadow-none rounded-[12px]"')))->toBeTrue()
        ->and($findCardClassViolation($extractClassExpressions('title="Atur border halaman" class="mt-4 max-w-lg"')))->toBeFalse();
});

test('pages enforce consistent layout shell and standalone modal patterns', function () use ($extractVueTemplate): void {
    $internalPages = [
        'resources/js/pages/Dashboard/Index.vue',
        'resources/js/pages/Core/Profile.vue',
        'resources/js/pages/Core/UsersRbac.vue',
        'resources/js/pages/Core/SettingsGeofence.vue',
    ];

    foreach ($internalPages as $relativePath) {
        $contents = File::get(base_path($relativePath));
        expect($extractVueTemplate($contents))->toContain('<AppLayout');
    }

    $welcomeContents = File::get(base_path('resources/js/pages/Welcome.vue'));
    expect($extractVueTemplate($welcomeContents))->toContain('<PublicLayout');

    foreach (['resources/js/pages/Auth/Login.vue', 'resources/js/pages/Auth/Forbidden.vue'] as $authPage) {
        $template = $extractVueTemplate(File::get(base_path($authPage)));
        expect(preg_match('/<AppCard\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)\bspacious\b/is', $template))
            ->toBe(1, "Halaman [{$authPage}] wajib memakai <AppCard spacious>.");
    }

    $resetModalContents = File::get(base_path('resources/js/components/auth/PasswordResetModal.vue'));
    expect($extractVueTemplate($resetModalContents))
        ->toContain('<AppModal')
        ->not->toContain('<Teleport');
});

test('eslint configuration preserves automated design system guardrails', function (): void {
    $eslintConfig = File::get(base_path('eslint.config.js'));

    expect($eslintConfig)
        ->toContain("'no-alert': 'error'")
        ->toContain('app/design-system-guardrails')
        ->toContain("'vue/no-restricted-syntax'")
        ->toContain("'vue/no-restricted-html-elements'")
        ->toContain('reka-ui');
});
