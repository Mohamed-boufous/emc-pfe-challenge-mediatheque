<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\MembershipPlan;
use App\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(User::ADMIN)]
final class PlanCrudController extends CatalogCrudController
{
    public static function getEntityFqcn(): string { return MembershipPlan::class; }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Formule')->setEntityLabelInPlural('Formules');
    }

    public function configureActions(Actions $actions): Actions
    {
        return parent::configureActions($actions)->setPermission('index', User::ADMIN)
            ->setPermission('new', User::ADMIN)->setPermission('edit', User::ADMIN);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Formule');
        yield IntegerField::new('maxLoans', 'Prêts simultanés');
        yield IntegerField::new('loanDays', 'Durée en jours');
    }
}
