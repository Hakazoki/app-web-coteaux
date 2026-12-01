<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\SubOrder;
use App\Entity\Users;
use App\Enum\StatusOrder;
use App\Exception\TransitionImpossible;
use App\Repository\OrderRepository;
use App\Service\CycleCommande;
use App\Service\ListePreparation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\PickupPoint;
use App\Entity\TimeSlot;
use App\Form\PickupPointType;
use App\Form\TimeSlotType;
use App\Repository\PickupPointRepository;
use App\Repository\TimeSlotRepository;

final class DashboardController extends AbstractController
{
    // partie producter

    #[Route('/dashboard', name: 'app_producter_dashboard')]
    #[IsGranted('ROLE_PRODUCTER')]
    public function index(ListePreparation $listePreparation): Response
    {
        /** @var Users $user */
        $user = $this->getUser();
        $producter = $user->getIdProducter();

        if (!$producter) {
            $this->addFlash('warning', 'Aucun profil producteur associé à votre compte.');
            return $this->redirectToRoute('app_home');
        }

        $products = $producter->getProducts();

        $totalStock = 0;
        $lowStock = 0;
        foreach ($products as $product) {
            $totalStock += $product->getQuantity();
            if ($product->getQuantity() < 5) {
                $lowStock++;
            }
        }

        $orderLines = $listePreparation->pour($producter);

        return $this->render('dashboard/dashboard.html.twig', [
            'producter'     => $producter,
            'products'      => $products,
            'totalProducts' => count($products),
            'totalStock'    => $totalStock,
            'lowStock'      => $lowStock,
            'orderLines'    => $orderLines,
        ]);
    }

