<?php
// 1. CONFIGURATION DE LA BASE DE DONNÉES (À modifier avec vos accès hébergeur)
$host = 'localhost';
$dbname = 'cooperative';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}

// 2. CRÉATION AUTOMATIQUE DES TABLES ET DES 5 MEMBRES AU PREMIER CHARGEMENT
$pdo->exec("CREATE TABLE IF NOT EXISTS membres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    epargne DECIMAL(15,2) DEFAULT 0.00,
    credit DECIMAL(15,2) DEFAULT 0.00
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    membre_id INT,
    type_op VARCHAR(50),
    montant DECIMAL(15,2),
    date_op TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (membre_id) REFERENCES membres(id)
)");

// Vérifier si la table des membres est vide pour insérer les 5 membres par défaut
$stmt = $pdo->query("SELECT COUNT(*) FROM membres");
if ($stmt->fetchColumn() == 0) {
    for ($i = 1; $i <= 5; $i++) {
        $pdo->prepare("INSERT INTO membres (nom) VALUES (?)")->execute(["Membre $i"]);
    }
}

// 3. TRAITEMENT DES FORMULAIRES (POST)
// Enregistrement d'une opération
if (isset($_POST['action']) && $_POST['action'] == 'add_transaction') {
    $membre_id = intval($_POST['membre_id']);
    $type_op = $_POST['type_op'];
    $montant = floatval($_POST['montant']);

    if ($montant > 0) {
        // Insérer la transaction
        $stmt = $pdo->prepare("INSERT INTO transactions (membre_id, type_op, montant) VALUES (?, ?, ?)");
        $stmt->execute([$membre_id, $type_op, $montant]);

        // Mettre à jour les soldes du membre
        if ($type_op == 'Épargne') {
            $pdo->prepare("UPDATE membres SET epargne = epargne + ? WHERE id = ?")->execute([$montant, $membre_id]);
        } elseif ($type_op == 'Emprunt de crédit') {
            $pdo->prepare("UPDATE membres SET credit = credit + ? WHERE id = ?")->execute([$montant, $membre_id]);
        } elseif ($type_op == 'Remboursement de crédit') {
            $pdo->prepare("UPDATE membres SET credit = credit - ? WHERE id = ?")->execute([$montant, $membre_id]);
        }
    }
    header("Location: index.php");
    exit();
}

// Modification des noms des membres
if (isset($_POST['action']) && $_POST['action'] == 'update_names') {
    foreach ($_POST['noms'] as $id => $nom) {
        if (!empty(trim($nom))) {
            $pdo->prepare("UPDATE membres SET nom = ? WHERE id = ?")->execute([trim($nom), $id]);
        }
    }
    header("Location: index.php");
    exit();
}

// 4. RÉCUPÉRATION DES DONNÉES POUR L'AFFICHAGE
$membres = $pdo->query("SELECT * FROM membres")->fetchAll();
$transactions = $pdo->query("SELECT t.*, m.nom FROM transactions t JOIN membres m ON t.membre_id = m.id ORDER BY t.date_op DESC LIMIT 10")->fetchAll();

