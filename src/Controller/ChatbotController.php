<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class ChatbotController extends AbstractController
{
    #[Route('/api/chat', name: 'api_chat', methods: ['POST'])]
    public function chat(
        Request $request,
        HttpClientInterface $httpClient,
        #[Autowire(env: 'LLM_URL')] string $llmUrl,
    ): JsonResponse {
        // 1. Récupérer la question envoyée par le popup
        $data = json_decode($request->getContent(), true);
        $message = trim($data['message'] ?? '');

        if ($message === '') {
            return $this->json(['error' => 'Message vide'], 400);
        }
        $message = mb_substr($message, 0, 500);

        // 2. Construire le prompt
        $prompt = "Tu es l'assistant d'un site de vente de produits agricoles en direct des producteurs. "
            . "Réponds en français, de façon courte et polie.\n\n"
            . "Question du client : " . $message;

        // 3. Interroger le modèle
        try {
            $response = $httpClient->request('POST', $llmUrl . '/v1/chat/completions', [
                'json' => [
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                    'temperature' => 0.6,
                    'max_tokens' => 2048,
                ],
                'timeout' => 120,
            ]);
            $content = $response->toArray()['choices'][0]['message']['content'] ?? '';
        } catch (\Throwable $e) {
            return $this->json(['error' => "L'assistant est indisponible pour le moment."], 503);
        }

        // 4. Retirer la partie "réflexion" <think>...</think>
        if (str_contains($content, '</think>')) {
            $content = substr($content, strrpos($content, '</think>') + strlen('</think>'));
        }
        $reply = trim($content);

        if ($reply === '') {
            $reply = "Désolé, je n'ai pas compris. Pouvez-vous reformuler ?";
        }

        return $this->json(['reply' => $reply]);
    }
}
