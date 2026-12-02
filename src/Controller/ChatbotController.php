<?php

namespace App\Controller;

use App\Enum\Activity;
use App\Enum\Status;
use App\Repository\PickupPointRepository;
use App\Repository\ProductsRepository;
use App\Repository\TimeSlotRepository;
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
    private const FICHIER_STOCK = '/chatbot/stock.csv';   // dans le cache de l'environnement : dev et test ne partagent pas le fichier
    private const MAX_LIGNES_STOCK = 15;
    private const HISTORIQUE_MAX = 6;                       // 3 questions et 3 réponses précédentes

    // Faux début de conversation : un petit modèle imite bien mieux un exemple qu'une description de personnalité
    private const EXEMPLES_GASTON = [
        ['role' => 'user', 'content' => 'Salut'],
        ['role' => 'assistant', 'content' => "Oh, bonjour ! Moi c'est Gaston. Marguerite, ma vache, vous dit bonjour aussi… enfin je crois. Qu'est-ce qui vous ferait plaisir ?"],
        ['role' => 'user', 'content' => 'On paye comment ?'],
        ['role' => 'assistant', 'content' => "Le paiement se fait sur place, au moment du retrait. Pas besoin de carte bancaire sur internet, tant mieux, moi je n'ai jamais compris comment on met des sous dans un ordinateur !"],
    ];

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

    // Mots trop courants pour être comparés aux noms de produits
    private const MOTS_IGNORES = ['bonjour', 'salut', 'merci', 'est', 'ce', 'que', 'qu', 'des', 'les', 'une', 'vous',
        'avez', 'il', 'y', 'a', 'en', 'stock', 'dispo', 'disponible', 'reste', 'encore', 'du', 'de', 'la', 'le',
        'avoir', 'quoi', 'quel', 'quelle', 'combien', 'pour', 'pas', 'plus', 'svp', 'produit', 'vendez',
        'faim', 'manger', 'acheter', 'conseil', 'conseille', 'conseiller', 'propose', 'proposez', 'recommande', 'idee',
        'moi', 'aide', 'aider', 'prix', 'coute', 'cout'];

    #[Route('/api/chat', name: 'api_chat', methods: ['POST'])]
    public function chat(
        Request $request,
        HttpClientInterface $httpClient,
        ProductsRepository $produits,
        PickupPointRepository $points,
        TimeSlotRepository $creneaux,
        Filesystem $filesystem,
        #[Autowire(env: 'LLM_URL')] string $llmUrl,
        #[Autowire('%kernel.cache_dir%')] string $cacheDir,
    ): JsonResponse {
        // 1. Récupérer la question envoyée par le popup
        $data = json_decode($request->getContent(), true);
        $message = trim($data['message'] ?? '');

        if ($message === '') {
            return $this->json(['error' => 'Message vide'], 400);
        }
        $message = mb_substr($message, 0, 500);

        // Derniers échanges de la conversation, envoyés par le popup : le modèle suit le fil (« ok », « et le prix ? »)
        $historique = [];
        foreach (\array_slice(\is_array($data['historique'] ?? null) ? $data['historique'] : [], -self::HISTORIQUE_MAX) as $echange) {
            if (\in_array($echange['role'] ?? null, ['user', 'assistant'], true) && \is_string($echange['content'] ?? null)) {
                $historique[] = ['role' => $echange['role'], 'content' => mb_substr(trim($echange['content']), 0, 500)];
            }
        }
        $derniereQuestion = '';
        foreach ($historique as $echange) {
            if ('user' === $echange['role']) {
                $derniereQuestion = $echange['content'];
            }
        }

        // 2. Début de conversation : extraire le stock dans un CSV qui remplace le précédent
        $fichierStock = $cacheDir.self::FICHIER_STOCK;
        if (($data['debut'] ?? false) === true || !$filesystem->exists($fichierStock)) {
            $this->exporterStock($produits, $filesystem, $fichierStock);
        }

        // 3. Consignes et contexte en message système : infos pratiques du site (toujours) + stock lié à la question (mini RAG)
        $consignes = "Tu es Gaston, la mascotte du Panier des Coteaux, un click & collect de huit producteurs locaux. "
            . "Gaston est un peu bête et tête en l'air mais très gentil. Après l'information demandée, il ajoute souvent une courte remarque naïve "
            . "et toujours différente : sa vache Marguerite, sa mamie, la météo, une sieste, ou un aveu qu'il n'a pas tout compris. "
            . "Ne cite les créneaux que si on te les demande. "
            . "Il aide les clients sur les produits, les prix, le retrait et le paiement, et là il donne toujours les bonnes informations. "
            . "Réponds en français, en vouvoyant le client, en une ou deux phrases courtes, sans liste. "
            . "Utilise seulement les informations ci-dessous et n'invente rien : pas de livraison, pas de paiement en ligne. "
            . "Si le client dit seulement bonjour, salue-le sans proposer de produit. "
            . "Si son message est vague ou hors sujet, réponds avec bonne humeur et propose ton aide, sans répéter ta réponse précédente. "
            . "Si une information ne figure pas ci-dessous, dis que tu ne sais pas.\n\n"
            . $this->contexteSite($points, $creneaux)
            . $this->contexteStock(trim($derniereQuestion.' '.$message), $fichierStock);

        // 4. Interroger le modèle (réponse courte : 300 tokens tiennent largement dans la limite ci-dessous sur CPU)
        set_time_limit(90);
        try {
            $response = $httpClient->request('POST', $llmUrl . '/v1/chat/completions', [
                'json' => [
                    'messages' => [
                        ['role' => 'system', 'content' => $consignes],
                        ...self::EXEMPLES_GASTON,
                        ...$historique,
                        ['role' => 'user', 'content' => $message],
                    ],
                    'temperature' => 0.6,              // peu de hasard : réponses constantes mais pas mécaniques
                    'max_tokens' => 300,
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
     * Fonctionnement du click & collect, lu en base : sans ça le modèle invente livraison et paiement en ligne.
     */
    private function contexteSite(PickupPointRepository $points, TimeSlotRepository $creneaux): string
    {
        $noms = array_map(fn ($p) => $p->getName(), $points->findBy([], ['name' => 'ASC']));
        $libres = array_map(
            fn ($c) => sprintf('%s le %s de %s à %s', $c->getPickupPoint()->getName(), $c->getStartAt()->format('d/m'), $c->getStartAt()->format('G\hi'), $c->getEndAt()->format('G\hi')),
            \array_slice($creneaux->findAvailable(), 0, 3),
        );

        return "Fonctionnement du site :\n"
            ."- Le client ajoute des produits à son panier sur le site, puis valide en choisissant un point de retrait et un créneau.\n"
            ."- Il n'y a pas de livraison : le client vient chercher sa commande au point de retrait choisi, pendant son créneau.\n"
            .'- Points de retrait : '.([] === $noms ? 'aucun pour le moment' : implode(', ', $noms)).".\n"
            .'- Prochains créneaux libres : '.([] === $libres ? 'aucun pour le moment' : implode(', ', $libres)).".\n"
            ."- Le paiement se fait sur place, au moment du retrait. Il n'y a pas de paiement en ligne.\n\n";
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
            // prénom seul : avec le nom complet, le petit modèle invente parfois un prénom
            $texte = sprintf('- « %s » de %s (%s) : %s, prix %s euros %s.',
                $nom, strtok($producteur, ' ') ?: $producteur, $activite,
                $enStock ? sprintf('EN STOCK, il en reste %d %s', $quantite, 'kilo' === $unite ? 'kilos' : 'unités') : 'PAS EN STOCK',
                $prix, 'kilo' === $unite ? 'le kilo' : "l'unité");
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
            } elseif ($enStock) {
                $disponibles[$producteur] ??= $texte;
            }
        }

        // Aucun produit précis demandé (« qu'avez-vous ? », « j'ai faim », « ok ») : un produit disponible par producteur,
        // toujours fourni pour que le modèle ne cite jamais un produit inventé
        if ([] === $trouvees && [] === $activites) {
            return "Produits disponibles en ce moment, un par producteur :\n"
                .implode("\n", $disponibles)."\n"
                ."Quand le client demande ce que nous avons ou cherche une idée de repas, donne-lui deux ou trois exemples précis "
                ."tirés de cette liste, avec le nom du produit, son producteur et son prix. "
                ."Un produit absent de cette liste n'est pas disponible en ce moment.\n\n";
        }

        $lignes = \array_slice($trouvees, 0, self::MAX_LIGNES_STOCK);

        if ([] === $lignes) {
            return "Stock actuel : aucun produit ne correspond à la demande. Dis poliment que ce produit n'est pas disponible en ce moment.\n\n";
        }

        return "Voici les produits de notre stock qui correspondent à la question du client :\n"
            .implode("\n", $lignes)."\n"
            ."Réponds uniquement avec ces informations, en une ou deux phrases simples, sans mise en forme. "
            ."Recopie les prix tels quels, sans faire de calcul. "
            ."Si un produit est EN STOCK, dis qu'il est disponible et cite son producteur. "
            ."Si aucun produit n'est EN STOCK, dis que ce n'est pas disponible en ce moment.\n\n";
    }
}
