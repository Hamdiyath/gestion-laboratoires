{{-- PROVISOIRE : mise en page à remplacer par celle d'Ezéckiel (mêmes champs, mêmes variables). --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - Gestion des laboratoires</title>
</head>
<body>
    <h1>{{ $title }}</h1>
    <form method="POST" action="{{ $action }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $email }}">
        @error('email')
            <p>{{ $message }}</p>
        @enderror
        <label>Nouveau mot de passe (8 caractères minimum)
            <input type="password" name="password" autocomplete="new-password" required>
        </label>
        @error('password')
            <p>{{ $message }}</p>
        @enderror
        <label>Confirmation
            <input type="password" name="password_confirmation" autocomplete="new-password" required>
        </label>
        <button type="submit">Enregistrer</button>
    </form>
</body>
</html>
