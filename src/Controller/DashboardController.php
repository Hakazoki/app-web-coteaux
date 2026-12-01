<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\SubOrder;
use App\Enum\StatusOrder;
use App\Repository\OrderRepository;
use App\Repository\SubOrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    // partie producter

    #[Route('/dashboard', name: 'app_producter_dashboard')]
    public function index(SubOrderRepository $subOrderRepository): Response
    {
        // temp : sécurité pour producteur
        // $this->denyAccessUnlessGranted('ROLE_PRODUCTER');
        //
        // $producter = $this->getUser()->getIdProducter();
        //
        // if (!$producter) {
        //     $this->addFlash('warning', 'Aucun profil producteur associé à votre compte.');
        //     return $this->redirectToRoute('app_home');
        // }
        //
        // $products = $producter->getProducts();
        //
        // $totalStock = 0;
        // $lowStock = 0;
        // foreach ($products as $product) {
        //     $totalStock += $product->getQuantity();
        //     if ($product->getQuantity() < 5) {
        //         $lowStock++;
        //     }
        // }
        //
        // $orderLines = $subOrderRepository->createQueryBuilder('so')
        //     ->join('so.Id_Products', 'p')
        //     ->where('p.Id_Producter = :producter')
        //     ->andWhere('so.status = :pending')
        //     ->setParameter('producter', $producter)
        //     ->setParameter('pending', StatusOrder::PENDING)
        //     ->orderBy('so.id', 'DESC')
        //     ->getQuery()
        //     ->getResult();
        //
        // return $this->render('dashboard/dashboard.html.twig', [
        //     'producter'     => $producter,
        //     'products'      => $products,
        //     'totalProducts' => count($products),
        //     'totalStock'    => $totalStock,
        //     'lowStock'      => $lowStock,
        //     'orderLines'    => $orderLines,
        // ]);

        // temp : données de teste
        return $this->render('dashboard/dashboard.html.twig', [
            'producter'     => null,
            'products'      => [],
            'totalProducts' => 0,
            'totalStock'    => 0,
            'lowStock'      => 0,
            'orderLines'    => [],
        ]);
    }

    #[Route('/dashboard/order-lines/{id}/prepare', name: 'app_producter_order_line_prepare', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function prepareLine(SubOrder $subOrder, EntityManagerInterface $em): Response
    {
        // temp : sécurité pour producteur
        // $this->denyAccessUnlessGranted('ROLE_PRODUCTER');
        //
        // if ($subOrder->getIdProducts()->getIdProducter() !== $this->getUser()->getIdProducter()) {
        //     throw $this->createAccessDeniedException('Cette ligne de commande ne vous concerne pas.');
        // }

        $subOrder->setStatus(StatusOrder::PREPARE); // 'en préparation'
        $em->flush();

        $this->addFlash('success', 'Ligne de commande marquée comme préparée.');

        return $this->redirectToRoute('app_producter_dashboard');
    }

    // partie coordinatrice

    #[Route('/admin/dashboard', name: 'app_admin_dashboard')]
    public function adminDashboard(OrderRepository $orderRepository): Response
    {
        // temp : sécurité pour coordinatrice
        // $this->denyAccessUnlessGranted('ROLE_COORDINATOR');

        // compteurs par statut
        $countByStatus = fn(StatusOrder $status) => $orderRepository->count(['status' => $status]);

        // non retirées = créneau dépassé ET pas retirée/annulée
        $notPickedUp = $orderRepository->createQueryBuilder('o')
            ->where('o.time_slot < :now')
            ->andWhere('o.status NOT IN (:done)')
            ->setParameter('now', new \DateTime())
            ->setParameter('done', [StatusOrder::FINISHED, StatusOrder::CANCELED])
            ->orderBy('o.time_slot', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->render('admin/dashboard.html.twig', [
            'totalOrders'    => $orderRepository->count([]),
            'pendingOrders'  => $countByStatus(StatusOrder::PENDING),
            'finishedOrders' => $countByStatus(StatusOrder::FINISHED),
            'notPickedUp'    => $notPickedUp,
            'recentOrders'   => $orderRepository->findBy([], ['id' => 'DESC'], 10),
        ]);
    }

    #[Route('/admin/orders', name: 'app_admin_orders')]
    public function orders(OrderRepository $orderRepository): Response
    {
        // temp : sécurité pour coordinatrice
        // $this->denyAccessUnlessGranted('ROLE_COORDINATOR');

        return $this->render('admin/orders.html.twig', [
            'orders' => $orderRepository->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/admin/orders/{id}', name: 'app_admin_order_show', requirements: ['id' => '\d+'])]
    public function orderShow(Order $order): Response
    {
        // temp : sécurité pour coordinatrice
        // $this->denyAccessUnlessGranted('ROLE_COORDINATOR');

        return $this->render('admin/order_show.html.twig', [
            'order' => $order,
        ]);
    }

    #[Route('/admin/orders/{id}/pickup', name: 'app_admin_order_pickup', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function orderPickup(Order $order, EntityManagerInterface $em): Response
    {
        // temp : sécurité pour coordinatrice
        // $this->denyAccessUnlessGranted('ROLE_COORDINATOR');

        $order->setStatus(StatusOrder::FINISHED); // 'retiré'
        $em->flush();

        $this->addFlash('success', "Commande #{$order->getId()} marquée comme retirée.");

        return $this->redirectToRoute('app_admin_dashboard');
    }

    #[Route('/admin/pickup-points', name: 'app_admin_pickup_points')]
    public function pickupPoints(): Response
    {
        // temp : sécurité pour coordinatrice
        // $this->denyAccessUnlessGranted('ROLE_COORDINATOR');

        return $this->render('admin/pickup_points.html.twig', [
            'pickupPoints' => [],
        ]);
    }

    #[Route('/admin/slots', name: 'app_admin_slots')]
    public function slots(): Response
    {
        // temp : sécurité pour coordinatrice
        // $this->denyAccessUnlessGranted('ROLE_COORDINATOR');

        return $this->render('admin/slots.html.twig', [
            'slots' => [],
        ]);
    }

    // parti client

    #[Route('/my-orders', name: 'app_my_orders')]
    public function myOrders(OrderRepository $orderRepository): Response
    {
        // temp : sécurité pour client
        // $this->denyAccessUnlessGranted('ROLE_USER');
        //
        // $orders = $orderRepository->findBy(
        //     ['Id_User' => $this->getUser()],
        //     ['time_slot' => 'ASC']
        // );
        //
        // return $this->render('order/my_orders.html.twig', [
        //     'orders' => $orders,
        // ]);

        // temp : données de teste
        return $this->render('order/my_orders.html.twig', [
            'orders' => [],
        ]);
    }
}