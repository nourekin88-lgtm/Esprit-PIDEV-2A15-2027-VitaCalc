<?php
declare(strict_types=1);

/** Règles de livraison du Mini Shop : modes, frais, délais et étape d'une commande selon l'heure. */
final class Livraison
{
    public const MODES = [
        'standard' => ['label' => 'Standard', 'heures' => 72, 'frais' => 7.0, 'delai' => '3 jours', 'icone' => 'box'],
        'express' => ['label' => 'Express', 'heures' => 24, 'frais' => 14.0, 'delai' => '24 h', 'icone' => 'energy'],
        'relais' => ['label' => 'Point relais', 'heures' => 48, 'frais' => 0.0, 'delai' => '48 h', 'icone' => 'pin'],
    ];

    /** Livraison standard offerte au-delà de ce montant de produits (TND). */
    public const GRATUIT_DES = 150.0;

    /** Gouvernorat => zone tarifaire (1 : Grand Tunis, 2 : Nord, Centre et Sahel, 3 : Sud et intérieur). */
    public const GOUVERNORATS = [
        'Tunis' => 1, 'Ariana' => 1, 'Ben Arous' => 1, 'La Manouba' => 1,
        'Nabeul' => 2, 'Zaghouan' => 2, 'Bizerte' => 2, 'Béja' => 2, 'Jendouba' => 2, 'Le Kef' => 2, 'Siliana' => 2,
        'Sousse' => 2, 'Monastir' => 2, 'Mahdia' => 2, 'Sfax' => 2, 'Kairouan' => 2, 'Kasserine' => 2, 'Sidi Bouzid' => 2,
        'Gabès' => 3, 'Médenine' => 3, 'Tataouine' => 3, 'Gafsa' => 3, 'Tozeur' => 3, 'Kébili' => 3,
    ];

    /** Tarifs (TND) par zone et par mode, et heures ajoutées au délai de base. */
    public const ZONES = [
        1 => ['standard' => 7.0, 'express' => 14.0, 'relais' => 0.0, 'extra' => 0],
        2 => ['standard' => 9.0, 'express' => 16.0, 'relais' => 3.0, 'extra' => 24],
        3 => ['standard' => 12.0, 'express' => 20.0, 'relais' => 5.0, 'extra' => 48],
    ];

    /** Numéro WhatsApp de la boutique (format international sans « + »). À remplacer dans config/shop.local.php. */
    public const WHATSAPP_PAR_DEFAUT = '21620000000';

    /** @var array<string, mixed>|null */
    private static ?array $reglages = null;

    /**
     * Réglages locaux facultatifs : config/shop.local.php, par exemple
     * return ['whatsapp' => '21698123456', 'relais' => ['Sfax' => ['Relais Sfax – Route de Tunis']]];
     *
     * @return array<string, mixed>
     */
    public static function reglages(): array
    {
        if (self::$reglages === null) {
            $file = __DIR__ . '/../../config/shop.local.php';
            $loaded = is_file($file) ? include $file : [];
            self::$reglages = is_array($loaded) ? $loaded : [];
        }
        return self::$reglages;
    }

    public static function zone(?string $gouvernorat): int
    {
        return self::GOUVERNORATS[$gouvernorat ?? ''] ?? 1;
    }

    /** Tarifs d'une zone pour tous les modes (affichage et calcul côté navigateur). */
    public static function tarifs(?string $gouvernorat): array
    {
        return self::ZONES[self::zone($gouvernorat)];
    }

    /** Délai en heures d'un mode de livraison vers un gouvernorat. */
    public static function heures(string $mode, ?string $gouvernorat = null): int
    {
        return (int) (self::MODES[$mode]['heures'] ?? 72) + (int) self::tarifs($gouvernorat)['extra'];
    }

