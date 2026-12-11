<?php

namespace App\Form;

use App\Entity\Chambre;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\File;

class ChambreType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom de la chambre',
                'attr' => ['placeholder' => 'ex: Suite Royale']
            ])
            ->add('type', TextType::class, [
                'label' => 'Type de chambre',
                'attr' => ['placeholder' => 'ex: Simple, Double, Suite']
            ])
            ->add('prix', MoneyType::class, [
                'label' => 'Prix par nuit',
                'currency' => 'EUR'
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false
            ])
            ->add('disponibilite', CheckboxType::class, [
                'label' => 'Disponible',
                'required' => false,
                'data' => true
            ])
            ->add('imageFiles', FileType::class, [
                'label' => 'Images de la chambre',
                'mapped' => false,
                'required' => false,
                'multiple' => true,
                'constraints' => [
                    new All(
                        constraints: [
                            new File(
                                maxSize: '5M',
                                mimeTypes: [
                                    'image/jpeg',
                                    'image/png',
                                    'image/webp',
                                ],
                                mimeTypesMessage: 'Veuillez uploader une image valide (JPEG, PNG, WEBP)'
                            )
                        ]
                    )
                ],
                'attr' => ['accept' => 'image/*']
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Chambre::class,
        ]);
    }
}
