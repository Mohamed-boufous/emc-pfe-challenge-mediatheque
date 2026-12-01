<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;

#[IsGranted(User::ADMIN)]
final class UserCrudController extends CatalogCrudController
{
    public function __construct(private readonly UserPasswordHasherInterface $hasher) {}

    public static function getEntityFqcn(): string { return User::class; }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Compte')->setEntityLabelInPlural('Comptes');
    }

    public function configureActions(Actions $actions): Actions
    {
        return parent::configureActions($actions)->setPermission('index', User::ADMIN)
            ->setPermission('new', User::ADMIN)->setPermission('edit', User::ADMIN);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Nom affiché');
        yield EmailField::new('email', 'Adresse de connexion');
        yield ChoiceField::new('role', 'Rôle')->setChoices([
            'Adhérent' => User::MEMBER, 'Bibliothécaire' => User::LIBRARIAN, 'Administrateur' => User::ADMIN,
        ])->setFormTypeOption('attr.aria-label', 'Rôle');
        yield AssociationField::new('plan', 'Formule')->setRequired(false)
            ->setFormTypeOption('attr.aria-label', 'Formule');

        $new = $pageName === Crud::PAGE_NEW;
        $constraints = [new Assert\Length(min: 12, max: 128)];
        if ($new) {
            $constraints[] = new Assert\NotBlank();
        }
        yield TextField::new('plainPassword', 'Nouveau mot de passe')->onlyOnForms()->setFormType(PasswordType::class)
            ->setRequired($new)->setFormTypeOption('constraints', $constraints);
    }

    public function persistEntity(EntityManagerInterface $em, $entityInstance): void
    {
        $this->hashPassword($entityInstance);
        parent::persistEntity($em, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $em, $entityInstance): void
    {
        $this->hashPassword($entityInstance);
        parent::updateEntity($em, $entityInstance);
    }

    private function hashPassword(User $account): void
    {
        if ($account->plainPassword !== null && $account->plainPassword !== '') {
            $account->setPasswordHash($this->hasher->hashPassword($account, $account->plainPassword));
            $account->plainPassword = null;
        }
    }
}
