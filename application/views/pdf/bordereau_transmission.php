<?php
$motif_labels = ['retraite' => 'Retraite', 'demission' => 'Démission', 'autre' => 'Autre'];

$fmt_date = function ($d) {
    if (empty($d)) return '-';
    $ts = strtotime((string)$d);
    return $ts ? date('d/m/Y', $ts) : '-';
};

$observations = htmlspecialchars($observations ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
$observations = trim($observations);

$qrDataUri = '';
try {
    $qrCode = new \Endroid\QrCode\QrCode($bordereau['reference'], null, null, 150, 0);
    $writer = new \Endroid\QrCode\Writer\PngWriter();
    $qrDataUri = $writer->write($qrCode)->getDataUri();
} catch (\Exception $e) {
    log_message('error', 'Echec generation QR bordereau ' . $bordereau['reference'] . ' : ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Bordereau de transmission</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { margin: 0 0 10px; }
        .header h2 { margin: 5px 0; color: #333; }
        .info { border: 1px solid #333; padding: 10px; margin-bottom: 20px; }
        .info p { margin: 3px 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #333; padding: 6px; text-align: left; font-size: 10px; }
        th { background: #444; color: white; }
        .signatures { width: 100%; margin-top: 40px; }
        .signatures td { width: 50%; border: none; padding: 0 20px; vertical-align: top; }
        .sign-label { font-weight: bold; margin: 0 0 5px; }
        .sign-box { height: 60px; border: 1px solid #333; margin: 0 0 10px; }
        .sign-line { margin: 3px 0; }
        .qr-wrapper { text-align: center; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Service des Archives</h1>
        <h2>Bordereau de transmission de dossiers du personnel sortant</h2>
    </div>

    <div class="info">
        <p><strong>Référence :</strong> <?= htmlspecialchars($bordereau['reference']) ?></p>
        <p><strong>Date :</strong> <?= htmlspecialchars(date('d/m/Y', strtotime($bordereau['created_at']))) ?></p>
        <p><strong>Expéditeur :</strong> Service des Ressources Humaines (SRH)</p>
        <p><strong>Destinataire :</strong> Service des Archives</p>
        <?php if ($observations !== ''): ?>
        <p><strong>Observations :</strong> <?= $observations ?></p>
        <?php endif; ?>
    </div>

    <?php if (!empty($items)): ?>
    <table>
        <thead>
            <tr>
                <th>N°</th><th>Nom</th><th>Prénom</th><th>Matricule</th>
                <th>Motif</th><th>Date sortie</th><th>Date transmission</th><th>N° boîte</th><th>Nb fichiers</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $i => $item): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= htmlspecialchars($item['nom'] ?? '') ?></td>
                <td><?= htmlspecialchars($item['prenom'] ?? '') ?></td>
                <td><?= htmlspecialchars($item['matricule'] ?? '') ?></td>
                <td><?= htmlspecialchars($motif_labels[$item['motif_sortie'] ?? ''] ?? ($item['motif_sortie'] ?? '')) ?></td>
                <td><?= htmlspecialchars($fmt_date($item['date_sortie'] ?? null)) ?></td>
                <td><?= htmlspecialchars($fmt_date($item['date_transmission'] ?? null)) ?></td>
                <td><?= htmlspecialchars($item['numero_boite'] ?? '') ?></td>
                <td><?= (int)($item['fichiers_count'] ?? 0) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p><strong>Total :</strong> <?= count($items) ?> dossiers</p>
    <?php endif; ?>

    <?php if ($qrDataUri !== ''): ?>
    <div class="qr-wrapper">
        <img src="<?= $qrDataUri ?>" alt="QR <?= htmlspecialchars($bordereau['reference']) ?>" width="120" height="120">
        <p><?= htmlspecialchars($bordereau['reference']) ?></p>
    </div>
    <?php endif; ?>

    <table class="signatures">
        <tr>
            <td>
                <p class="sign-label">Remis par :</p>
                <div class="sign-box"></div>
                <p class="sign-line">Nom :</p>
                <p class="sign-line">Date :</p>
            </td>
            <td>
                <p class="sign-label">Reçu par :</p>
                <div class="sign-box"></div>
                <p class="sign-line">Nom :</p>
                <p class="sign-line">Date :</p>
            </td>
        </tr>
    </table>
</body>
</html>
