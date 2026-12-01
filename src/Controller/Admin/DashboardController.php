<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\MembershipPlan;
use App\Entity\Site;
use App\Entity\User;
use App\Entity\Work;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\ColorScheme;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
final class DashboardController extends AbstractDashboardController
{
    public function __construct(private readonly AdminUrlGenerator $urls)
    {
    }

    public function index(): Response
    {
        return $this->redirect($this->urls->setController(WorkCrudController::class)->generateUrl());
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('Médiathèques — administration')
            ->setFaviconPath('favicon.svg')
            ->setDefaultColorScheme(ColorScheme::DARK);
    }

    public function configureCrud(): Crud
    {
        return Crud::new()
            ->overrideTemplate('layout', 'admin/layout.html.twig')
            ->showEntityActionsInlined();
    }

    public function configureAssets(): Assets
    {
        return Assets::new()->addCssFile('/build/admin.css');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToUrl('Retour au catalogue', 'fa fa-arrow-left', $this->generateUrl('catalog'));
        yield MenuItem::linkToUrl('Circulation', 'fa fa-arrows-rotate', $this->generateUrl('staff'));
        yield MenuItem::linkToUrl('Importer par ISBN', 'fa fa-cloud-arrow-down', $this->generateUrl('staff_import'));
        yield MenuItem::linkToCrud('Œuvres', 'fa fa-book', Work::class);
        yield MenuItem::linkToCrud('Éditions', 'fa fa-layer-group', Edition::class);
        yield MenuItem::linkToCrud('Exemplaires', 'fa fa-barcode', Copy::class);
        yield MenuItem::linkToCrud('Sites', 'fa fa-location-dot', Site::class);
        if ($this->isGranted(User::ADMIN)) {
            yield MenuItem::linkToCrud('Formules', 'fa fa-id-card', MembershipPlan::class);
            yield MenuItem::linkToCrud('Comptes', 'fa fa-users', User::class);
        }
    }
}
