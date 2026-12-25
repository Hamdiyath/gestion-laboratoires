{{-- PROVISOIRE : mise en page à remplacer par celle d'Ezéckiel (mêmes champs, mêmes noms de routes). --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mot de passe oublié - Gestion des laboratoires</title>
</head>
<body>
    <h1>Mot de passe oublié</h1>
    @if (session('status'))
        <p>{{ session('status') }}</p>
    @endif
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label>Adresse e-mail
            <input type="email" name="email" value="{{ old('email') }}" required>
        </label>
        @error('email')
            <p>{{ $message }}</p>
        @enderror
        <button type="submit">Envoyer le lien</button>
    </form>
    <a href="{{ route('login') }}">Retour à la connexion</a>
</body>
</html>
