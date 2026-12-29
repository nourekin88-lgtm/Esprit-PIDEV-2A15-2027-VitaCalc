<?php
declare(strict_types=1);

require_once __DIR__ . '/Livraison.php';

class Commande
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    /**
     * Commandes groupées par référence, la plus récente en premier.
     * $userId : null = toutes (administration), sinon seulement celles de l'utilisateur.
     *
     * @return list<array<string, mixed>>
     */
    public function orders(?int $userId = null): array
    {
        $sql = 'SELECT * FROM livraison';
        $params = [];
        if ($userId !== null) {
            $sql .= ' WHERE id_utilisateur = ?';
            $params[] = $userId;
        }
        $statement = $this->db->prepare($sql . ' ORDER BY date_commande DESC, reference DESC');
        $statement->execute($params);
        $orders = $statement->fetchAll();
        if ($orders === []) {
            return [];
        }

        $marks = implode(',', array_fill(0, count($orders), '?'));
        $lines = $this->db->prepare(
            "SELECT c.reference, c.id_commande, c.montant_total, p.quantite, p.id_produit, pr.nom, pr.prix
             FROM commande c
             INNER JOIN panier p ON c.id_panier = p.id_panier
             INNER JOIN produit pr ON p.id_produit = pr.id_produit
             WHERE c.reference IN ($marks) ORDER BY c.id_commande"
        );
        $lines->execute(array_column($orders, 'reference'));
        $byReference = [];
        foreach ($lines->fetchAll() as $line) {
            $byReference[$line['reference']][] = $line;
        }
        foreach ($orders as &$order) {
            $order['lignes'] = $byReference[$order['reference']] ?? [];
            $order['sous_total'] = array_sum(array_map(static fn (array $l): float => (float) $l['montant_total'], $order['lignes']));
            $order['total'] = $order['sous_total'] + (float) $order['frais'];
            $order['articles'] = array_sum(array_map(static fn (array $l): int => (int) $l['quantite'], $order['lignes']));
        }
        unset($order);
        return $orders;
    }

    public function find(string $reference): ?array
    {
        $q = $this->db->prepare('SELECT * FROM livraison WHERE reference = ?');
        $q->execute([$reference]);
        return $q->fetch() ?: null;
    }

    /**
     * Annule une commande qui n'est pas encore expédiée et remet les produits en stock.
     * Un client ne peut annuler que ses commandes ; l'administrateur peut annuler jusqu'à la livraison.
     */
    public function cancel(string $reference, ?int $userId): bool
    {
        $this->db->beginTransaction();
        try {
            $q = $this->db->prepare('SELECT * FROM livraison WHERE reference = ? FOR UPDATE');
            $q->execute([$reference]);
            $order = $q->fetch();
            if (!$order || ($userId !== null && (int) $order['id_utilisateur'] !== $userId)) {
                $this->db->rollBack();
                return false;
            }
            $stage = Livraison::etape($order, time());
            $allowed = $userId === null
                ? !in_array($stage['cle'], ['annulee', 'livree'], true)
                : in_array($stage['cle'], ['confirmee', 'preparation'], true);
            if (!$allowed) {
                $this->db->rollBack();
                return false;
            }

            $restock = $this->db->prepare(
                "UPDATE produit pr
                 INNER JOIN (SELECT p.id_produit, SUM(p.quantite) AS quantite
                             FROM commande c INNER JOIN panier p ON c.id_panier = p.id_panier
                             WHERE c.reference = ? GROUP BY p.id_produit) l ON l.id_produit = pr.id_produit
                 SET pr.quantite_stock = pr.quantite_stock + l.quantite"
            );
            $restock->execute([$reference]);
            $this->db->prepare("UPDATE commande SET statut='annulee' WHERE reference = ?")->execute([$reference]);
            $this->db->prepare("UPDATE livraison SET statut='annulee' WHERE reference = ?")->execute([$reference]);
            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    /** Administration : le client a confirmé sa commande (réponse WhatsApp ou appel). */
    public function confirm(string $reference): bool
    {
        $order = $this->find($reference);
        if (!$order || in_array($order['statut'], ['annulee', 'livree'], true)) {
            return false;
        }
        $this->db->prepare("UPDATE livraison SET confirmation='confirmee', date_confirmation = ? WHERE reference = ?")
            ->execute([date('Y-m-d H:i:s'), $reference]);
        return true;
    }

    /** Administration : marque la commande comme livrée maintenant. */
    public function markDelivered(string $reference): bool
    {
        $order = $this->find($reference);
        if (!$order || Livraison::etape($order, time())['cle'] === 'annulee') {
            return false;
        }
        $this->db->beginTransaction();
        try {
            $this->db->prepare("UPDATE commande SET statut='livree' WHERE reference = ? AND statut <> 'annulee'")->execute([$reference]);
            $this->db->prepare(
                "UPDATE livraison SET statut='livree', date_livraison_prevue = LEAST(date_livraison_prevue, ?) WHERE reference = ?"
            )->execute([date('Y-m-d H:i:s'), $reference]);
            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
