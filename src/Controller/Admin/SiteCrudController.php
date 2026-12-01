<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Site;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class SiteCrudController extends CatalogCrudController
{
    public static function getEntityFqcn(): string { return Site::class; }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Site')->setEntityLabelInPlural('Sites');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('code', 'Code du site');
        yield TextField::new('name', 'Nom');
        yield TextField::new('address', 'Adresse');
    }
}
