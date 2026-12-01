<?php

namespace App\Controller;

use App\Repository\ProductsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{   
    #[Route('/', name : 'app_root')]
    public function root(): RedirectResponse
    {
        return $this->redirectToRoute('app_home');
    }
    #[Route('/home', name: 'app_home')]
    public function home(ProductsRepository $products): Response
    {
        return $this->render('home/home.html.twig', [
            'carouselProducts' => $products->findRandomWithImages(),
        ]);
    }
    #[Route('/about', name : 'app_about')]
    public function about(): Response
    {
        return $this->render('home/about.html.twig');
    }
    #[Route('/legale', name: 'legale')]
    public function legale(): Response
    {
        return $this->render('home/legale.html.twig');
    }
    #[Route('/cgv', name: 'cgv')]
    public function cgv(): Response
    {
        return $this->render('home/cgv.html.twig');
    }
}
