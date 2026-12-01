<?php

namespace App\Controller;

use App\Enum\Activity;
use App\Enum\Status;
use App\Repository\ProductsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

use function Symfony\Component\String\u;

class ChatbotController extends AbstractController
{
    private const FICHIER_STOCK = '/var/chatbot/stock.csv';
    private const MAX_LIGNES_STOCK = 15;

    // Mots de la question (sans accent, au singulier) => activité du producteur concerné
    private const MOTS_ACTIVITE = [
        'vin' => Activity::WINE, 'vigneron' => Activity::WINE, 'bouteille' => Activity::WINE,
        'fromage' => Activity::CHEESE, 'fromager' => Activity::CHEESE,
        'poulet' => Activity::CHICKEN, 'volaille' => Activity::CHICKEN, 'oeuf' => Activity::CHICKEN,
        'jus' => Activity::JUICE, 'pomme' => Activity::JUICE, 'cidre' => Activity::JUICE,
        'miel' => Activity::HONEY, 'apiculteur' => Activity::HONEY, 'apicultrice' => Activity::HONEY,
        'pain' => Activity::BREAD, 'baguette' => Activity::BREAD, 'boulanger' => Activity::BREAD,
        'legume' => Activity::VEGETABLE, 'tomate' => Activity::VEGETABLE, 'salade' => Activity::VEGETABLE,
        'carotte' => Activity::VEGETABLE, 'courgette' => Activity::VEGETABLE, 'poireau' => Activity::VEGETABLE,
        'patate' => Activity::VEGETABLE, 'maraicher' => Activity::VEGETABLE,
        'herbe' => Activity::HERB, 'plante' => Activity::HERB, 'tisane' => Activity::HERB,
    ];

    // Mots qui indiquent une question sur le stock en général
    private const MOTS_STOCK = ['stock', 'dispo', 'disponible', 'reste', 'produit', 'vendez', 'avez'];

    // Mots trop courants pour être comparés aux noms de produits
    private const MOTS_IGNORES = ['bonjour', 'salut', 'merci', 'est', 'ce', 'que', 'qu', 'des', 'les', 'une', 'vous',
        'avez', 'il', 'y', 'a', 'en', 'stock', 'dispo', 'disponible', 'reste', 'encore', 'du', 'de', 'la', 'le',
        'avoir', 'quoi', 'quel', 'quelle', 'combien', 'pour', 'pas', 'plus', 'svp', 'produit', 'vendez'];

    #[Route('/api/chat', name: 'api_chat', methods: ['POST'])]
    public function chat(
        Request $request,
        HttpClientInterface $httpClient,
        ProductsRepository $produits,
        Filesystem $filesystem,
        #[Autowire(env: 'LLM_URL')] string $llmUrl,
        #[Autowire('%kernel.project_dir%')] string $projectDir,
    ): JsonResponse {
        // 1. Récupérer la question envoyée par le popup
        $data = json_decode($request->getContent(), true);
        $message = trim($data['message'] ?? '');

        if ($message === '') {
            return $this->json(['error' => 'Message vide'], 400);
        }
        $message = mb_substr($message, 0, 500);

        // 2. Début de conversation : extraire le stock dans un CSV qui remplace le précédent
        $fichierStock = $projectDir.self::FICHIER_STOCK;
        if (($data['debut'] ?? false) === true || !$filesystem->exists($fichierStock)) {
            $this->exporterStock($produits, $filesystem, $fichierStock);
        }

        // 3. Construire le prompt, avec les lignes du stock qui concernent la question (mini RAG)
        $prompt = "Tu es l'assistant d'un site de vente de produits agricoles en direct des producteurs. "
            . "Réponds en français, de façon courte et polie.\n\n"
            . $this->contexteStock($message, $fichierStock)
            . "Question du client : " . $message;

        // 4. Interroger le modèle (~28 tokens/s sur CPU : 1024 tokens tiennent dans la limite ci-dessous)
        set_time_limit(90);
        try {
            $response = $httpClient->request('POST', $llmUrl . '/v1/chat/completions', [
                'json' => [
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                    'temperature' => 0.6,
                    'max_tokens' => 1024,
                ],
                'timeout' => 80,
            ]);
            $content = $response->toArray()['choices'][0]['message']['content'] ?? '';
        } catch (\Throwable $e) {
            return $this->json(['error' => "L'assistant est indisponible pour le moment."], 503);
        }

        // 5. Retirer la partie "réflexion" <think>...</think>
        if (str_contains($content, '</think>')) {
            $content = substr($content, strrpos($content, '</think>') + strlen('</think>'));
        } elseif (str_contains($content, '<think>')) {
            $content = '';                                    // coupé en pleine réflexion : pas de réponse exploitable
        }
        // Le widget affiche du texte brut : on retire le gras Markdown que le modèle ajoute parfois
        $reply = trim(str_replace('**', '', $content));

        if ($reply === '') {
            $reply = "Désolé, je n'ai pas compris. Pouvez-vous reformuler ?";
        }

        return $this->json(['reply' => $reply]);
    }

