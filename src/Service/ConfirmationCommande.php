<?php

namespace App\Service;

use App\Entity\Order;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;

final class ConfirmationCommande
{
    public function __construct(private readonly MailerInterface $mailer)
    {
    }

    public function envoyer(Order $commande): void
    {
        $email = (new TemplatedEmail())
            ->from('Les Coteaux <noreply@lescoteaux.fr>')
            ->to($commande->getIdUser()->getEmail())
            ->subject(sprintf('Confirmation de votre commande #%d', $commande->getId()))
            ->htmlTemplate('panier/confirmation.html.twig')
            ->context(['commande' => $commande]);

        $this->mailer->send($email);
    }
}
