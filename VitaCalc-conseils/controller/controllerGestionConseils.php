<?php
declare(strict_types=1);

final class GestionConseilsController extends Controller
{
    public function dashboard(): void
    {
        $categories = CategorieConseil::avecNombre();
        $derniers = Conseil::listeAvecCategorie(null, 5);
        $stats = [
            'Conseils' => Conseil::count(),
            'Catégories' => count($categories),
            'Publiés ce mois-ci' => Conseil::countCeMois(),
            'Catégories sans conseil' => count(array_filter($categories, static fn (array $cat): bool => (int) $cat['nb'] === 0)),
        ];
        $this->show('dashboard', 'Vue d’ensemble des conseils', 'admin-conseils', compact('categories', 'derniers', 'stats'));
    }

    public function liste(bool $categories): void
    {
        $filtre = filter_var(input($_GET, 'categorie'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $records = $categories ? CategorieConseil::avecNombre() : Conseil::listeAvecCategorie($filtre);
        $filtrables = $categories ? [] : CategorieConseil::all();
        $key = self::key($categories);
        $title = $categories ? 'Gérer les catégories' : 'Gérer les conseils';
        $this->show('liste', $title, $key, compact('categories', 'filtre', 'filtrables', 'records', 'key'));
    }

    public function formulaire(bool $categories, bool $editing, string $method): void
    {
        $record = $editing ? self::record($categories) : ($categories ? new CategorieConseil() : new Conseil(datePublication: date('Y-m-d')));
        if ($record === null) {
            $this->notFound(true);
            return;
        }
        $key = self::key($categories);
        $errors = [];
        if ($method === 'POST') {
            $errors = $record instanceof CategorieConseil ? self::categorieSaisie($record) : self::conseilSaisie($record);
            if ($errors === []) {
                try {
                    $record->save();
                    flash($editing ? 'Les modifications ont été enregistrées.' : 'L’ajout a été enregistré.');
                    redirect($key);
                } catch (PDOException $error) {
                    $errors = match ((int) ($error->errorInfo[1] ?? 0)) {
                        1062 => ['nom' => 'Une catégorie porte déjà ce nom.'],
                        1452 => ['id_categorie' => 'Cette catégorie n’est plus disponible.'],
                        default => throw $error,
                    };
                }
            }
            http_response_code(422);
        }
        $options = $categories ? [] : CategorieConseil::all();
        $title = ($editing ? 'Modifier ' : 'Ajouter ') . ($categories ? 'une catégorie' : 'un conseil');
        $this->show('formulaire', $title, $key, compact('categories', 'editing', 'record', 'errors', 'options', 'key'));
    }

    public function supprimer(bool $categories, string $method): void
    {
        $record = self::record($categories);
        if ($record === null) {
            $this->notFound(true);
            return;
        }
        $key = self::key($categories);
        $error = null;
        if ($categories && CategorieConseil::nombreConseils($record->id) > 0) {
            $error = 'Cette catégorie contient encore des conseils. Déplacez ou supprimez ses conseils avant de la supprimer.';
        }
        if ($method === 'POST' && $error === null) {
            try {
                $categories ? CategorieConseil::delete($record->id) : Conseil::delete($record->id);
                flash($categories ? 'La catégorie a été supprimée.' : 'Le conseil a été supprimé.');
                redirect($key);
            } catch (PDOException $exception) {
                if ((int) ($exception->errorInfo[1] ?? 0) !== 1451) {
                    throw $exception;
                }
                $error = 'La catégorie contient maintenant des conseils et ne peut plus être supprimée.';
            }
        }
        if ($method === 'POST') {
            http_response_code(409);
        }
        $title = $categories ? 'Supprimer la catégorie' : 'Supprimer le conseil';
        $this->show('supprimer', $title, $key, compact('categories', 'record', 'key', 'error'));
    }

    private static function categorieSaisie(CategorieConseil $cat): array
    {
        $cat->nom = trim(input($_POST, 'nom'));
        $cat->description = trim(input($_POST, 'description'));
        $errors = [];
        if ($cat->nom === '' || !mb_check_encoding($cat->nom, 'UTF-8') || mb_strlen($cat->nom) > 100) {
            $errors['nom'] = 'Saisissez un nom entre 1 et 100 caractères.';
        }
        if (!mb_check_encoding($cat->description, 'UTF-8') || strlen($cat->description) > 65535) {
            $errors['description'] = 'La description est trop longue ou contient des caractères invalides.';
        }
        return $errors;
    }

    private static function conseilSaisie(Conseil $conseil): array
    {
        $conseil->titre = trim(input($_POST, 'titre'));
        $conseil->contenu = trim(input($_POST, 'contenu'));
        $conseil->datePublication = trim(input($_POST, 'date_publication'));
        $conseil->idCategorie = filter_var(input($_POST, 'id_categorie'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        $errors = [];
        if ($conseil->titre === '' || !mb_check_encoding($conseil->titre, 'UTF-8') || mb_strlen($conseil->titre) > 150) {
            $errors['titre'] = 'Saisissez un titre entre 1 et 150 caractères.';
        }
        if ($conseil->contenu === '' || !mb_check_encoding($conseil->contenu, 'UTF-8') || strlen($conseil->contenu) > 65535) {
            $errors['contenu'] = 'Saisissez un contenu valide pour le conseil.';
        }
        if ($conseil->idCategorie === 0 || CategorieConseil::find($conseil->idCategorie) === null) {
            $errors['id_categorie'] = 'Choisissez une catégorie existante.';
        }
        if (!preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $conseil->datePublication, $date)
            || !checkdate((int) $date[2], (int) $date[3], (int) $date[1])) {
            $errors['date_publication'] = 'Saisissez une date valide.';
        }
        return $errors;
    }

    private static function record(bool $categories): CategorieConseil|Conseil|null
    {
        $id = recordId();
        return $id === null ? null : ($categories ? CategorieConseil::find($id) : Conseil::find($id));
    }

    private static function key(bool $categories): string
    {
        return $categories ? 'admin-conseils-categories' : 'admin-conseils-liste';
    }

    private function show(string $view, string $title, string $currentPage, array $data): void
    {
        $this->render('conseils/' . $view, ['title' => $title, 'currentPage' => $currentPage, 'adminArea' => true] + $data);
    }
}
