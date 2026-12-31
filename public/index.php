<?php
declare(strict_types=1);
define('CV_INTERNAL_ENTRY', true);
require __DIR__.'/_bootstrap.php';
$csrf = (string)($_SESSION['csrf'] ?? '');
$webDir = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
$baseUrl = ($webDir === '/' || $webDir === '.') ? '/' : rtrim($webDir, '/').'/';
?><!doctype html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>CV Builder — Générateur PHP & LaTeX</title>
  <link rel="stylesheet" href="<?=htmlspecialchars($baseUrl, ENT_QUOTES)?>style.css">
</head>
<body>
<header class="app-header">
 <div class="brand"><span class="logo">CV</span><div><strong>CV Builder</strong><small>PHP + LaTeX · Web / CLI</small></div></div>
 <div class="header-actions"><button type="button" id="save" class="secondary">Sauvegarder une variante</button><button type="button" id="pdf" class="primary">↓ Générer le PDF</button><button type="button" id="tex" class="secondary">LaTeX</button><button type="button" id="json" class="secondary">JSON</button></div>
</header>
<main class="layout">
 <div class="editor">
  <div class="heading"><div><h1>Générer le CV</h1><p>Les sections et expériences sont définies par le profil sélectionné.</p></div></div>
  <section class="panel">
   <h2>Configuration</h2>
   <div class="form-grid">
    <label>Profil <select id="profile"></select></label>
    <label>Variante enregistrée <select id="variants"><option value="">— Aucune —</option></select></label>
    <label>Langue <select id="lang"><option value="fr">Français</option><option value="en">English</option></select></label>
    <label>Pays / papier <select id="region"><option value="qc">Québec (Letter)</option><option value="ca">Canada (Letter)</option><option value="fr">France (A4)</option><option value="au">Australie (A4)</option><option value="uk">Royaume-Uni (A4)</option></select></label>
    <label>Modèle <select id="template"><option value="original">Original (LaTeX fourni)</option><option value="compact">Compact (marges modifiées)</option></select></label>
    <label>Titre du poste <input id="title" type="text" placeholder="Facultatif pour le CV standard"></label>
   </div>
  </section>
  <section class="panel" id="applicationsPanel">
   <h2>Mes candidatures</h2>
   <p>Le générateur standard reste accessible sans connexion. L'historique est privé.</p>
   <div id="applicationLogin">
    <label>Mot de passe <input type="password" id="accountPassword" autocomplete="current-password"></label>
    <button type="button" id="accountLogin" class="secondary">Se connecter</button>
   </div>
   <div id="applicationPrivate" hidden>
    <button type="button" id="accountLogout" class="secondary">Se déconnecter</button>
    <label>Historique <select id="applicationList"><option value="">— Nouvelle candidature —</option></select></label>
    <div class="form-grid">
     <label>Entreprise <input id="applicationCompany" maxlength="160"></label>
     <label>Poste <input id="applicationPosition" maxlength="160"></label>
     <label>Statut <select id="applicationStatus">
      <option value="prepared">Préparée</option><option value="sent">Envoyée</option>
      <option value="interview">Entretien</option><option value="rejected">Refusée</option>
      <option value="accepted">Acceptée</option>
     </select></label>
    </div>
    <label>Offre archivée <textarea id="applicationOffer" rows="5" maxlength="20000"></textarea></label>
    <button type="button" id="applicationSave" class="primary">Enregistrer JSON + PDF</button>
    <button type="button" id="applicationPdf" class="secondary">Télécharger le PDF archivé</button>
    <button type="button" id="applicationDelete" class="secondary">Supprimer la candidature</button>
   </div>
  </section>
  <section class="panel" id="ai-panel">
   <div class="section-heading"><h2>Correspondance avec une offre d'emploi</h2><small>Réécriture du CV complet par IA</small></div>
   <p>Colle une offre d'emploi et choisis le moteur. Le CV source ne sera jamais modifié. Relis toutes les affirmations avant d'accepter.</p>
   <label>Moteur IA
    <select id="aiProvider"><option value="ollama">Ollama (local)</option><option value="gemini">Google Gemini</option><option value="groq">Groq</option><option value="mistral">Mistral AI</option><option value="openrouter">OpenRouter</option></select>
   </label>
   <label>Offre d'emploi
    <textarea id="jobOffer" rows="10" maxlength="20000" placeholder="Colle ici le texte complet de l'offre..."></textarea>
   </label>
   <button type="button" id="tailor" class="primary">Proposer un CV adapté</button>
   <div id="aiReview" hidden>
    <h3>Proposition à vérifier</h3>
    <p>Vérifie notamment les compétences, responsabilités et réalisations. La proposition ne sera appliquée qu'après confirmation.</p>
    <pre id="aiChanges" style="white-space:pre-wrap;max-height:440px;overflow:auto"></pre>
    <button type="button" id="acceptAi" class="primary">Accepter la proposition</button>
    <button type="button" id="discardAi" class="secondary">Rejeter</button>
   </div>
  </section>
 </div>
</main>
<div id="toast" role="status" aria-live="polite"></div>
<script>window.CV_CSRF = <?php echo json_encode($csrf,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_QUOT|JSON_HEX_APOS); ?>;
window.CV_API_URL = <?php echo json_encode($baseUrl.'api.php',JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_QUOT|JSON_HEX_APOS); ?>;</script>
<script src="<?=htmlspecialchars($baseUrl, ENT_QUOTES)?>app.js" defer></script>
</body></html>
