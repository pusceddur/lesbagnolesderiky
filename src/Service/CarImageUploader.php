<?php

namespace App\Service;

use App\Entity\Car;
use App\Entity\CarImage;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Stores a car's uploaded photos in public/uploads/cars/{brand-model}/ and links them
 * to the car, following the same layout as the fixtures (see CarGenerator):
 * Car::$coverImage and CarImage::$imagePath hold paths relative to public/uploads/cars/,
 * and the cover is also the first image of the gallery.
 */
final class CarImageUploader
{
    public function __construct(
        private readonly SluggerInterface $slugger,
        #[Autowire('%kernel.project_dir%/public/uploads/cars')]
        private readonly string $uploadDir,
    ) {
    }

    /**
     * Call once the form is valid: brand and model must be set, they name the folder.
     *
     * @param iterable<UploadedFile> $gallery
     *
     * @throws FileException when a file cannot be moved (disk full, permissions…)
     */
    public function attach(Car $car, UploadedFile $cover, iterable $gallery = []): void
    {
        $folder = $this->slugger->slug($car->getBrand().' '.$car->getModel())->lower()->toString();

        $coverPath = $this->store($cover, $folder);
        $car->setCoverImage($coverPath);
        $car->addImage((new CarImage())->setImagePath($coverPath));

        foreach ($gallery as $file) {
            $car->addImage((new CarImage())->setImagePath($this->store($file, $folder)));
        }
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
