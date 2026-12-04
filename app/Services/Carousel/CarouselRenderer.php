<?php

declare(strict_types=1);

namespace App\Services\Carousel;

use App\Enums\Carousel\Format;
use App\Exceptions\Carousel\CarouselRenderException;
use App\Support\Carousel\CarouselDesign;
use App\Support\Carousel\CarouselDocument;
use App\Support\Carousel\Slide;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Imagick;

/**
 * Draws a carousel with headless Chrome (DECISIONS.md 016). The slides are one local HTML file
 * whose Content-Security-Policy blocks every request, so the browser never touches the network.
 * A PDF is Chrome's print of the file (one page per slide); images are one tall screenshot of
 * the stacked slides, cut into one PNG per slide.
 */
class CarouselRenderer
{
    /**
     * Renders into $directory, which the caller creates and deletes.
     *
     * @param  list<Slide>  $slides
     * @return list<string> absolute paths of the files, in slide order
     */
    public function render(string $directory, CarouselDesign $design, array $slides, Format $format): array
    {
        $binary = (string) config('carousels.chrome_binary');

        if (! File::exists($binary)) {
            throw CarouselRenderException::binaryMissing($binary);
        }

        $html = "{$directory}/carousel.html";
        File::put($html, CarouselDocument::html($design, $slides));

        if ($format === Format::Pdf) {
            return [$this->pdf($binary, $directory, $html)];
        }

        return $this->images($binary, $directory, $html, $design, count($slides));
    }

    private function pdf(string $binary, string $directory, string $html): string
    {
        $output = "{$directory}/carousel.pdf";

        $this->chrome($binary, $directory, ['--no-pdf-header-footer', "--print-to-pdf={$output}", "file://{$html}"], $output);

        return $output;
    }

    /**
     * @return list<string>
     */
    private function images(string $binary, string $directory, string $html, CarouselDesign $design, int $count): array
    {
        $width = $design->size->width();
        $height = $design->size->height();
        $strip = "{$directory}/strip.png";

        $this->chrome($binary, $directory, ['--hide-scrollbars', '--window-size='.$width.','.($height * $count), "--screenshot={$strip}", "file://{$html}"], $strip);

        $paths = [];
        $source = new Imagick($strip);

        foreach (range(0, $count - 1) as $index) {
            $image = clone $source;
            $image->cropImage($width, $height, 0, $index * $height);
            $image->setImagePage(0, 0, 0, 0);
            $image->setImageFormat('png');
            $path = sprintf('%s/slide-%02d.png', $directory, $index + 1);
            $image->writeImage($path);
            $image->clear();
            $paths[] = $path;
        }

        $source->clear();

        return $paths;
    }

    /**
     * @param  list<string>  $arguments
     */
    private function chrome(string $binary, string $directory, array $arguments, string $expected): void
    {
        $result = Process::timeout((int) config('carousels.timeout'))->run([
            $binary,
            '--headless',
            '--disable-gpu',
            '--no-first-run',
            '--no-default-browser-check',
            '--disable-extensions',
            '--disable-background-networking',
            '--disable-sync',
            '--mute-audio',
            '--force-device-scale-factor=1',
            "--user-data-dir={$directory}/profile",
            ...$this->sandboxArguments(),
            ...$arguments,
        ]);

        if (File::exists($expected)) {
            return;
        }

        if (blank($result->errorOutput())) {
            throw CarouselRenderException::failed('Chrome produced no file.');
        }

        throw CarouselRenderException::failed(trim($result->errorOutput()));
    }

    /**
     * Chrome refuses to start as root with its sandbox on, which is how the queue workers run in
     * the Docker image. An install turns the sandbox off there (`CAROUSEL_CHROME_NO_SANDBOX`);
     * the container stays the isolation, and the document can load nothing (see the class).
     *
     * @return list<string>
     */
    private function sandboxArguments(): array
    {
        if (config('carousels.no_sandbox')) {
            return ['--no-sandbox'];
        }

        return [];
    }
}