    #[Route('/dashboard/order-lines/{id}/prepare', name: 'app_producter_order_line_prepare', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_PRODUCTER')]
    public function prepareLine(SubOrder $subOrder, Request $request, CycleCommande $cycle, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('prepare'.$subOrder->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide, rechargez la page.');
        }

        /** @var Users $user */
        $user = $this->getUser();
        if ($subOrder->getIdProducts()->getIdProducter() !== $user->getIdProducter()) {
            throw $this->createAccessDeniedException('Cette ligne de commande ne vous concerne pas.');
        }

        try {
            $cycle->marquerLignePrete($subOrder);
            $em->flush();
            $this->addFlash('success', StatusOrder::READY === $subOrder->getIdOrder()->getStatus()
                ? sprintf('Ligne préparée : la commande #%d est maintenant prête.', $subOrder->getIdOrder()->getId())
                : 'Ligne de commande marquée comme préparée.');
        } catch (TransitionImpossible $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_producter_dashboard');
    }

    // partie coordinatrice

    #[Route('/admin/dashboard', name: 'app_admin_dashboard')]
    #[IsGranted('ROLE_COORDINATOR')]
    public function adminDashboard(OrderRepository $orderRepository): Response
    {
        // compteurs par statut
        $countByStatus = fn(StatusOrder $status) => $orderRepository->count(['status' => $status]);

        // non retirées = créneau dépassé ET pas retirée/annulée
        $notPickedUp = $orderRepository->createQueryBuilder('o')
            ->join('o.time_slot', 'ts')
            ->where('ts.endAt < :now')
            ->andWhere('o.status NOT IN (:done)')
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('done', [StatusOrder::FINISHED, StatusOrder::CANCELED])
            ->orderBy('ts.endAt', 'ASC')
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
    #[IsGranted('ROLE_COORDINATOR')]
    public function orders(OrderRepository $orderRepository): Response
    {
        return $this->render('admin/orders.html.twig', [
            'orders' => $orderRepository->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/admin/orders/{id}', name: 'app_admin_order_show', requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_COORDINATOR')]
    public function orderShow(Order $order): Response
    {
        return $this->render('admin/order_show.html.twig', [
            'order' => $order,
        ]);
    }

    #[Route('/admin/orders/{id}/pickup', name: 'app_admin_order_pickup', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_COORDINATOR')]
    public function orderPickup(Order $order, Request $request, CycleCommande $cycle, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('pickup'.$order->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide, rechargez la page.');
        }

        try {
            $cycle->enregistrerRetrait($order);
            $em->flush();
            $this->addFlash('success', "Commande #{$order->getId()} marquée comme retirée.");
        } catch (TransitionImpossible $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_admin_dashboard');
    }

    // liste des points de retrait
    #[Route('/admin/pickup-points', name: 'app_admin_pickup_points', methods: ['GET'])]
    #[IsGranted('ROLE_COORDINATOR')]
    public function pickupPoints(PickupPointRepository $pickupPointRepository): Response
    {
        return $this->render('admin/pickup_points.html.twig', [
            'pickupPoints' => $pickupPointRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    // liste des créneaux
    #[Route('/admin/slots', name: 'app_admin_slots', methods: ['GET'])]
    #[IsGranted('ROLE_COORDINATOR')]
    public function slots(TimeSlotRepository $timeSlotRepository): Response
    {
        return $this->render('admin/slots.html.twig', [
            'slots' => $timeSlotRepository->findBy([], ['startAt' => 'ASC']),
        ]);
    }

    // création et modification d'un point de retrait
    #[Route('/admin/pickup-points/new', name: 'app_admin_pickup_point_new', methods: ['GET', 'POST'])]
    #[Route('/admin/pickup-points/{id}/edit', name: 'app_admin_pickup_point_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_COORDINATOR')]
    public function pickupPointForm(?PickupPoint $pickupPoint, Request $request, EntityManagerInterface $em): Response
    {
        $isEdit = null !== $pickupPoint;
        $pickupPoint ??= new PickupPoint();

        $form = $this->createForm(PickupPointType::class, $pickupPoint);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($pickupPoint);
            $em->flush();

            $this->addFlash('success', $isEdit ? 'Point de retrait modifié.' : 'Point de retrait créé.');
            return $this->redirectToRoute('app_admin_pickup_points');
        }

        return $this->render('admin/pickup_point_form.html.twig', [
            'form'   => $form,
            'isEdit' => $isEdit,
        ]);
    }

    // suppression d'un point de retrait
    #[Route('/admin/pickup-points/{id}/delete', name: 'app_admin_pickup_point_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_COORDINATOR')]
    public function pickupPointDelete(PickupPoint $pickupPoint, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete-point'.$pickupPoint->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }

        if (!$pickupPoint->getTimeSlots()->isEmpty()) {
            $this->addFlash('error', "Impossible : des créneaux sont liés à ce point de retrait. Supprimez-les d'abord.");
            return $this->redirectToRoute('app_admin_pickup_points');
        }

        $em->remove($pickupPoint);
        $em->flush();

        $this->addFlash('success', 'Point de retrait supprimé.');
        return $this->redirectToRoute('app_admin_pickup_points');
    }

    // création et modification d'un créneau
    #[Route('/admin/slots/new', name: 'app_admin_slot_new', methods: ['GET', 'POST'])]
    #[Route('/admin/slots/{id}/edit', name: 'app_admin_slot_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_COORDINATOR')]
    public function slotForm(?TimeSlot $slot, Request $request, EntityManagerInterface $em): Response
    {
        $isEdit = null !== $slot;
        $slot ??= new TimeSlot();

        $form = $this->createForm(TimeSlotType::class, $slot);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($slot);
            $em->flush();

            $this->addFlash('success', $isEdit ? 'Créneau modifié.' : 'Créneau créé.');
            return $this->redirectToRoute('app_admin_slots');
        }

        return $this->render('admin/slot_form.html.twig', [
            'form'   => $form,
            'isEdit' => $isEdit,
        ]);
    }

    // suppression d'un créneau
    #[Route('/admin/slots/{id}/delete', name: 'app_admin_slot_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_COORDINATOR')]
    public function slotDelete(TimeSlot $slot, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete-slot'.$slot->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }

        if ($slot->getBookedCount() > 0) {
            $this->addFlash('error', 'Impossible : des commandes sont liées à ce créneau.');
            return $this->redirectToRoute('app_admin_slots');
        }

        $em->remove($slot);
        $em->flush();

        $this->addFlash('success', 'Créneau supprimé.');
        return $this->redirectToRoute('app_admin_slots');
    }

    

    // parti client

    #[Route('/my-orders', name: 'app_my_orders')]
    #[IsGranted('ROLE_USER')]
    public function myOrders(OrderRepository $orderRepository): Response
    {
        
        
        $orders = $orderRepository->findBy(
            ['Id_User' => $this->getUser()],
            ['time_slot' => 'ASC']
         );
        
        return $this->render('order/my_orders.html.twig', [
             'orders' => $orders,
        ]);
    }


}