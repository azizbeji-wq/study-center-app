<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <title>Code de vérification</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f5f4f8; margin: 0; padding: 24px; color: #1e1a2b;">
  <div style="max-width: 520px; margin: 0 auto; background: #ffffff; border-radius: 16px; border: 1px solid #e5e7eb; padding: 32px;">
    <h1 style="margin: 0 0 8px 0; font-size: 20px; color: #4f3f7a;">Centre d'Études</h1>
    <p style="margin: 0 0 20px 0; font-size: 14px; color: #5a5470;">
      Bonjour <strong>{{ $user->name }}</strong>,
    </p>
    <p style="margin: 0 0 16px 0; font-size: 14px; line-height: 1.5;">
      Voici votre code de vérification à 6 chiffres pour finaliser votre connexion :
    </p>
    <div style="background-color: #f3f1f8; border: 1px solid #d9d1ec; border-radius: 12px; padding: 18px; text-align: center; margin: 20px 0;">
      <span style="font-size: 32px; font-weight: bold; letter-spacing: 8px; color: #4f3f7a; font-family: 'Courier New', monospace;">
        {{ $code }}
      </span>
    </div>
    <p style="margin: 0 0 12px 0; font-size: 13px; color: #5a5470;">
      Ce code est valable pendant <strong>{{ $expiresInMinutes }} minutes</strong> et ne peut être utilisé qu'une seule fois.
    </p>
    <p style="margin: 0; font-size: 12px; color: #8b859d;">
      Si vous n'êtes pas à l'origine de cette demande de connexion, ignorez cet e-mail et changez votre mot de passe.
    </p>
  </div>
</body>
</html>
