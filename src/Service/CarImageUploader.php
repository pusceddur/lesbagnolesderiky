<?php

namespace App\Service;

use App\Entity\Car;
use App\Entity\CarImage;
use App\Repository\CarImageRepository;
use App\Repository\CarRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Stores a car's uploaded photos in public/uploads/cars/{brand-model}/ and links them
 * to the car, following the same layout as the fixtures (see CarGenerator):
 * Car::$coverImage and CarImage::$imagePath hold paths relative to public/uploads/cars/,
 * and the cover is also one of the gallery images.
 *
 * Fixture cars share their photo files (every Peugeot 208 uses peugeot-208/1.webp), and
 * those files are versioned in git. So a file is only ever deleted from disk when this
 * service created it (random hex name) and no car uses it any more.
 */
final class CarImageUploader
{
    /** Name given by store(): "folder/<16 hex chars>.<ext>". Fixture photos ("1.webp") never match. */
    private const UPLOADED_PATH = '#^[a-z0-9-]+/[0-9a-f]{16}\.[a-z0-9]+$#';

    private readonly Filesystem $filesystem;

    public function __construct(
        private readonly SluggerInterface $slugger,
        private readonly CarRepository $carRepository,
        private readonly CarImageRepository $carImageRepository,
        #[Autowire('%kernel.project_dir%/public/uploads/cars')]
        private readonly string $uploadDir,
    ) {
        $this->filesystem = new Filesystem();
    }

    /**
     * Call once the form is valid: brand and model must be set, they name the folder.
     * Without a new cover the current one is kept (edit page).
     *
     * @param iterable<UploadedFile> $gallery
     *
     * @throws FileException when a file cannot be moved (disk full, permissions…)
     */
    public function attach(Car $car, ?UploadedFile $cover, iterable $gallery = []): void
    {
        $folder = $this->slugger->slug($car->getBrand().' '.$car->getModel())->lower()->toString();

        if (null !== $cover) {
            // The previous cover, if any, stays in the gallery: it can be removed separately.
            $coverPath = $this->store($cover, $folder);
            $car->setCoverImage($coverPath);
            $car->addImage((new CarImage())->setImagePath($coverPath));
        }

        foreach ($gallery as $file) {
            $car->addImage((new CarImage())->setImagePath($this->store($file, $folder)));
        }
    }

    /**
     * Takes images out of the car (their rows are deleted on flush, see orphanRemoval on Car::$images).
     * The files stay on disk until deleteUnusedFiles() runs after the flush.
     *
     * @param iterable<CarImage> $images
     *
     * @return list<string> the paths of the removed images, for deleteUnusedFiles()
     */
    public function detach(Car $car, iterable $images): array
    {
        $paths = [];
        foreach ($images as $image) {
            $paths[] = $image->getImagePath();
            $car->removeImage($image);
        }

        return $paths;
    }

    /**
     * Call AFTER flush: deletes the files this service uploaded that no car references any more.
     * After flush, because if saving fails the photos must still be there.
     *
     * @param iterable<string> $paths relative to the upload dir
     */
    public function deleteUnusedFiles(iterable $paths): void
    {
        foreach ($paths as $path) {
            if (!preg_match(self::UPLOADED_PATH, $path) || $this->isUsed($path)) {
                continue;
            }

            $this->filesystem->remove($this->uploadDir.'/'.$path);

            // Last photo of that model: remove the then-empty folder too.
            $folder = $this->uploadDir.'/'.\dirname($path);
            if (is_dir($folder) && [] === array_diff(scandir($folder), ['.', '..'])) {
                $this->filesystem->remove($folder);
            }
        }
    }

    private function isUsed(string $path): bool
    {
        return $this->carImageRepository->count(['imagePath' => $path]) > 0
            || $this->carRepository->count(['coverImage' => $path]) > 0;
    }

    /** @return string path relative to the upload dir, e.g. "peugeot-208/6759c2a1e4b3f0a8.webp" */
    private function store(UploadedFile $file, string $folder): string
    {
        // Random name: no clash with existing photos, nothing taken from the user's file name.
        // Extension from the real content (MIME type), not from the name the user gave the file.
        $filename = bin2hex(random_bytes(8)).'.'.($file->guessExtension() ?? 'bin');

        $file->move($this->uploadDir.'/'.$folder, $filename);

        return $folder.'/'.$filename;
    }
}
