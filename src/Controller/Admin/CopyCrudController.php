<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Copy;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class CopyCrudController extends CatalogCrudController
{
    public static function getEntityFqcn(): string { return Copy::class; }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Exemplaire')->setEntityLabelInPlural('Exemplaires');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('barcode', 'Code d’inventaire');
        yield AssociationField::new('edition', 'Édition')->setDisabled($pageName === Crud::PAGE_EDIT)
            ->setFormTypeOption('attr.aria-label', 'Édition');
        yield AssociationField::new('site', 'Site')->setDisabled($pageName === Crud::PAGE_EDIT)
            ->setFormTypeOption('attr.aria-label', 'Site');
        yield ChoiceField::new('condition', 'État physique')->setChoices([
            'En état' => Copy::GOOD, 'Perdu' => Copy::LOST, 'Abîmé' => Copy::DAMAGED,
        ])->hideOnForm();
    }
}
