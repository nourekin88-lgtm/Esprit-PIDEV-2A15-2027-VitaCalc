<?php
declare(strict_types=1);

require_once __DIR__ . '/../model/utilisateurs/Utilisateur.php';
require_once __DIR__ . '/../model/mini-shop/Produit.php';
require_once __DIR__ . '/../model/mini-shop/Panier.php';
require_once __DIR__ . '/../model/mini-shop/Commande.php';
require_once __DIR__ . '/../model/mini-shop/Livraison.php';
require_once __DIR__ . '/../model/mini-shop/MiniShopSchema.php';
require_once __DIR__ . '/../model/mini-shop/Pack.php';
require_once __DIR__ . '/../model/mini-shop/Fidelite.php';

final class MiniShopController extends Controller
{
    public function boutique(string $method): void
    {
        $db = database('mini_shop');
        MiniShopSchema::ensure($db);
        $userId = siteClientId() ?? 0;
        $produits = new Produit($db);
        $panier = new Panier($db, $userId);
        $commandes = new Commande($db);
        $error = null;
        $checkout = $this->checkoutDefaults($userId);
        $focus = null;
        if ($method === 'POST') {
            $action = input($_POST, 'action');
            $quantite = self::integer($_POST, 'quantite');
            $productId = self::integer($_POST, 'id_produit');
            $lineId = self::integer($_POST, 'id_panier');
            $reference = input($_POST, 'reference');
            $ok = false;
            $message = '';
            $anchor = '#panier';
            switch ($action) {
                case 'ajouter':
                    $ok = $panier->add($productId, $quantite);
                    $message = 'Produit ajouté au panier.';
                    $error = 'Vérifiez la quantité et le stock disponible.';
                    $anchor = input($_POST, 'ancre') === 'panier' ? '#panier' : '#boutique';
                    break;
                case 'ajouter_pack':
                    $anchor = '#panier';
                    $error = 'Choisis au moins ' . Pack::MINIMUM . ' produits disponibles du pack.';
                    $pack = Pack::tous($produits->getAll())[input($_POST, 'pack')] ?? null;
                    if ($pack !== null) {
                        $available = array_column(array_filter($pack['items'], static fn (array $item): bool => $item['stock'] > 0), null, 'id');
                        $chosen = array_values(array_unique(array_filter(
                            array_map('intval', (array) ($_POST['produits'] ?? [])),
                            static fn (int $id): bool => isset($available[$id])
                        )));
                        if (count($chosen) >= Pack::MINIMUM && $panier->addPack($chosen, $pack['cle'], (float) $pack['remise'])) {
                            $ok = true;
                            $gross = array_sum(array_map(static fn (int $id): float => $available[$id]['prix'], $chosen));
                            $saved = round($gross * $pack['remise'] / 100, 2);
                            $message = $pack['label'] . ' ajouté au panier : tu économises ' . number_format($saved, 2, ',', ' ') . ' TND.';
                        } elseif (count($chosen) >= Pack::MINIMUM) {
                            $error = 'Un produit du pack n’est plus disponible en quantité suffisante.';
                        }
                    }
                    break;
                case 'modifier':
                    $ok = $panier->updateQuantity($lineId, $quantite);
                    $message = 'Quantité mise à jour.';
                    $error = 'La quantité ou la ligne du panier est invalide.';
                    break;
                case 'supprimer':
                    $ok = $lineId > 0 && $panier->delete($lineId);
                    $message = 'Produit retiré du panier.';
                    $error = 'Cette ligne du panier n’est plus disponible.';
                    break;
                case 'commander':
                    $focus = 'panier';
                    [$checkout, $problems] = $this->readCheckout($checkout);
                    if ($userId < 1) {
                        $error = 'Connectez-vous avec un compte client pour passer commande.';
                    } elseif ($problems !== []) {
                        $error = implode(' ', $problems);
                    } else {
                        $placed = $panier->checkout($checkout);
                        if ($placed === null) {
                            $error = 'Le panier est vide ou le stock est insuffisant.';
                        } else {
                            $ok = true;
                            $message = 'Commande ' . $placed['reference'] . ' confirmée : +' . $placed['points'] . ' points de fidélité'
                                . ($placed['economie'] > 0 ? ', ' . number_format($placed['economie'], 2, ',', ' ') . ' TND économisés' : '')
                                . '. Livraison prévue le ' . Livraison::date($placed['livraison']) . '. Paiement à la livraison : tu recevras le message de confirmation de VitaCalc dès que ta commande est validée.';
                            $anchor = '#commandes';
                        }
                    }
                    break;
                case 'annuler':
                    $focus = 'commandes';
                    $ok = $userId > 0 && $commandes->cancel($reference, $userId);
                    $message = 'Commande annulée. Les produits sont de nouveau en stock.';
                    $error = 'Cette commande ne peut plus être annulée : elle est déjà expédiée ou livrée.';
                    $anchor = '#commandes';
                    break;
                case 'recommander':
                    $focus = 'commandes';
                    $added = 0;
                    foreach ($userId > 0 ? $commandes->orders($userId) : [] as $candidate) {
                        if ($candidate['reference'] !== $reference) {
                            continue;
                        }
                        foreach ($candidate['lignes'] as $line) {
                            $added += $panier->add((int) $line['id_produit'], (int) $line['quantite']) ? 1 : 0;
                        }
                        break;
                    }
                    $ok = $added > 0;
                    $message = $added . ' produit' . ($added > 1 ? 's' : '') . ' de cette commande ' . ($added > 1 ? 'ont été remis' : 'a été remis') . ' dans ton panier.';
                    $error = 'Ces produits ne sont plus disponibles en quantité suffisante.';
                    break;
                default:
                    $error = 'Action inconnue.';
            }
            if ($ok) {
                flash($message);
                header('Location: ' . route('mini-shop') . $anchor, true, 303);
                return;
            }
            http_response_code(422);
        }

        $everything = $produits->getAll();
        $category = input($_GET, 'categorie');
        $category = isset(Produit::CATEGORIES[$category]) ? $category : '';
        $counts = array_fill_keys(array_keys(Produit::CATEGORIES), 0);
        foreach ($everything as $row) {
            $counts[$row['categorie']] = ($counts[$row['categorie']] ?? 0) + 1;
        }
        $products = $category === '' ? $everything
            : array_values(array_filter($everything, static fn (array $row): bool => $row['categorie'] === $category));
        $cart = $panier->getAll();
        $orders = $userId > 0 ? $commandes->orders($userId) : [];
        // Messages de « VitaCalc » : lus à l'affichage, puis marqués comme lus.
        $notifications = [];
        if ($userId > 0) {
            $messages = new Notification($db);
            $notifications = $messages->pour($userId, 6);
            if (array_filter($notifications, static fn (array $n): bool => (int) $n['lu'] === 0) !== []) {
                $messages->marquerLues($userId);
            }
        }

        // Packs, fidélité et prix du panier (remises de pack puis remise du niveau).
        $packs = Pack::tous($everything);
        $points = Fidelite::points($db, $userId);
        $level = Fidelite::etat($points);
        $memberRate = (float) $level['niveau']['remise'];
        $afterPack = (float) array_sum(array_column($cart, 'sous_total'));
        $cartNet = round(array_sum(array_map(static fn (array $line): float => Pack::net((float) $line['sous_total'], $memberRate), $cart)), 2);
        $fidelite = Fidelite::etat($points, $userId > 0 ? Fidelite::pointsPour($cartNet) : 0);
        $now = time();
        $modes = Livraison::MODES;
        $gouvernorats = Livraison::GOUVERNORATS;
        $zones = Livraison::ZONES;
        $relais = [];
        foreach (array_keys($gouvernorats) as $gouvernorat) {
            $relais[$gouvernorat] = Livraison::pointsRelais($gouvernorat);
        }
        // Barre « livraison offerte » : produits qui comblent exactement l'écart restant.
        $ecart = $cart === [] ? 0.0 : round((float) $level['niveau']['gratuit_des'] - $cartNet, 2);
        $suggestions = Livraison::suggestions($everything, $ecart, $memberRate);
        $this->render('mini-shop/boutique', ['title' => 'Mini Shop', 'currentPage' => 'mini-shop', 'moduleDesign' => true, 'shopPage' => true]
            + compact('products', 'category', 'counts', 'everything', 'cart', 'orders', 'error', 'checkout', 'modes', 'now', 'userId', 'focus',
                'packs', 'fidelite', 'memberRate', 'afterPack', 'cartNet', 'notifications', 'gouvernorats', 'zones', 'relais', 'ecart', 'suggestions'));
    }

