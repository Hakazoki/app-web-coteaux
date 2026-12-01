<?php

namespace App\Controller;
use App\Entity\Users;
use App\Entity\Products;
use App\Form\ProductsType;
use App\Repository\ProductsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/products')]
final class ProductsController extends AbstractController
{
    // public seulement le catalogue

        #[Route(name: 'app_products_index', methods: ['GET'])]
    public function index(ProductsRepository $productsRepository): Response
    {
        return $this->render('products/index.html.twig', [
            'products' => $productsRepository->findBy([], ['status' => 'ASC', 'name' => 'ASC']),
        ]);
    }

    #[Route('/{id}', name: 'app_products_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Products $product): Response
    {
        return $this->render('products/show.html.twig', [
            'product' => $product,
        ]);
    }

    // producteur uniquement

    #[Route('/new', name: 'app_products_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_PRODUCTER')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        /** @var Users $user */
        $user = $this->getUser();

        $product = new Products();
        $product->setIdProducter($user->getIdProducter());

        $form = $this->createForm(ProductsType::class, $product);
        $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                $entityManager->persist($product);
                $entityManager->flush();

            return $this->redirectToRoute('app_products_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('products/new.html.twig', [
            'product' => $product,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_products_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_PRODUCTER')]
    public function edit(Request $request, Products $product, EntityManagerInterface $entityManager): Response
    {
        // sécu : uniquement les produits DU producteur en question
        $this->denyAccessUnlessProductOwner($product);

        $form = $this->createForm(ProductsType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_products_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('products/edit.html.twig', [
            'product' => $product,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_products_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_PRODUCTER')]
    public function delete(Request $request, Products $product, EntityManagerInterface $entityManager): Response
    {
        // sécu : uniquement les produits DU producteur en question
        $this->denyAccessUnlessProductOwner($product);

        if ($this->isCsrfTokenValid('delete'.$product->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($product);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_products_index', [], Response::HTTP_SEE_OTHER);
    }

    // vérif propriété
    private function denyAccessUnlessProductOwner(Products $product): void
    {
        /** @var Users $user */
        $user = $this->getUser();

        if ($product->getIdProducter() !== $user->getIdProducter()) {
            throw $this->createAccessDeniedException('Ce produit ne vous appartient pas.');
        }
    }
}