    /**
     * Écrit tout le stock dans le CSV. dumpFile() écrit dans un fichier temporaire puis le renomme :
     * un autre utilisateur ne lit jamais un fichier à moitié écrit.
     */
    private function exporterStock(ProductsRepository $produits, Filesystem $filesystem, string $fichier): void
    {
        $csv = fopen('php://temp', 'r+');
        fputcsv($csv, ['produit', 'producteur', 'activite', 'quantite', 'unite', 'prix_euros', 'statut'], ';', '"', '');

        foreach ($produits->findAll() as $produit) {
            $producteur = $produit->getIdProducter();
            fputcsv($csv, [
                $produit->getName(),
                trim(($producteur?->getFirstName() ?? '').' '.($producteur?->getLastName() ?? '')),
                $producteur?->getActivity()->value ?? '',
                (int) $produit->getQuantity(),
                $produit->getPricingType()->value,
                number_format((float) $produit->getPrice(), 2, ',', ''),
                $produit->getStatus()->value,
            ], ';', '"', '');
        }

        rewind($csv);
        $filesystem->dumpFile($fichier, stream_get_contents($csv));
        fclose($csv);
    }

    /**
     * Lit le CSV et ne garde que les lignes utiles à la question, pour que le petit modèle n'ait que peu de texte à lire.
     */
    private function contexteStock(string $message, string $fichier): string
    {
        // mots sans accent, en minuscules et sans « s » ou « x » final (tomates => tomate)
        $racine = fn (string $mot) => strlen($mot) > 3 ? rtrim($mot, 'sx') : $mot;
        $mots = array_map($racine, preg_split('/[^a-z]+/', u($message)->ascii()->lower()->toString(), -1, PREG_SPLIT_NO_EMPTY));
        $activites = array_values(array_unique(array_map(
            fn (string $mot) => self::MOTS_ACTIVITE[$mot]->value,
            array_filter($mots, fn (string $mot) => isset(self::MOTS_ACTIVITE[$mot])),
        )));
        $motsProduit = array_diff($mots, array_map($racine, self::MOTS_IGNORES), array_keys(self::MOTS_ACTIVITE));
        $questionStock = [] !== $activites || [] !== array_intersect($mots, array_map($racine, self::MOTS_STOCK));

        $fichierCsv = new \SplFileObject($fichier);
        $fichierCsv->setFlags(\SplFileObject::READ_CSV | \SplFileObject::SKIP_EMPTY | \SplFileObject::READ_AHEAD);
        $fichierCsv->setCsvControl(';', '"', '');

        $entete = null;
        $trouvees = [];
        $disponibles = [];
        foreach ($fichierCsv as $ligne) {
            if (null === $entete) {
                $entete = $ligne;
                continue;
            }
            [$nom, $producteur, $activite, $quantite, $unite, $prix, $statut] = $ligne;
            $enStock = Status::DISPO->value === $statut && (int) $quantite > 0;
            $unite = 'kilogram' === $unite ? 'kilo' : 'unité';

            // Une phrase par produit : le petit modèle comprend mieux qu'un tableau CSV
            $texte = sprintf('- « %s » du producteur %s (%s) : %s, prix %s euros le %s.',
                $nom, $producteur, $activite,
                $enStock ? sprintf('EN STOCK, il en reste %d %s', $quantite, 'kilo' === $unite ? 'kilos' : 'unités') : 'PAS EN STOCK',
                $prix, $unite);
            $nomNormalise = u($nom)->ascii()->lower()->toString();

            $correspond = \in_array($activite, $activites, true);
            foreach ($motsProduit as $mot) {
                $correspond = $correspond || (strlen($mot) > 3 && str_contains($nomNormalise, $mot));
            }

            if ($correspond) {
                // Produits en stock d'abord, pour qu'ils ne soient pas coupés par la limite de lignes
                if ($enStock) {
                    array_unshift($trouvees, $texte);
                } else {
                    $trouvees[] = $texte;
                }
                $questionStock = true;
            } elseif ($enStock) {
                $disponibles[] = $texte;
            }
        }

        if (!$questionStock) {
            return '';
        }

        // Rien de précis demandé (ex : « qu'avez-vous en stock ? ») : on montre les produits disponibles
        $lignes = [] !== $trouvees || [] !== $activites ? $trouvees : $disponibles;
        $lignes = \array_slice($lignes, 0, self::MAX_LIGNES_STOCK);

        if ([] === $lignes) {
            return "Stock actuel : aucun produit ne correspond à la demande. Dis poliment que ce produit n'est pas disponible en ce moment.\n\n";
        }

        return "Voici les produits de notre stock qui correspondent à la question du client :\n"
            .implode("\n", $lignes)."\n"
            ."Réponds uniquement avec ces informations, en une ou deux phrases simples, sans mise en forme. "
            ."Recopie les prix tels quels, sans faire de calcul. "
            ."Si un produit est EN STOCK, dis qu'il est disponible et cite le prénom de son producteur. "
            ."Si aucun produit n'est EN STOCK, dis que ce n'est pas disponible en ce moment.\n\n";
    }
}