    /**
     * Points relais d'un gouvernorat. Sans réglage local, un point « centre-ville » par défaut est proposé.
     *
     * @return list<string>
     */
    public static function pointsRelais(string $gouvernorat): array
    {
        if (!isset(self::GOUVERNORATS[$gouvernorat])) {
            return [];
        }
        $custom = self::reglages()['relais'][$gouvernorat] ?? null;
        if (is_array($custom) && $custom !== []) {
            return array_values(array_map('strval', $custom));
        }
        return ['Point relais ' . $gouvernorat . ' – centre-ville'];
    }

    /** Numéro au format international sans « + » (8 chiffres tunisiens => 216…), ou '' s'il est inutilisable. */
    public static function telephoneIntl(string $telephone): string
    {
        $digits = preg_replace('/\D+/', '', $telephone) ?? '';
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (strlen($digits) === 8) {
            $digits = '216' . $digits;
        }
        return strlen($digits) >= 10 && strlen($digits) <= 15 ? $digits : '';
    }

    public static function whatsappBoutique(): string
    {
        $number = self::telephoneIntl((string) (self::reglages()['whatsapp'] ?? self::WHATSAPP_PAR_DEFAUT));
        return $number !== '' ? $number : self::WHATSAPP_PAR_DEFAUT;
    }

    public static function lienWhatsapp(string $numero, string $texte): string
    {
        return 'https://wa.me/' . $numero . '?text=' . rawurlencode($texte);
    }

    /** @param array<string, mixed> $order commande avec ses lignes (Commande::orders) */
    private static function resume(array $order): string
    {
        $lignes = [];
        foreach ($order['lignes'] ?? [] as $ligne) {
            $lignes[] = '• ' . $ligne['nom'] . ' × ' . (int) $ligne['quantite'];
        }
        $total = number_format((float) ($order['total'] ?? 0), 2, ',', ' ');
        return implode("\n", $lignes) . "\nTotal à payer à la livraison : " . $total . ' TND'
            . "\nLivraison : " . (self::MODES[$order['mode']]['label'] ?? $order['mode']) . ' – '
            . trim(($order['adresse'] ?? '') . ', ' . ($order['ville'] ?? ''), ', ');
    }

    /** Message de confirmation envoyé au client quand l'administrateur valide sa commande. */
    public static function messageConfirmation(array $order): string
    {
        $arrivee = self::date((int) strtotime((string) ($order['date_livraison_prevue'] ?? 'now')));
        return 'Bonjour ' . ($order['nom_client'] ?: '') . " 👋\nVitaCalc : votre commande " . $order['reference'] . " est confirmée ✅\n"
            . self::resume($order) . "\nLivraison prévue : " . $arrivee
            . "\nPaiement en espèces à la réception. Merci de votre confiance !";
    }

    /** Lien WhatsApp vers le téléphone du client avec le message de confirmation ('' si le numéro est inutilisable). */
    public static function lienConfirmationBoutique(array $order): string
    {
        $numero = self::telephoneIntl((string) ($order['telephone'] ?? ''));
        return $numero === '' ? '' : self::lienWhatsapp($numero, self::messageConfirmation($order));
    }

    /** Dernière erreur d'un envoi automatique (HTTP, réponse du fournisseur ou configuration manquante). */
    private static string $erreur = '';

    public static function derniereErreur(): string
    {
        return self::$erreur;
    }

