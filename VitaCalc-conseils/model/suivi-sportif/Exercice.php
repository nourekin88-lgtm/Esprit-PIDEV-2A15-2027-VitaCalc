<?php
class Exercice {
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    // JOINTURE exercice + programme
    public function allWithProgramme(string $search = ''): array {
        $sql = "SELECT e.*, p.nom AS programme_nom
                FROM exercice e INNER JOIN programme p ON e.id_programme = p.id
                WHERE e.nom LIKE :s ORDER BY e.id DESC";
        $st = $this->db->prepare($sql);
        $st->execute([':s' => "%$search%"]);
        return $st->fetchAll();
    }

    public function byProgramme(int $idProgramme): array {
        $st = $this->db->prepare("SELECT * FROM exercice WHERE id_programme = ? ORDER BY id");
        $st->execute([$idProgramme]);
        return $st->fetchAll();
    }

    public function find(int $id): array|false {
        $st = $this->db->prepare("SELECT * FROM exercice WHERE id = ?");
        $st->execute([$id]);
        return $st->fetch();
    }

    public function findWithProgramme(int $id): array|false {
        $st = $this->db->prepare(
            "SELECT e.*, p.nom AS programme_nom FROM exercice e INNER JOIN programme p ON e.id_programme = p.id WHERE e.id = ?");
        $st->execute([$id]);
        return $st->fetch();
    }

    /** Bibliothèque : filtres facultatifs (q, type, niveau, equipement, zone, objectif). */
    public function library(array $f): array {
        $where = ['1 = 1'];
        $args = [];
        if (($f['q'] ?? '') !== '') {
            $where[] = '(e.nom LIKE ? OR e.muscle LIKE ?)';
            array_push($args, '%' . $f['q'] . '%', '%' . $f['q'] . '%');
        }
        foreach (['type', 'niveau', 'equipement', 'zone'] as $col) {
            if (($f[$col] ?? '') !== '') {
                $where[] = "e.$col = ?";
                $args[] = $f[$col];
            }
        }
        if (($f['objectif'] ?? '') !== '') {
            $where[] = 'FIND_IN_SET(?, e.objectifs) > 0';
            $args[] = $f['objectif'];
        }
        $st = $this->db->prepare(
            "SELECT e.*, p.nom AS programme_nom FROM exercice e INNER JOIN programme p ON e.id_programme = p.id
             WHERE " . implode(' AND ', $where) . " ORDER BY FIELD(e.type,'cardio','hiit','musculation','gainage','pilates','yoga','mobilite','equilibre','etirement'), e.nom");
        $st->execute($args);
        return $st->fetchAll();
    }

    /** Tous les exercices : matière première du programme personnalisé. */
    public function all(): array {
        return $this->db->query(
            "SELECT e.*, p.nom AS programme_nom FROM exercice e INNER JOIN programme p ON e.id_programme = p.id ORDER BY e.id")->fetchAll();
    }

    public function autresDuProgramme(int $idProgramme, int $sauf, int $limite = 4): array {
        $st = $this->db->prepare("SELECT * FROM exercice WHERE id_programme = ? AND id <> ? ORDER BY id LIMIT " . (int) $limite);
        $st->execute([$idProgramme, $sauf]);
        return $st->fetchAll();
    }

    public function create(array $d): bool {
        $st = $this->db->prepare(
            "INSERT INTO exercice (nom, type, duree_minutes, calories, series, repetitions, id_programme,
                niveau, zone, muscle, equipement, objectifs, unite, impact_fort, visuel, description, etapes, conseil, video_url)
             VALUES (:nom,:type,:duree,:cal,:series,:reps,:prog,
                :niveau,:zone,:muscle,:equip,:obj,:unite,:impact,:visuel,:descr,:etapes,:conseil,:video)");
        return $st->execute($this->params($d));
    }

    public function update(int $id, array $d): bool {
        $st = $this->db->prepare(
            "UPDATE exercice SET nom=:nom, type=:type, duree_minutes=:duree, calories=:cal,
             series=:series, repetitions=:reps, id_programme=:prog, niveau=:niveau, zone=:zone, muscle=:muscle,
             equipement=:equip, objectifs=:obj, unite=:unite, impact_fort=:impact, visuel=:visuel,
             description=:descr, etapes=:etapes, conseil=:conseil, video_url=:video WHERE id=:id");
        return $st->execute($this->params($d) + [':id' => $id]);
    }

    public function delete(int $id): bool {
        $st = $this->db->prepare("DELETE FROM exercice WHERE id = ?");
        return $st->execute([$id]);
    }

    public function nomExistsInProgramme(string $nom, int $idProg, int $exceptId = 0): bool {
        $st = $this->db->prepare(
            "SELECT COUNT(*) FROM exercice WHERE nom=? AND id_programme=? AND id<>?");
        $st->execute([$nom, $idProg, $exceptId]);
        return $st->fetchColumn() > 0;
    }

    private function params(array $d): array {
        return [
            ':nom' => $d['nom'], ':type' => $d['type'], ':duree' => $d['duree_minutes'],
            ':cal' => $d['calories'], ':series' => $d['series'],
            ':reps' => $d['repetitions'], ':prog' => $d['id_programme'],
            ':niveau' => $d['niveau'], ':zone' => $d['zone'], ':muscle' => $d['muscle'] ?? '',
            ':equip' => $d['equipement'], ':obj' => $d['objectifs'] ?? '', ':unite' => $d['unite'],
            ':impact' => (int) ($d['impact_fort'] ?? 0),
            ':visuel' => ($d['visuel'] ?? '') !== '' ? $d['visuel'] : null,
            ':descr' => ($d['description'] ?? '') !== '' ? $d['description'] : null,
            ':etapes' => ($d['etapes'] ?? '') !== '' ? $d['etapes'] : null,
            ':conseil' => ($d['conseil'] ?? '') !== '' ? $d['conseil'] : null,
            ':video' => ($d['video_url'] ?? '') !== '' ? $d['video_url'] : null,
        ];
    }

    /** Adresse d'intégration (YouTube sans cookies) si le lien est une vidéo précise ; sinon null (lien simple). */
    public static function videoIntegree(?string $url): ?string {
        if ($url === null || $url === '') {
            return null;
        }
        $p = parse_url($url);
        $hote = strtolower(preg_replace('/^www\./', '', (string) ($p['host'] ?? '')));
        $id = null;
        if ($hote === 'youtu.be') {
            $id = ltrim((string) ($p['path'] ?? ''), '/');
        } elseif (in_array($hote, ['youtube.com', 'm.youtube.com', 'youtube-nocookie.com'], true)) {
            parse_str((string) ($p['query'] ?? ''), $q);
            $id = is_string($q['v'] ?? null) ? $q['v'] : null;
            if ($id === null && preg_match('#^/(?:embed|shorts)/([A-Za-z0-9_-]{11})#', (string) ($p['path'] ?? ''), $m)) {
                $id = $m[1];
            }
        }
        return $id !== null && preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? 'https://www.youtube-nocookie.com/embed/' . $id : null;
    }
}
