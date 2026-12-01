<?php

namespace App\Controller;

use App\Entity\Users;
use App\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class OrderHistoryController extends AbstractController
{
    #[Route('/mes-commandes', name: 'app_order_history', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(OrderRepository $orderRepository): Response
    {
        $user = $this->getUser();

        if (!$user instanceof Users) {
            throw $this->createAccessDeniedException();
        }

        $orders = $orderRepository->findHistoryByUser($user);

        return $this->render('order_history/index.html.twig', [
            'orders' => $orders,
        ]);
    }
}