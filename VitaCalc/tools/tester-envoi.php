<?php
declare(strict_types=1);

/**
 * Teste l'envoi automatique (SMS « VitaCalc » ou WhatsApp Business) vers un numéro, avec les réglages de config/shop.local.php.
 * Utilisation : php tools/tester-envoi.php 20123456
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../model/mini-shop/Livraison.php';

$telephone = $argv[1] ?? trim((string) readline('Numéro du client (ex. 20123456) : '));
$commande = [
    'reference' => 'VC-TEST-0001', 'nom_client' => 'Client Test', 'telephone' => $telephone, 'mode' => 'standard',
    'adresse' => 'Rue du test', 'ville' => 'Tunis', 'total' => 42.5, 'date_livraison_prevue' => date('Y-m-d H:i:s', time() + 259200),
    'lignes' => [['nom' => 'Whey Protein', 'quantite' => 1]],
];

$canal = Livraison::envoyerConfirmation($commande);
if ($canal === null) {
    fwrite(STDERR, 'Échec : ' . Livraison::derniereErreur() . PHP_EOL);
    exit(1);
}
fwrite(STDOUT, 'Message envoyé par ' . ($canal === 'sms' ? 'SMS' : 'WhatsApp') . ' à ' . Livraison::telephoneIntl($telephone) . '.' . PHP_EOL);
