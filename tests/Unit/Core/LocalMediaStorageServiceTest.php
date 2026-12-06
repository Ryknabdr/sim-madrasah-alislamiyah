<?php

use App\Core\Media\LocalMediaStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Storage::fake('public');
});

test('it stores valid jpg and png images with sanitized directory and ulid filename then deletes safely', function (): void {
    $service = app(LocalMediaStorageService::class);

    $jpg = UploadedFile::fake()->image('kegiatan-pramuka.jpg', 320, 240);
    $storedJpg = $service->storeImage($jpg, '../../posts/banners/');

    expect($storedJpg)->toStartWith('posts/banners/')
        ->and($storedJpg)->toEndWith('.jpg')
        ->and(Str::isUlid(pathinfo($storedJpg, PATHINFO_FILENAME)))->toBeTrue();

    Storage::disk('public')->assertExists($storedJpg);

    $url = $service->publicUrl($storedJpg);
    expect($url)->toBe('/storage/'.$storedJpg);

    expect($service->delete($storedJpg))->toBeTrue()
        ->and($service->delete($storedJpg))->toBeFalse();

    Storage::disk('public')->assertMissing($storedJpg);

    $png = UploadedFile::fake()->image('logo-madrasah.png', 120, 120);
    $storedPng = $service->storeImage($png, 'profile');

    expect($storedPng)->toStartWith('profile/')
        ->and($storedPng)->toEndWith('.png');
    Storage::disk('public')->assertExists($storedPng);
});

test('it falls back to uploads directory when directory parameter only contains unsafe segments', function (): void {
    $service = app(LocalMediaStorageService::class);
    $file = UploadedFile::fake()->image('sample.png', 80, 80);

    $storedPath = $service->storeImage($file, '../..///./');

    expect($storedPath)->toStartWith('uploads/')
        ->and($storedPath)->toEndWith('.png');
    Storage::disk('public')->assertExists($storedPath);
});

test('it rejects oversized image upload with validation exception on requested field', function (): void {
    $service = app(LocalMediaStorageService::class);
    $oversized = UploadedFile::fake()->image('oversized.jpg', 200, 200)->size(2500);

    try {
        $service->storeImage($oversized, 'posts', 2048, 'banner_image');
        $this->fail('Expected ValidationException was not thrown.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('banner_image')
            ->and($exception->errors()['banner_image'][0])->toContain('2048 KB');
    }
});

test('it rejects fake image or non image upload using mime extension and binary inspection', function (): void {
    $service = app(LocalMediaStorageService::class);

    $spoofedJpg = UploadedFile::fake()->createWithContent('spoofed.jpg', '<?php echo "hello"; ?>');

    try {
        $service->storeImage($spoofedJpg, 'posts', 2048, 'cover_image');
        $this->fail('Expected ValidationException was not thrown for spoofed image.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('cover_image');
    }

    $textFile = UploadedFile::fake()->create('notes.txt', 20, 'text/plain');

    expect(fn (): string => $service->storeImage($textFile))
        ->toThrow(ValidationException::class);
});

test('it refuses path traversal and blank inputs in delete and public url helpers', function (): void {
    $service = app(LocalMediaStorageService::class);

    expect($service->delete(null))->toBeFalse()
        ->and($service->delete('   '))->toBeFalse()
        ->and($service->delete('../.env'))->toBeFalse()
        ->and($service->delete('posts/../../secret.txt'))->toBeFalse()
        ->and($service->delete("posts/banner.jpg\0.png"))->toBeFalse()
        ->and($service->publicUrl(null))->toBeNull()
        ->and($service->publicUrl(''))->toBeNull()
        ->and($service->publicUrl('../.env'))->toBeNull()
        ->and($service->publicUrl("posts/banner.jpg\0.png"))->toBeNull();
});

test('it validates and stores genuine webp images using gd output', function (): void {
    $service = app(LocalMediaStorageService::class);
    $tempPath = tempnam(sys_get_temp_dir(), 'webp_test_');
    expect($tempPath)->not->toBeFalse();

    $image = imagecreatetruecolor(64, 64);
    expect($image)->not->toBeFalse();

    try {
        imagewebp($image, $tempPath, 80);
        unset($image);

        $webpFile = new UploadedFile($tempPath, 'agenda-madrasah.webp', 'image/webp', null, true);
        $storedPath = $service->storeImage($webpFile, 'posts/webp');

        expect($storedPath)->toStartWith('posts/webp/')
            ->and($storedPath)->toEndWith('.webp');

        Storage::disk('public')->assertExists($storedPath);
    } finally {
        if (is_string($tempPath) && file_exists($tempPath)) {
            @unlink($tempPath);
        }
    }
});

test('it rejects non positive max size invalid gif binary and unsafe directory characters', function (): void {
    $service = app(LocalMediaStorageService::class);
    $validPng = UploadedFile::fake()->image('valid.png', 40, 40);

    expect(fn (): string => $service->storeImage($validPng, 'posts', 0))
        ->toThrow(InvalidArgumentException::class);

    $sanitized = $service->storeImage($validPng, "  posts:2026? / news*cover \0 ");
    expect($sanitized)->toStartWith('posts2026/newscover/')
        ->and($sanitized)->toEndWith('.png');
    Storage::disk('public')->assertExists($sanitized);

    $whitespaceDir = $service->storeImage($validPng, '   ');
    expect($whitespaceDir)->toStartWith('uploads/');

    $gifPath = tempnam(sys_get_temp_dir(), 'gif_test_');
    expect($gifPath)->not->toBeFalse();

    $gif = imagecreatetruecolor(32, 32);
    expect($gif)->not->toBeFalse();

    try {
        imagegif($gif, $gifPath);
        unset($gif);

        $spoofedGifAsJpg = new UploadedFile($gifPath, 'anim.jpg', 'image/gif', null, true);

        expect(fn (): string => $service->storeImage($spoofedGifAsJpg))
            ->toThrow(ValidationException::class);
    } finally {
        if (is_string($gifPath) && file_exists($gifPath)) {
            @unlink($gifPath);
        }
    }
});

test('it rejects svg uploads failed upload states and url encoded traversal paths', function (): void {
    $service = app(LocalMediaStorageService::class);

    $svgUpload = UploadedFile::fake()->createWithContent(
        'vector-logo.svg',
        '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
    );

    expect(fn (): string => $service->storeImage($svgUpload))
        ->toThrow(ValidationException::class);

    $tempPath = tempnam(sys_get_temp_dir(), 'partial_upload_');
    expect($tempPath)->not->toBeFalse();

    try {
        file_put_contents($tempPath, 'dummy');
        $failedUpload = new UploadedFile($tempPath, 'broken.jpg', 'image/jpeg', UPLOAD_ERR_PARTIAL, false);

        try {
            $service->storeImage($failedUpload, 'posts', 2048, 'cover_image');
            $this->fail('Expected ValidationException for failed upload.');
        } catch (ValidationException $exception) {
            expect($exception->errors())->toHaveKey('cover_image');
        }
    } finally {
        if (is_string($tempPath) && file_exists($tempPath)) {
            @unlink($tempPath);
        }
    }

    expect($service->delete('posts/%2e%2e/.env'))->toBeFalse()
        ->and($service->delete('posts/banner.jpg%00.png'))->toBeFalse()
        ->and($service->publicUrl('posts/%2e%2e/.env'))->toBeNull()
        ->and($service->publicUrl('posts/banner.jpg%00.png'))->toBeNull();
});
