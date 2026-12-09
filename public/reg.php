<?php
require __DIR__.'/../src/db.php';
$message=''; $new_id=null;
if (isset($_SESSION['user_id'])) redirect('index.php');
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_csrf();
    if (!throttle($pdo,'registration',5)) { http_response_code(429); exit('Příliš mnoho pokusů.'); }
    $name=trim(post('prezdivka')); $pass=post('password');
    $invite=getenv('APP_INVITE_CODE');
    if (!$invite || strlen($invite)<16 || !hash_equals($invite,post('invite'))) $message='Registrace vyžaduje platnou pozvánku.';
    elseif (!preg_match('/\A[a-zA-Z0-9_-]{3,32}\z/',$name)) $message='Přezdívka: 3–32 znaků (písmena, čísla, _ a -).';
    elseif (!valid_password($pass)||$pass!==post('password_confirm')) $message='Heslo musí mít 12–72 bajtů a shodovat se s potvrzením.';
    else {
        try {
            $pdo->prepare("INSERT INTO uzivatele (prezdivka,heslo,role) VALUES (?,?,'user')")->execute([$name,password_hash($pass,PASSWORD_DEFAULT)]);
            $new_id=$name;
        } catch(PDOException $e) { if($e->getCode()!=='23000') throw $e; $message='Přezdívka není dostupná.'; }
    }
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrace | Tournament Predictor</title>
    <link rel="stylesheet" href="app.css">
    <style>
        body { background-color: #f0f2f5; font-family: sans-serif; }
        .btn-game { background: linear-gradient(90deg, #2d307d 0%, #4a00e0 100%); transition: all 0.3s cubic-bezier(.25,.8,.25,1); background-size: 200% auto;box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .btn-game:hover { background-position: right center; transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,0.2), 0 0 15px rgba(74, 0, 224, 0.4); filter: brightness(1.1); }
        .btn-game:active { transform: translateY(1px); box-shadow: 0 2px 5px rgba(0,0,0,0.2); filter: brightness(0.9); }
        .game-card { background: white; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="game-card p-8 w-full max-w-md text-center">
        <img src="logo.svg" class="h-10 mx-auto mb-6">
        
        <?php if ($new_id): ?>
            <div class="bg-green-50 border border-green-200 p-6 rounded-lg">
                <h2 class="text-green-700 font-bold text-xl mb-2">Úspěch!</h2>
                <p class="text-gray-600 mb-4">Můžete se přihlásit jako: <strong><?php echo htmlspecialchars($new_id); ?></strong></p>
                <a href="index.php" class="block w-full btn-game text-white font-bold py-3 rounded uppercase text-center">Přejít k přihlášení</a>
            </div>
        <?php else: ?>
            <h1 class="text-xl font-bold mb-6 uppercase tracking-tight">Registrace hráče</h1>
            <?php if($message) echo "<p class='text-red-500 mb-4 font-bold'>".h($message)."</p>"; ?>
            
            <form method="POST" class="space-y-4 text-left">
                <?= csrf_field() ?>
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Přezdívka (pro přihlášení)</label>
                    <input name="prezdivka" type="text" placeholder="např. jenda99" class="w-full border p-3 rounded-md focus:ring-2 focus:ring-purple-500 outline-none" required>
                </div>
                <div><label class="block text-xs font-bold">Kód pozvánky</label><input name="invite" type="password" class="w-full border p-3 rounded-md" required></div>
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Heslo</label>
                    <input name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" placeholder="••••••" class="w-full border p-3 rounded-md focus:ring-2 focus:ring-purple-500 outline-none" required>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Heslo znovu</label>
                    <input name="password_confirm" type="password" minlength="12" maxlength="72" autocomplete="new-password" placeholder="••••••" class="w-full border p-3 rounded-md focus:ring-2 focus:ring-purple-500 outline-none" required>
                </div>
                <button type="submit" class="w-full btn-game text-white font-bold py-3 rounded-md uppercase shadow-lg">Zaregistrovat se</button>
            </form>
            <p class="mt-6 text-sm text-gray-500">Už máte účet? <a href="index.php" class="text-purple-600 font-bold">Přihlaste se</a></p>
        <?php endif; ?>
    </div>
</body>
</html>