    /** Coordonnées de livraison proposées par défaut : celles du compte. */
    private function checkoutDefaults(int $userId): array
    {
        $values = ['mode' => 'standard', 'nom' => '', 'telephone' => '', 'adresse' => '', 'ville' => '', 'relais' => '', 'note' => ''];
        if ($userId > 0) {
            require_once __DIR__ . '/../config/comptes.php';
            $account = App\Models\Utilisateur::find($userId);
            if ($account !== null) {
                $values['nom'] = trim($account['prenom'] . ' ' . $account['nom']);
                $values['telephone'] = (string) $account['telephone'];
            }
        }
        return $values;
    }

    /** @return array{0: array<string, string>, 1: list<string>} les valeurs saisies et les erreurs éventuelles */
    private function readCheckout(array $values): array
    {
        foreach (array_keys($values) as $field) {
            $submitted = trim(input($_POST, $field));
            if ($submitted !== '' || in_array($field, ['telephone', 'note', 'relais'], true)) {
                $values[$field] = $submitted;
            }
        }
        $problems = [];
        if (!isset(Livraison::MODES[$values['mode']])) {
            $values['mode'] = 'standard';
            $problems[] = 'Choisissez un mode de livraison.';
        }
        if (mb_strlen($values['nom']) < 2 || mb_strlen($values['nom']) > 140) {
            $problems[] = 'Indiquez le nom du destinataire.';
        }
        if (!isset(Livraison::GOUVERNORATS[$values['ville']])) {
            $problems[] = 'Choisissez le gouvernorat de livraison.';
        } elseif ($values['mode'] === 'relais') {
            // Retrait en point relais : l'adresse de livraison est celle du point choisi.
            if (!in_array($values['relais'], Livraison::pointsRelais($values['ville']), true)) {
                $problems[] = 'Choisissez un point relais dans votre gouvernorat.';
            } else {
                $values['adresse'] = $values['relais'];
            }
        }
        if ($values['mode'] !== 'relais' && (mb_strlen($values['adresse']) < 5 || mb_strlen($values['adresse']) > 255)) {
            $problems[] = 'Indiquez une adresse de livraison (5 caractères minimum).';
        }
        if (!preg_match('/^[0-9+\s().-]{8,20}$/', $values['telephone']) || Livraison::telephoneIntl($values['telephone']) === '') {
            $problems[] = 'Indiquez un numéro de téléphone valide (8 chiffres) : la confirmation de commande arrive sur WhatsApp.';
        }
        if (mb_strlen($values['note']) > 255) {
            $problems[] = 'La note de livraison est limitée à 255 caractères.';
        }
        return [$values, $problems];
    }

