<?php

session_start();
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée']);
    exit;
}

$data   = json_decode(file_get_contents('php://input'), true) ?? [];
$id     = (int)($data['faq_id'] ?? 0);
$vote   = $data['vote'] ?? '';

if (!$id || !in_array($vote, ['oui', 'non'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Requête invalide']);
    exit;
}

//  un seul feedback par FAQ par session
$session_key = 'faq_feedback_' . $id;
if (!empty($_SESSION[$session_key])) {
    http_response_code(409);
    echo json_encode(['error' => 'Vous avez déjà donné votre avis sur cette question.']);
    exit;
}

$pdo = get_db();

$stmt = $pdo->prepare("SELECT id FROM faq WHERE id = ? AND statut = 'publie' LIMIT 1");
$stmt->execute([$id]);
if (!$stmt->fetch()) {
    http_response_code(404);
    echo json_encode(['error' => 'Question introuvable.']);
    exit;
}

$colonne = $vote === 'oui' ? 'utile_oui' : 'utile_non';
$stmt = $pdo->prepare("UPDATE faq SET {$colonne} = {$colonne} + 1 WHERE id = ?");
$stmt->execute([$id]);

$_SESSION[$session_key] = true;

// Renvoyer les nouveaux compteurs
$stmt = $pdo->prepare("SELECT utile_oui, utile_non FROM faq WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();

echo json_encode([
    'success'   => true,
    'utile_oui' => (int)$row['utile_oui'],
    'utile_non' => (int)$row['utile_non'],
]);
