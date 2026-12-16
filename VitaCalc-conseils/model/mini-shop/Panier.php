<?php
declare(strict_types=1);

require_once __DIR__ . '/Livraison.php';
require_once __DIR__ . '/Pack.php';
require_once __DIR__ . '/Fidelite.php';

/** Panier d'un utilisateur (id 0 : visiteur administrateur sans compte client). */
class Panier
{
    private PDO $db;
    private int $userId;

    public function __construct(PDO $db, int $userId = 0)
    {
        $this->db = $db;
        $this->userId = $userId;
    }

    /**
     * Applique la remise des packs : une ligne de pack garde sa remise tant que le pack compte au moins
     * Pack::MINIMUM produits dans le panier. Ajoute le prix net, le sous-total net et l'économie de chaque ligne.
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public static function priced(array $rows): array
    {
        $perPack = [];
        foreach ($rows as $row) {
            if ((string) ($row['pack'] ?? '') !== '') {
                $perPack[$row['pack']] = ($perPack[$row['pack']] ?? 0) + 1;
            }
        }
        foreach ($rows as &$row) {
            $pack = (string) ($row['pack'] ?? '');
            $active = $pack !== '' && ($perPack[$pack] ?? 0) >= Pack::MINIMUM;
            $discount = $active ? (float) $row['remise_pack'] : 0.0;
            $gross = round((float) $row['prix'] * (int) $row['quantite'], 2);
            $net = Pack::net($gross, $discount);
            $row['remise_pct'] = $discount;
            $row['sous_total_brut'] = $gross;
            $row['sous_total'] = $net;
            $row['economie'] = round($gross - $net, 2);
        }
        unset($row);
        return $rows;
    }

    public function getAll(): array
    {
        $q = $this->db->prepare(
            "SELECT p.id_panier, p.id_produit, p.date_creation, p.quantite, p.statut, p.pack, p.remise_pack,
                    pr.nom, pr.prix, pr.quantite_stock
             FROM panier p INNER JOIN produit pr ON p.id_produit = pr.id_produit
             WHERE p.statut = 'en_attente' AND p.id_utilisateur = ? ORDER BY p.id_panier DESC"
        );
        $q->execute([$this->userId]);
        return self::priced($q->fetchAll());
    }

    public function add(int $idProduit, int $quantite): bool
    {
        if ($quantite < 1 || $idProduit < 1) {
            return false;
        }
        $this->db->beginTransaction();
        try {
            if (!$this->addLine($idProduit, $quantite, '', 0.0)) {
                $this->db->rollBack();
                return false;
            }
            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    /**
     * Ajoute les produits choisis d'un pack, avec la remise du pack. Tout ou rien : un produit en rupture annule l'ajout.
     *
     * @param list<int> $productIds
     */
    public function addPack(array $productIds, string $pack, float $discount): bool
    {
        $productIds = array_values(array_unique(array_filter($productIds, static fn (int $id): bool => $id > 0)));
        if (count($productIds) < Pack::MINIMUM || !isset(Pack::DEFINITIONS[$pack])) {
            return false;
        }
        $this->db->beginTransaction();
        try {
            foreach ($productIds as $id) {
                if (!$this->addLine($id, 1, $pack, $discount)) {
                    $this->db->rollBack();
                    return false;
                }
            }
            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    /** Ajoute ou complète une ligne (même produit et même pack). À appeler dans une transaction. */
    private function addLine(int $idProduit, int $quantite, string $pack, float $discount): bool
    {
        $q = $this->db->prepare("SELECT quantite_stock FROM produit WHERE id_produit=? FOR UPDATE");
        $q->execute([$idProduit]);
        $stock = $q->fetchColumn();
        if ($stock === false) {
            return false;
        }
        // Le stock se compare à tout ce que le panier contient déjà de ce produit, pack ou non.
        $q = $this->db->prepare(
            "SELECT id_panier, quantite, pack FROM panier WHERE id_produit=? AND id_utilisateur=? AND statut='en_attente' FOR UPDATE"
        );
        $q->execute([$idProduit, $this->userId]);
        $lines = $q->fetchAll();
        $already = array_sum(array_map(static fn (array $l): int => (int) $l['quantite'], $lines));
        if ($already + $quantite > (int) $stock) {
            return false;
        }
        foreach ($lines as $line) {
            if ((string) $line['pack'] === $pack) {
                $u = $this->db->prepare("UPDATE panier SET quantite=?, remise_pack=? WHERE id_panier=?");
                $u->execute([(int) $line['quantite'] + $quantite, $discount, $line['id_panier']]);
                return true;
            }
        }
        $i = $this->db->prepare(
            "INSERT INTO panier(id_produit, id_utilisateur, date_creation, quantite, statut, pack, remise_pack) VALUES(?, ?, NOW(), ?, 'en_attente', ?, ?)"
        );
        $i->execute([$idProduit, $this->userId, $quantite, $pack, $discount]);
        return true;
    }

    public function updateQuantity(int $idPanier, int $quantite): bool
    {
        if ($quantite < 1) return false;
        $q = $this->db->prepare(
            "SELECT p.id_produit, pr.quantite_stock FROM panier p INNER JOIN produit pr ON p.id_produit=pr.id_produit
             WHERE p.id_panier=? AND p.id_utilisateur=? AND p.statut='en_attente'"
        );
        $q->execute([$idPanier, $this->userId]);
        $row = $q->fetch();
        if (!$row) return false;
        $q = $this->db->prepare(
            "SELECT COALESCE(SUM(quantite), 0) FROM panier WHERE id_produit=? AND id_utilisateur=? AND statut='en_attente' AND id_panier <> ?"
        );
        $q->execute([$row['id_produit'], $this->userId, $idPanier]);
        if ($quantite + (int) $q->fetchColumn() > (int) $row['quantite_stock']) return false;
        $u = $this->db->prepare("UPDATE panier SET quantite=? WHERE id_panier=? AND id_utilisateur=? AND statut='en_attente'");
        return $u->execute([$quantite, $idPanier, $this->userId]);
    }

    public function delete(int $idPanier): bool
    {
        $q = $this->db->prepare("DELETE FROM panier WHERE id_panier=? AND id_utilisateur=? AND statut='en_attente'");
        $q->execute([$idPanier, $this->userId]);
        return $q->rowCount() > 0;
    }

    /**
     * Valide le panier : une commande (référence unique) avec sa livraison, une ligne par produit.
     * Les remises de pack puis la remise du niveau de fidélité sont enregistrées dans le montant de chaque ligne ;
     * le seuil de livraison offerte dépend aussi du niveau.
     *
     * @param array{mode: string, nom: string, telephone: string, adresse: string, ville: string, note: string} $delivery
     * @return array{reference: string, total: float, livraison: int, points: int, economie: float}|null null si le panier est vide ou le stock insuffisant
     */
    public function checkout(array $delivery): ?array
    {
        if ($this->userId < 1 || !isset(Livraison::MODES[$delivery['mode']])) {
            return null;
        }
        try {
            $this->db->beginTransaction();
            $q = $this->db->prepare(
                "SELECT p.id_panier, p.id_produit, p.quantite, p.pack, p.remise_pack, pr.prix, pr.quantite_stock
                 FROM panier p INNER JOIN produit pr ON p.id_produit=pr.id_produit
                 WHERE p.statut='en_attente' AND p.id_utilisateur=? FOR UPDATE"
            );
            $q->execute([$this->userId]);
            $items = self::priced($q->fetchAll());
            if (!$items) { $this->db->rollBack(); return null; }

            $level = Fidelite::etat(Fidelite::points($this->db, $this->userId));
            $memberRate = (float) $level['niveau']['remise'];

            // Stock : toutes les lignes d'un même produit se cumulent.
            $wanted = [];
            foreach ($items as $item) {
                $wanted[$item['id_produit']] = ($wanted[$item['id_produit']] ?? 0) + (int) $item['quantite'];
                if ($wanted[$item['id_produit']] > (int) $item['quantite_stock']) {
                    throw new Exception("Stock insuffisant pour un produit du panier.");
                }
            }

            $subtotal = 0.0;
            $savings = 0.0;
            foreach ($items as &$item) {
                $line = Pack::net((float) $item['sous_total'], $memberRate);
                $savings += (float) $item['sous_total_brut'] - $line;
                $item['montant'] = $line;
                $subtotal += $line;
            }
            unset($item);
            $subtotal = round($subtotal, 2);

            $now = time();
            $arrival = $now + Livraison::heures($delivery['mode'], $delivery['ville']) * 3600;
            $fees = Livraison::frais($delivery['mode'], $subtotal, (float) $level['niveau']['gratuit_des'], $delivery['ville']);
            $reference = 'VC-' . date('ymd', $now) . '-' . strtoupper(bin2hex(random_bytes(3)));

            $this->db->prepare(
                "INSERT INTO livraison(reference, id_utilisateur, mode, frais, nom_client, telephone, adresse, ville, note,
                                       date_commande, date_livraison_prevue, statut)
                 VALUES(?,?,?,?,?,?,?,?,?,?,?,'confirmee')"
            )->execute([
                $reference, $this->userId, $delivery['mode'], $fees, $delivery['nom'], $delivery['telephone'],
                $delivery['adresse'], $delivery['ville'], $delivery['note'],
                date('Y-m-d H:i:s', $now), date('Y-m-d H:i:s', $arrival),
            ]);

            $order = $this->db->prepare(
                "INSERT INTO commande(id_panier, id_utilisateur, reference, date_commande, montant_total, statut)
                 VALUES(?, ?, ?, ?, ?, 'confirmee')"
            );
            $stock = $this->db->prepare("UPDATE produit SET quantite_stock = quantite_stock - ? WHERE id_produit=? AND quantite_stock >= ?");
            $done = $this->db->prepare("UPDATE panier SET statut='commande' WHERE id_panier=? AND statut='en_attente'");
            foreach ($items as $item) {
                $order->execute([
                    $item['id_panier'], $this->userId, $reference, date('Y-m-d H:i:s', $now), $item['montant'],
                ]);
                $stock->execute([$item['quantite'], $item['id_produit'], $item['quantite']]);
                if ($stock->rowCount() !== 1) throw new Exception("Impossible de mettre à jour le stock.");
                $done->execute([$item['id_panier']]);
            }
            $this->db->commit();
            return [
                'reference' => $reference, 'total' => $subtotal + $fees, 'livraison' => $arrival,
                'points' => Fidelite::pointsPour($subtotal), 'economie' => round($savings, 2),
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            return null;
        }
    }
}
