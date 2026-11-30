<?php

namespace App\Controller;

use App\Entity\Users;
use App\Service\ListePreparation;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class PreparationController extends AbstractController
{
    #[Route('/dashboard/preparation.csv', name: 'app_producter_preparation_csv', methods: ['GET'])]
    #[IsGranted('ROLE_PRODUCTER')]
    public function export(ListePreparation $liste): Response
    {
        /** @var Users $utilisateur */
        $utilisateur = $this->getUser();
        $producteur = $utilisateur->getIdProducter()
            ?? throw $this->createAccessDeniedException('Aucun producteur associé à ce compte.');

        $nomFichier = sprintf('preparation-%s.csv', (new \DateTimeImmutable())->format('Y-m-d'));

        return new Response($liste->versCsv($liste->pour($producteur)), Response::HTTP_OK, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $nomFichier),
        ]);
    }
}
