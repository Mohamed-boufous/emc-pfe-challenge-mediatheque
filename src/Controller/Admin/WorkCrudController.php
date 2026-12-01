<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Work;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class WorkCrudController extends CatalogCrudController
{
    public static function getEntityFqcn(): string { return Work::class; }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Œuvre')->setEntityLabelInPlural('Œuvres')->setSearchFields(['title']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('title', 'Titre');
        yield ChoiceField::new('kind', 'Support')->setChoices(Work::KINDS)
            ->setFormTypeOption('attr.aria-label', 'Support');
        yield TextareaField::new('summary', 'Présentation')->hideOnIndex();
    }
}