    public function admin(string $method): void
    {
        $db = database('mini_shop');
        MiniShopSchema::ensure($db);
        $catalogue = new Produit($db);
        $orderBook = new Commande($db);
        $editId = self::integer($_GET, 'edit');
        $edit = $editId === 0 ? null : $catalogue->getById($editId);
        if ($editId !== 0 && $edit === null) {
            $this->notFound(true);
            return;
        }

        $errors = [];
        if ($method === 'POST') {
            $action = input($_POST, 'action');
            if ($action === 'confirmer' || $action === 'renvoyer') {
                $reference = input($_POST, 'reference');
                $order = null;
                foreach ($orderBook->orders() as $candidate) {
                    if ($candidate['reference'] === $reference) {
                        $order = $candidate;
                        break;
                    }
                }
                $first = $action === 'confirmer';
                if ($order !== null && !in_array($order['statut'], ['annulee', 'livree'], true) && (!$first || $orderBook->confirm($reference))) {
                    $order['confirmation'] = 'confirmee';
                    $userId = (int) $order['id_utilisateur'];
                    $account = $userId > 0 ? App\Models\Utilisateur::find($userId) : null;
                    if ($first) {
                        // Message signé « VitaCalc » dans l'espace boutique du client : toujours disponible.
                        (new Notification($db))->creer($userId, 'Commande ' . $order['reference'] . ' confirmée ✅',
                            Livraison::messageConfirmation($order), $order['reference']);
                    }
                    // Envoi automatique seulement si un canal externe est réglé ; sinon l'administrateur envoie le message
                    // lui-même depuis WhatsApp (lien wa.me avec le texte déjà rédigé).
                    $canaux = Livraison::canalExterneConfigure() ? Livraison::envoyerConfirmation($order, $account['email'] ?? null) : [];
                    $lien = Livraison::lienConfirmationBoutique($order);
                    $texte = $first ? 'Commande confirmée. ' : 'Confirmation prête. ';
                    if ($lien !== '') {
                        $_SESSION['mini_shop_whatsapp'] = ['reference' => (string) $order['reference'], 'lien' => $lien];
                        $texte .= 'Clique sur « Envoyer sur WhatsApp » pour envoyer le message au client.';
                    } else {
                        $texte .= 'Le numéro du client est invalide : impossible de lui écrire sur WhatsApp.';
                    }
                    if ($canaux !== []) {
                        $noms = ['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'e-mail'];
                        $texte .= ' Envoi automatique aussi par ' . implode(' et ', array_map(static fn (string $c): string => $noms[$c], $canaux)) . '.';
                    }
                    flash($texte);
                    redirect('admin-mini-shop');
                }
                $errors[] = 'Cette commande ne peut pas être confirmée.';
            } elseif ($action === 'livree' || $action === 'annuler') {
                $reference = input($_POST, 'reference');
                $done = $action === 'livree' ? $orderBook->markDelivered($reference) : $orderBook->cancel($reference, null);
                if ($done) {
                    flash($action === 'livree' ? 'Commande marquée comme livrée.' : 'Commande annulée, stock remis à jour.');
                    redirect('admin-mini-shop');
                }
                $errors[] = 'Cette commande ne peut pas être modifiée.';
            } elseif ($action === 'supprimer') {
                try {
                    if ($catalogue->delete(self::integer($_POST, 'id_produit'))) {
                        flash('Produit supprimé.');
                        redirect('admin-mini-shop');
                    }
                    $errors[] = 'Ce produit n’existe plus.';
                } catch (PDOException $error) {
                    if ((int) ($error->errorInfo[1] ?? 0) !== 1451) {
                        throw $error;
                    }
                    $errors[] = 'Ce produit figure déjà dans un panier ou une commande.';
                }
            } elseif ($action === 'enregistrer') {
                $values = [
                    'nom' => trim(input($_POST, 'nom')), 'description' => trim(input($_POST, 'description')),
                    'prix' => trim(input($_POST, 'prix')), 'quantite_stock' => trim(input($_POST, 'quantite_stock')),
                    'categorie' => input($_POST, 'categorie'),
                ];
                $errors = $catalogue->validate($values['nom'], $values['prix'], $values['quantite_stock']);
                if (!isset(Produit::CATEGORIES[$values['categorie']])) {
                    $errors[] = 'Choisissez une catégorie.';
                }
                if (!mb_check_encoding(implode('', $values), 'UTF-8') || mb_strlen($values['nom']) > 150
                    || strlen($values['description']) > 65535 || (float) $values['prix'] > 99999999.99
                    || (int) $values['quantite_stock'] > 2147483647) {
                    $errors[] = 'Vérifiez la longueur du texte, le prix et le stock.';
                }
                if ($errors === []) {
                    $arguments = [$values['nom'], $values['description'], (float) $values['prix'], (int) $values['quantite_stock'], $values['categorie']];
                    $saved = $editId ? $catalogue->update($editId, ...$arguments) : $catalogue->create(...$arguments);
                    if ($saved) {
                        flash($editId ? 'Produit modifié.' : 'Produit ajouté au catalogue.');
                        redirect('admin-mini-shop');
                    }
                    $errors[] = 'Le produit n’a pas pu être enregistré.';
                }
                $edit = $values;
            } else {
                $errors[] = 'Action inconnue.';
            }
            http_response_code(422);
        }

        $products = $catalogue->getAll();
        $orders = $orderBook->orders();
        $now = time();
        $whatsapp = $_SESSION['mini_shop_whatsapp'] ?? null;
        unset($_SESSION['mini_shop_whatsapp']);
        $this->render('mini-shop/admin', ['title' => 'Gestion de Mini Shop', 'currentPage' => 'admin-mini-shop', 'adminArea' => true, 'moduleDesign' => true]
            + compact('products', 'orders', 'edit', 'editId', 'errors', 'now', 'whatsapp'));
    }

    private static function integer(array $values, string $field): int
    {
        return filter_var(input($values, $field), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
    }
}
