<?php
declare(strict_types=1);

/**
 * Messages que la boutique envoie à un client, toujours signés « VitaCalc » (jamais du nom de l'administrateur).
 * Ils s'affichent dans l'espace boutique du client, sans service externe ni numéro d'expéditeur à enregistrer.
 */
final class Notification
{
    public const EXPEDITEUR = 'VitaCalc';

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function creer(int $userId, string $titre, string $message, string $reference = ''): void
    {
        if ($userId < 1) {
            return;
        }
        $this->db->prepare(
            'INSERT INTO notification (id_utilisateur, expediteur, titre, message, reference, date_creation) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$userId, self::EXPEDITEUR, $titre, $message, $reference, date('Y-m-d H:i:s')]);
    }

    /**
     * Derniers messages d'un client, les plus récents d'abord.
     *
     * @return list<array<string, mixed>>
     */
    public function pour(int $userId, int $limite = 10): array
    {
        $s = $this->db->prepare('SELECT * FROM notification WHERE id_utilisateur = ? ORDER BY id DESC LIMIT ' . (int) $limite);
        $s->execute([$userId]);
        return $s->fetchAll();
    }

    public function marquerLues(int $userId): void
    {
        $this->db->prepare('UPDATE notification SET lu = 1 WHERE id_utilisateur = ? AND lu = 0')->execute([$userId]);
    }
}
