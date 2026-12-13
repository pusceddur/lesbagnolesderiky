<?php

namespace App\Form;

use App\Entity\Car;
use App\Entity\CarImage;
use App\Enum\Fuel;
use App\Enum\Transmission;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Form to add or edit a car. Field constraints live on the Car entity; only the
 * uploads ("cover", "gallery") are validated here because they are not
 * mapped: the controller turns them into paths after validation.
 */
class CarType extends AbstractType
{
    private const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    /**
     * Must stay below php.ini upload_max_filesize (2M). The whole request is capped by
     * post_max_size (8M): beyond it PHP drops the POST and Symfony adds a form-level
     * "fichier trop volumineux" error, shown by form_errors(form).
     */
    private const IMAGE_MAX_SIZE = '2M';
    private const GALLERY_MAX_FILES = 10;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('brand', TextType::class, [
                'label' => 'Marque',
                'attr' => ['placeholder' => 'Peugeot'],
            ])
            ->add('model', TextType::class, [
                'label' => 'Modèle',
                'attr' => ['placeholder' => '208'],
            ])
            ->add('registrationDate', DateType::class, [
                'label' => 'Mise en circulation',
                'widget' => 'single_text',
                'attr' => ['max' => (new \DateTimeImmutable('today'))->format('Y-m-d')],
            ])
            ->add('kilometers', IntegerType::class, [
                'label' => 'Kilométrage (km)',
                // No "step": HTML5 only accepts min + n × step, so step 100 would refuse 42 350 km.
                'attr' => ['min' => 0],
            ])
            ->add('price', IntegerType::class, [
                'label' => 'Prix (€)',
                // No "step" either: with min 1 and step 100 the browser refused 10 000 (only 9 901, 10 001…).
                'attr' => ['min' => 1],
            ])
            ->add('owners', IntegerType::class, [
                'label' => 'Nombre de propriétaires',
                'attr' => ['min' => 1, 'max' => 20],
            ])
            ->add('fuel', EnumType::class, [
                'label' => 'Carburant',
                'class' => Fuel::class,
                'placeholder' => 'Choisir…',
                'choice_label' => static fn (Fuel $fuel) => $fuel->label(),
            ])
            ->add('transmission', EnumType::class, [
                'label' => 'Boîte de vitesses',
                'class' => Transmission::class,
                'placeholder' => 'Choisir…',
                'choice_label' => static fn (Transmission $transmission) => $transmission->label(),
            ])
            ->add('engineSize', IntegerType::class, [
                'label' => 'Cylindrée (cm³)',
                'help' => '0 pour une voiture électrique.',
                'attr' => ['min' => 0],
            ])
            ->add('power', IntegerType::class, [
                'label' => 'Puissance (ch)',
                'attr' => ['min' => 1],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => ['rows' => 5],
            ])
            ->add('options', TextareaType::class, [
                'label' => 'Options',
                'help' => 'Séparées par des virgules : GPS, Caméra de recul, Sièges chauffants',
                'attr' => ['rows' => 3],
            ])
            ->add('cover', FileType::class, [
                'label' => $options['require_cover'] ? 'Photo de couverture' : 'Nouvelle photo de couverture',
                'help' => $options['require_cover']
                    ? 'JPEG, PNG ou WebP, 2 Mo maximum.'
                    : 'Optionnel : laissez vide pour garder la photo actuelle. JPEG, PNG ou WebP, 2 Mo maximum.',
                'mapped' => false,
                'required' => $options['require_cover'],
                'attr' => ['accept' => implode(',', self::IMAGE_MIME_TYPES)],
                'constraints' => $options['require_cover']
                    ? [new Assert\NotNull(message: 'Ajoutez une photo de couverture.'), $this->imageConstraint()]
                    : [$this->imageConstraint()],
            ])
            ->add('gallery', FileType::class, [
                'label' => 'Galerie photos',
                'help' => sprintf('Optionnel, %d photos maximum, 2 Mo par photo et 8 Mo au total avec la couverture.', self::GALLERY_MAX_FILES),
                'mapped' => false,
                'required' => false,
                'multiple' => true,
                'attr' => ['accept' => implode(',', self::IMAGE_MIME_TYPES)],
                'constraints' => [
                    new Assert\Count(max: self::GALLERY_MAX_FILES),
                    new Assert\All([$this->imageConstraint()]),
                ],
            ])
        ;

        // Edit page only: one "Supprimer" checkbox per existing photo (the template shows the thumbnails).
        if ([] !== $options['removable_images']) {
            $builder->add('removedImages', EntityType::class, [
                'label' => 'Photos actuelles',
                'help' => 'Cochez les photos à supprimer. La photo de couverture ne peut pas être supprimée : remplacez-la d\'abord.',
                'class' => CarImage::class,
                'choices' => $options['removable_images'],
                'choice_label' => static fn (CarImage $image) => $image->getImagePath(),
                'multiple' => true,
                'expanded' => true,
                'mapped' => false,
                'required' => false,
            ]);
        }

        // show.html.twig splits options on ", ": normalize whatever the user typed
        // ("GPS,Caméra  ,, Radar" → "GPS, Caméra, Radar").
        $builder->get('options')->addModelTransformer(new CallbackTransformer(
            static fn (?string $options): ?string => $options,
            static fn (?string $options): ?string => null === $options ? null : implode(', ', array_filter(array_map('trim', explode(',', $options)), 'strlen')),
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Car::class,
            // Add page: a cover is mandatory. Edit page: false, the current cover is kept if none is sent.
            'require_cover' => true,
            // Edit page: the car's photos that may be deleted (all except the current cover).
            'removable_images' => [],
        ]);
        $resolver->setAllowedTypes('require_cover', 'bool');
        $resolver->setAllowedTypes('removable_images', CarImage::class.'[]');
    }

    private function imageConstraint(): Assert\Image
    {
        return new Assert\Image(
            maxSize: self::IMAGE_MAX_SIZE,
            mimeTypes: self::IMAGE_MIME_TYPES,
            mimeTypesMessage: 'Formats acceptés : JPEG, PNG ou WebP.',
        );
    }
}
