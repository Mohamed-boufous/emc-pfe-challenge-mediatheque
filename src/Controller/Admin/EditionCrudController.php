<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Edition;
use App\Form\ContributionType;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class EditionCrudController extends CatalogCrudController
{
    public static function getEntityFqcn(): string { return Edition::class; }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Édition')->setEntityLabelInPlural('Éditions');
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('work', 'Œuvre')->setDisabled($pageName === Crud::PAGE_EDIT)
            ->setFormTypeOption('attr.aria-label', 'Œuvre');
        yield TextField::new('isbn', 'ISBN-13')->setRequired(false);
        yield TextField::new('publisher', 'Éditeur')->setRequired(false);
        yield CollectionField::new('contributions', 'Contributeurs')->hideOnIndex()
            ->setEntryType(ContributionType::class)->setEntryIsComplex()->setFormTypeOption('by_reference', false);
    }
}
