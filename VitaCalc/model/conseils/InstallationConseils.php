<?php
declare(strict_types=1);

/**
 * Installe une seule fois par base les nouveaux conseils du référentiel (version 2), sans toucher à la structure.
 *
 * Garanties :
 *  - une seule installation par base : la ligne « version 2 » de la table existante conseils_installation sert de
 *    ticket. Elle est insérée en premier, dans la transaction ; deux visites simultanées se départagent sur cette
 *    clé primaire (la seconde attend, puis voit la ligne et ne fait rien) ;
 *  - aucun doublon : chaque conseil n'est inséré que si aucun conseil ne porte déjà ce titre ;
 *  - aucune suppression, aucune modification : uniquement des INSERT, jamais d'UPDATE, de DELETE ni d'ALTER ;
 *  - aucune catégorie créée : un conseil dont la catégorie n'existe plus (supprimée ou renommée) est ignoré ;
 *  - en cas d'erreur, tout est annulé et la ligne « version 2 » n'est pas écrite : nouvel essai à la visite suivante.
 */
final class InstallationConseils
{
    /** @return array{installe: bool, ajoutes: int, ignores: string[]} */
    public static function installer(PDO $db): array
    {
        $resultat = ['installe' => false, 'ajoutes' => 0, 'ignores' => []];
        $version = ReferentielCiblage::VERSION_INSTALLATION;

        // Lecture rapide sans verrou : la plupart des visites s'arrêtent ici.
        $deja = $db->prepare('SELECT 1 FROM conseils_installation WHERE version = ?');
        $deja->execute([$version]);
        if ($deja->fetchColumn() !== false) {
            return $resultat;
        }

        $db->beginTransaction();
        try {
            $ticket = $db->prepare('INSERT IGNORE INTO conseils_installation (version) VALUES (?)');
            $ticket->execute([$version]);
            if ($ticket->rowCount() === 0) {
                $db->commit();   // une autre visite a installé pendant ce temps
                return $resultat;
            }

            $categories = [];
            foreach ($db->query('SELECT id, nom FROM categorie_conseil')->fetchAll(PDO::FETCH_ASSOC) as $cat) {
                $categories[MoteurConseils::normaliser((string) $cat['nom'])] = (int) $cat['id'];
            }
            $existe = $db->prepare('SELECT 1 FROM conseil WHERE titre = ? LIMIT 1');
            $ajout = $db->prepare('INSERT INTO conseil (titre, contenu, date_publication, id_categorie) VALUES (?, ?, ?, ?)');

            foreach (ReferentielCiblage::nouveaux() as [$titre, $nomCategorie, $contenu]) {
                $idCategorie = $categories[MoteurConseils::normaliser($nomCategorie)] ?? null;
                if ($idCategorie === null) {
                    $resultat['ignores'][] = $titre;
                    continue;
                }
                $existe->execute([$titre]);
                if ($existe->fetchColumn() !== false) {
                    continue;
                }
                $ajout->execute([$titre, $contenu, ReferentielCiblage::DATE_PUBLICATION, $idCategorie]);
                $resultat['ajoutes']++;
            }
            $db->commit();
            $resultat['installe'] = true;
        } catch (Throwable $erreur) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $erreur;
        }
        if ($resultat['ignores'] !== []) {
            error_log('VitaCalc Conseils : catégorie introuvable pour ' . count($resultat['ignores']) . ' nouveau(x) conseil(s), ignoré(s).');
        }
        return $resultat;
    }

    /** Appel sûr depuis les contrôleurs : une erreur d'installation n'empêche jamais d'afficher le module. */
    public static function installerSansBloquer(): void
    {
        try {
            self::installer(database('vitacalc_conseils'));
        } catch (Throwable $erreur) {
            error_log('VitaCalc Conseils : installation des nouveaux conseils reportée (' . $erreur->getMessage() . ')');
        }
    }
}