    /** Appel JSON d'une API de messagerie : true si le fournisseur répond 2xx, sinon l'erreur est gardée. */
    private static function appelApi(string $url, array $entetes, array $donnees): bool
    {
        if (!function_exists('curl_init')) {
            self::$erreur = 'L’extension PHP curl n’est pas activée (XAMPP : décommenter extension=curl dans php.ini).';
            return false;
        }
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => array_merge($entetes, ['Content-Type: application/json', 'Accept: application/json']),
            CURLOPT_POSTFIELDS => json_encode($donnees, JSON_UNESCAPED_UNICODE),
        ]);
        $reponse = curl_exec($curl);
        $code = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $probleme = curl_error($curl);
        curl_close($curl);
        if ($code >= 200 && $code < 300) {
            return true;
        }
        self::$erreur = $probleme !== '' ? 'Connexion impossible : ' . $probleme
            : 'HTTP ' . $code . ' – ' . mb_substr(trim((string) $reponse), 0, 300);
        return false;
    }

    /**
     * WhatsApp Business (API Cloud de Meta) : la boutique écrit sous son propre nom vérifié (« VitaCalc »).
     * Réglage : 'whatsapp_api' => ['token' => '…', 'phone_id' => '…', 'template' => ['name' => 'commande_confirmee', 'lang' => 'fr']].
     * Avec 'template', le message est un modèle approuvé par Meta (obligatoire pour écrire le premier) dont le corps
     * reçoit, dans l'ordre : {{1}} nom, {{2}} référence, {{3}} total, {{4}} date de livraison. Sans 'template', texte libre
     * (accepté seulement dans les 24 h qui suivent un message du client).
     *
     * @param array<string, mixed>|null $order
     */
    public static function envoyerWhatsapp(string $numero, string $texte, ?array $order = null): bool
    {
        $api = self::reglages()['whatsapp_api'] ?? null;
        if ($numero === '' || !is_array($api) || empty($api['token']) || empty($api['phone_id'])) {
            return false;
        }
        $message = ['messaging_product' => 'whatsapp', 'to' => $numero];
        $modele = $api['template'] ?? null;
        if (is_array($modele) && !empty($modele['name']) && $order !== null) {
            $arrivee = self::date((int) strtotime((string) ($order['date_livraison_prevue'] ?? 'now')));
            $valeurs = [
                (string) (($order['nom_client'] ?? '') ?: 'client'), (string) $order['reference'],
                number_format((float) ($order['total'] ?? 0), 2, ',', ' ') . ' TND', $arrivee,
            ];
            $message += ['type' => 'template', 'template' => [
                'name' => (string) $modele['name'], 'language' => ['code' => (string) ($modele['lang'] ?? 'fr')],
                'components' => [['type' => 'body', 'parameters' => array_map(
                    static fn (string $valeur): array => ['type' => 'text', 'text' => $valeur], $valeurs
                )]],
            ]];
        } else {
            $message += ['type' => 'text', 'text' => ['body' => $texte]];
        }
        return self::appelApi(
            'https://graph.facebook.com/v19.0/' . rawurlencode((string) $api['phone_id']) . '/messages',
            ['Authorization: Bearer ' . $api['token']],
            $message
        );
    }

    /** Version courte, sans emoji, pour un SMS signé du nom de la boutique. */
    public static function messageSms(array $order): string
    {
        $arrivee = self::date((int) strtotime((string) ($order['date_livraison_prevue'] ?? 'now')));
        return 'VitaCalc : votre commande ' . $order['reference'] . ' est confirmee. Total a payer a la livraison : '
            . number_format((float) ($order['total'] ?? 0), 2, ',', ' ') . ' TND. Livraison prevue : ' . $arrivee . '. Merci !';
    }

    /**
     * SMS signé du nom de la boutique (identifiant d'expéditeur alphanumérique, comme Glovo ou Yassir) via Infobip, si
     * config/shop.local.php contient 'sms' => ['base_url' => 'xxxx.api.infobip.com', 'api_key' => '…', 'sender' => 'VitaCalc'].
     */
    public static function envoyerSms(string $numero, string $texte): bool
    {
        $sms = self::reglages()['sms'] ?? null;
        if ($numero === '' || !is_array($sms) || empty($sms['base_url']) || empty($sms['api_key'])) {
            return false;
        }
        return self::appelApi(
            'https://' . preg_replace('#^https?://#', '', rtrim((string) $sms['base_url'], '/')) . '/sms/2/text/advanced',
            ['Authorization: App ' . $sms['api_key']],
            ['messages' => [[
                'from' => (string) ($sms['sender'] ?? 'VitaCalc'),
                'destinations' => [['to' => $numero]],
                'text' => $texte,
            ]]]
        );
    }

    /**
     * E-mail dont l'expéditeur affiché est « VitaCalc », si config/shop.local.php contient
     * 'email' => ['from' => 'no-reply@votre-domaine.tn', 'nom' => 'VitaCalc'] et que le serveur sait envoyer des e-mails.
     */
    public static function envoyerEmail(string $destinataire, string $sujet, string $texte): bool
    {
        $email = self::reglages()['email'] ?? null;
        $from = is_array($email) ? (string) ($email['from'] ?? '') : '';
        if (!filter_var($destinataire, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)
            || preg_match('/[\r\n]/', $from . $destinataire)) {
            return false;
        }
        $nom = preg_replace('/[\r\n"<>]+/', '', (string) ($email['nom'] ?? 'VitaCalc')) ?: 'VitaCalc';
        $entetes = "From: =?UTF-8?B?" . base64_encode($nom) . "?= <$from>\r\nReply-To: $from\r\n"
            . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
        $ok = @mail($destinataire, '=?UTF-8?B?' . base64_encode($sujet) . '?=', $texte, $entetes);
        if (!$ok) {
            self::$erreur = 'E-mail non envoyé : le serveur n’est pas configuré pour envoyer des e-mails (sendmail/SMTP dans php.ini).';
        }
        return $ok;
    }

    /** Vrai si un canal externe (WhatsApp Business, SMS ou e-mail) est configuré dans config/shop.local.php. */
    public static function canalExterneConfigure(): bool
    {
        $r = self::reglages();
        return !empty($r['sms']['api_key']) || !empty($r['whatsapp_api']['token']) || !empty($r['email']['from']);
    }

    /**
     * Envoie la confirmation au nom de la boutique « VitaCalc » sur les canaux externes configurés :
     * WhatsApp Business (sinon SMS signé) vers le téléphone du client, et e-mail vers son adresse.
     * La notification dans l'espace client est créée à part (classe Notification).
     *
     * @return list<string> canaux réussis parmi 'whatsapp', 'sms', 'email'
     */
    public static function envoyerConfirmation(array $order, ?string $email = null): array
    {
        self::$erreur = '';
        $canaux = [];
        $numero = self::telephoneIntl((string) ($order['telephone'] ?? ''));
        if ($numero !== '') {
            if (self::envoyerWhatsapp($numero, self::messageConfirmation($order), $order)) {
                $canaux[] = 'whatsapp';
            } elseif (self::envoyerSms($numero, self::messageSms($order))) {
                $canaux[] = 'sms';
            }
        }
        if ($email !== null && $email !== '' && self::envoyerEmail($email, 'Votre commande ' . $order['reference'] . ' est confirmée', self::messageConfirmation($order))) {
            $canaux[] = 'email';
        }
        return $canaux;
    }

    /**
     * Pour atteindre la livraison offerte : produits (1 à 3 unités) dont le prix après remise membre couvre l'écart
     * en dépassant le moins possible. Si aucun produit ne suffit seul, propose le plus cher en quantité maximale.
     *
     * @param list<array<string, mixed>> $catalogue lignes de la table produit
     * @return list<array{id: int, nom: string, quantite: int, total: float, depasse: float, complet: bool, image: string}>
     */
    public static function suggestions(array $catalogue, float $ecart, float $tauxMembre, int $max = 3): array
    {
        if ($ecart <= 0) {
            return [];
        }
        $meilleurs = [];
        $repli = null;
        foreach ($catalogue as $produit) {
            $stock = (int) $produit['quantite_stock'];
            $prix = (float) $produit['prix'];
            if ($stock < 1 || $prix <= 0) {
                continue;
            }
            $unite = Pack::net($prix, $tauxMembre);
            $choix = null;
            for ($quantite = 1; $quantite <= min(3, $stock); $quantite++) {
                $total = round($unite * $quantite, 2);
                if ($total + 0.005 >= $ecart) {
                    $choix = ['quantite' => $quantite, 'total' => $total];
                    break;
                }
            }
            $ligne = [
                'id' => (int) $produit['id_produit'], 'nom' => (string) $produit['nom'],
                'image' => Showcase::productImage((string) $produit['nom']),
            ];
            if ($choix !== null) {
                $meilleurs[] = $ligne + $choix + ['depasse' => round($choix['total'] - $ecart, 2), 'complet' => true];
            } else {
                $quantite = min(3, $stock);
                $total = round($unite * $quantite, 2);
                if ($repli === null || $total > $repli['total']) {
                    $repli = $ligne + ['quantite' => $quantite, 'total' => $total, 'depasse' => 0.0, 'complet' => false];
                }
            }
        }
        usort($meilleurs, static fn (array $a, array $b): int => [$a['depasse'], $a['quantite']] <=> [$b['depasse'], $b['quantite']]);
        $meilleurs = array_slice($meilleurs, 0, $max);
        return $meilleurs !== [] ? $meilleurs : ($repli !== null ? [$repli] : []);
    }

    /** Part du délai écoulée à partir de laquelle la commande passe en préparation, puis en expédition. */
    public const PREPARATION = 0.12;
    public const EXPEDITION = 0.45;

    public const ETAPES = [
        'confirmee' => 'Confirmée',
        'preparation' => 'En préparation',
        'expediee' => 'Expédiée',
        'livree' => 'Livrée',
    ];

    /** $seuil : montant dès lequel la livraison standard est offerte (il baisse avec le niveau de fidélité). */
    public static function frais(string $mode, float $sousTotal, float $seuil = self::GRATUIT_DES, ?string $gouvernorat = null): float
    {
        if (!isset(self::MODES[$mode])) {
            return 0.0;
        }
        if ($mode === 'standard' && $sousTotal >= $seuil) {
            return 0.0;
        }
        return (float) self::tarifs($gouvernorat)[$mode];
    }

    /**
     * Étape d'une commande à l'instant $now (secondes UNIX).
     *
     * @param array{statut: string, date_commande: string, date_livraison_prevue: string} $order
     * @return array{cle: string, libelle: string, progression: float, reste: int, debut: int, fin: int, rang: int}
     */
    public static function etape(array $order, int $now): array
    {
        $debut = (int) strtotime($order['date_commande']);
        $fin = max($debut + 1, (int) strtotime($order['date_livraison_prevue']));
        $reste = max(0, $fin - $now);
        $progression = max(0.0, min(1.0, ($now - $debut) / ($fin - $debut)));

        if ($order['statut'] === 'annulee') {
            $cle = 'annulee';
        } elseif ($order['statut'] === 'livree' || $progression >= 1.0) {
            $cle = 'livree';
            $progression = 1.0;
            $reste = 0;
        } elseif ($progression >= self::EXPEDITION) {
            $cle = 'expediee';
        } elseif ($progression >= self::PREPARATION) {
            $cle = 'preparation';
        } else {
            $cle = 'confirmee';
        }

        return [
            'cle' => $cle,
            'libelle' => $cle === 'annulee' ? 'Annulée' : self::ETAPES[$cle],
            'progression' => $progression,
            'reste' => $reste,
            'debut' => $debut,
            'fin' => $fin,
            'rang' => (int) array_search($cle, array_keys(self::ETAPES), true),
        ];
    }

    /** Date lisible en français : « jeu. 28 nov. à 14:30 ». */
    public static function date(int $timestamp): string
    {
        $jours = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
        $mois = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
        return $jours[(int) date('w', $timestamp)] . ' ' . date('j', $timestamp) . ' '
            . $mois[(int) date('n', $timestamp) - 1] . ' à ' . date('H:i', $timestamp);
    }

    /** Durée restante en texte : « 2 j 4 h », « 5 h 12 min », « 3 min ». */
    public static function duree(int $secondes): string
    {
        if ($secondes <= 0) {
            return 'Arrivée imminente';
        }
        $jours = intdiv($secondes, 86400);
        $heures = intdiv($secondes % 86400, 3600);
        $minutes = intdiv($secondes % 3600, 60);
        if ($jours > 0) {
            return $jours . ' j ' . $heures . ' h';
        }
        if ($heures > 0) {
            return $heures . ' h ' . str_pad((string) $minutes, 2, '0', STR_PAD_LEFT) . ' min';
        }
        return max(1, $minutes) . ' min';
    }
}