// Calculs globaux
$total_epargne = 0;
$total_credit = 0;
foreach ($membres as $m) {
    $total_epargne += $m['epargne'];
    $total_credit += $m['credit'];
}
$caisse_disponible = $total_epargne - $total_credit;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cooperative Notre Temps - Gestion</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        .color-vert { color: #2d6a4f; }
        .bg-vert { background-color: #2d6a4f; }
        .bg-vert-hover:hover { background-color: #1b4332; }
        .color-rouge { color: #a61c1c; }
        .bg-rouge { background-color: #a61c1c; }
        .bg-rouge-hover:hover { background-color: #7a1212; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans min-h-screen">

    <nav class=" bg-emerald-500 shadow-md border-b-4 border-[#2d6a4f] p-4">
        <div class="max-w-6xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-6">
            <div class="flex items-center gap-4 ml-70">
                <img src="image.jpeg" alt="Logo CNT" class="w-40 h-40 ">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Cooperative Notre Temps</h1>
                    <p class="text-sm font-semibold tracking-widest text-[#a61c1c] uppercase">Cohésion - Entraide - Travail</p>
                </div>
            </div>
            <!-- <div class="bg-gray-100 px-4 py-2 rounded-full text-xs font-medium text-gray-500 shadow-inner">
                Suivi Interne (Base MySQL)
            </div> -->
        </div>
    </nav>

    <main class="max-w-6xl mx-auto p-4 sm:p-6 space-y-6">

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-[#2d6a4f]">
                <p class="text-sm font-medium text-gray-500 uppercase">Total Épargne Globale</p>
                <p class="text-3xl font-bold text-gray-900 mt-1"><?= number_format($total_epargne, 0, ',', ' ') ?> F</p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-[#a61c1c]">
                <p class="text-sm font-medium text-gray-500 uppercase">Total Crédits en Cours</p>
                <p class="text-3xl font-bold text-gray-900 mt-1"><?= number_format($total_credit, 0, ',', ' ') ?> F</p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-blue-500">
                <p class="text-sm font-medium text-gray-500 uppercase">Caisse Disponible</p>
                <p class="text-3xl font-bold text-blue-600 mt-1"><?= number_format($caisse_disponible, 0, ',', ' ') ?> F</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 lg:col-span-1">
                <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-vert"></span> Enregistrer une opération
                </h2>
                <form action="index.php" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="add_transaction">
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Membre concerné</label>
                        <select name="membre_id" class="w-full border border-gray-300 rounded-lg p-2.5 bg-white shadow-sm focus:border-[#2d6a4f] focus:ring-1 focus:ring-[#2d6a4f] outline-none" required>
                            <?php foreach ($membres as $m): ?>
                                <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nom']) ?></option>
                           <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Type d'opération</label>
                        <select name="type_op" class="w-full border border-gray-300 rounded-lg p-2.5 bg-white shadow-sm focus:border-[#2d6a4f] focus:ring-1 focus:ring-[#2d6a4f] outline-none" required>
                            <option value="Épargne">Épargne (+)</option>
                            <option value="Emprunt de crédit">Emprunt de crédit (+)</option>
                            <option value="Remboursement de crédit">Remboursement de crédit (-)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Montant (F)</label>
                        <input type="number" name="montant" step="any" min="1" class="w-full border border-gray-300 rounded-lg p-2.5 shadow-sm focus:border-[#2d6a4f] focus:ring-1 focus:ring-[#2d6a4f] outline-none" placeholder="Ex: 5000" required>
                    </div>

                    <button type="submit" class="w-full text-white bg-vert bg-vert-hover font-medium rounded-lg text-sm px-5 py-3 text-center shadow-md transition cursor-pointer">
                        Valider l'opération
                    </button>
                </form>
            </div>

            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 lg:col-span-2">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-rouge"></span> État des 5 Membres
                    </h2>
                    <button onclick="document.getElementById('modal-noms').classList.remove('hidden')" class="text-xs font-semibold text-gray-500 hover:text-gray-800 bg-gray-100 hover:bg-gray-200 px-3 py-1.5 rounded-lg transition cursor-pointer">
                        Modifier les prénoms
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-500">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                            <tr>
                                <th class="px-4 py-3">Nom du Membre</th>
                                <th class="px-4 py-3 text-right">Épargne Totale</th>
                                <th class="px-4 py-3 text-right">Crédit Restant</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($membres as $m): ?>
                                <tr class="bg-white hover:bg-gray-50 text-gray-900 font-medium">
                                    <td class="px-4 py-4 font-semibold"><?= htmlspecialchars($m['nom']) ?></td>
                                    <td class="px-4 py-4 text-right text-emerald-600"><?= number_format($m['epargne'], 0, ',', ' ') ?> F</td>
                                    <td class="px-4 py-4 text-right <?= $m['credit'] > 0 ? 'text-red-600' : 'text-gray-400' ?>"><?= number_format($m['credit'], 0, ',', ' ') ?> F</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <h2 class="text-lg font-bold text-gray-900 mb-4">Historique et Journal des operations</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-500">
                    <thead class="text-xs text-gray-400 uppercase bg-gray-50">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Membre</th>
                            <th class="px-4 py-3">Type d'opération</th>
                            <th class="px-4 py-3 text-right">Montant</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        <?php if(empty($transactions)): ?>
                            <tr><td colspan="4" class="px-4 py-4 text-center text-gray-400">Aucune transaction enregistrée pour le moment.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($transactions as $t): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-xs text-gray-400"><?= date('d/m/Y H:i', strtotime($t['date_op'])) ?></td>
                                <td class="px-4 py-3 font-medium text-gray-900"><?= htmlspecialchars($t['nom']) ?></td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 rounded text-xs font-semibold <?= $t['type_op'] == 'Épargne' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' ?>">
                                        <?= htmlspecialchars($t['type_op']) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-gray-900"><?= number_format($t['montant'], 0, ',', ' ') ?> F</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <footer class="bg-gray-100 p-6 rounded-xl text-center max-w-2xl mx-auto border border-gray-200">
            <p class="text-sm italic text-gray-600">
                "Après l'épreuve de notre élevage de poules, notre force reste intacte. À travers l'épargne et le crédit, nous construisons l'avenir de Notre Temps."
            </p>
        </footer>
    </main>

    <div id="modal-noms" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-xl p-6 max-w-md w-full shadow-2xl space-y-4">
            <h3 class="text-lg font-bold text-gray-900">Modifier les prénoms des 5 membres</h3>
            <form action="index.php" method="POST" class="space-y-3">
                <input type="hidden" name="action" value="update_names">
                <?php foreach ($membres as $m): ?>
                    <div class="flex items-center gap-2">
                        <label class="text-xs text-gray-400 w-20 font-medium">Position <?= $m['id'] ?></label>
                        <input type="text" name="noms[<?= $m['id'] ?>]" value="<?= htmlspecialchars($m['nom']) ?>" class="w-full border border-gray-300 rounded-lg p-2 shadow-sm text-sm outline-none focus:border-[#2d6a4f]" required>
                    </div>
                <?php endforeach; ?>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('modal-noms').classList.add('hidden')" class="px-4 py-2 text-sm font-medium text-gray-500 hover:bg-gray-100 rounded-lg cursor-pointer">Annuler</button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-vert bg-vert-hover rounded-lg shadow cursor-pointer">Sauvegarder</button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>