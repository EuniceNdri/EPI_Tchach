<?php
/**
 * =============================================================
 * controllers/AuthController.php – Contrôleur d'authentification
 * =============================================================
 * Gère toutes les actions liées à l'authentification :
 *   - Connexion (login)
 *   - Inscription (register)
 *   - Déconnexion (logout)
 *   - Mot de passe oublié (forgotPassword)
 *   - Réinitialisation du mot de passe (resetPassword)
 * =============================================================
 */

if (defined('ROOT_PATH')) {
    require_once ROOT_PATH . '/app/Models/Identity/User.php';
    require_once ROOT_PATH . '/app/Models/Identity/Avatar.php';
} else {
    require_once dirname(__DIR__, 2) . '/Models/Identity/User.php';
    require_once dirname(__DIR__, 2) . '/Models/Identity/Avatar.php';
}

class AuthController {
    private User $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    private function renderAuthView(string $view, array $data): void {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $device = preg_match('/(?:iphone|ipod|windows phone|blackberry|opera mini|mobile|android.*mobile)/i', $userAgent)
            ? 'smartphone'
            : 'desktop';

        header('Vary: User-Agent');
        extract($data, EXTR_SKIP);
        require_once ROOT_PATH . '/resources/views/' . $device . '/auth/' . $view . '.php';
    }

    private function sendPasswordResetCode(string $email, string $code): bool {
        global $baseUrl;
        $environment = $GLOBALS['env'] ?? [];
        $from = getenv('MAIL_FROM') ?: ($environment['MAIL_FROM'] ?? '');
        if ($from === '') {
            $host = parse_url((string) $baseUrl, PHP_URL_HOST) ?: 'localhost';
            $from = 'no-reply@' . $host;
        }
        if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('L’adresse d’expédition des e-mails est invalide.');
        }

        $subject = 'Votre code de réinitialisation EPI Tchach';
        $body = "Bonjour,\n\n"
            . "Votre code de vérification est : {$code}\n\n"
            . "Ce code expire dans 10 minutes et ne peut être utilisé qu’une seule fois. "
            . "Ne le communiquez à personne.\n\n"
            . "Si vous n’êtes pas à l’origine de cette demande, ignorez cet e-mail.\n\n"
            . "EPI Tchach";
        $headers = [
            'From: EPI Tchach <' . $from . '>',
            'Content-Type: text/plain; charset=UTF-8',
            'X-Mailer: PHP/' . PHP_VERSION,
        ];

        return mail($email, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers));
    }

    private function clearPasswordResetSession(): void {
        unset(
            $_SESSION['password_reset_user_id'],
            $_SESSION['password_reset_email'],
            $_SESSION['password_reset_verified_at']
        );
    }

    private function persistSession(): void {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }

    private function passwordResetSessionIsVerified(): bool {
        return !empty($_SESSION['password_reset_user_id'])
            && !empty($_SESSION['password_reset_verified_at'])
            && (int) $_SESSION['password_reset_verified_at'] >= time() - 600;
    }

    /**
     * Page et traitement de la connexion
     */
    public function login(): void {
        global $baseUrl, $base, $assetBase, $asset;
        $error = '';
        $fieldErrors = [];
        $success = $_SESSION['flash_success'] ?? '';
        unset($_SESSION['flash_success']);
        $inviteToken = (string)($_GET['zone_invite_token'] ?? $_POST['zone_invite_token'] ?? '');
        if (preg_match('/^[a-f0-9]{64}$/', $inviteToken)) {
            $_SESSION['pending_zone_invite_token'] = $inviteToken;
        }

        // Si l'utilisateur est déjà connecté, rediriger selon son rôle
        if (!empty($_SESSION['user_id'])) {
            $currentRole = strtolower(trim($_SESSION['user_role'] ?? 'etudiant'));
            $pendingToken = (string)($_SESSION['pending_zone_invite_token'] ?? '');
            unset($_SESSION['pending_zone_invite_token']);
            $destination = preg_match('/^[a-f0-9]{64}$/', $pendingToken)
                ? url('zone/invite-link?token=' . rawurlencode($pendingToken))
                : (($currentRole === 'administrateur' || $currentRole === 'admin') ? url('admin') : url('salon'));
            if (headers_sent()) {
                echo "<script>window.location.href=" . json_encode($destination) . ";</script>";
                exit;
            }
            header('Location: ' . $destination);
            exit;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $mot_de_passe = (string)($_POST['mot_de_passe'] ?? '');

            if ($email === '' && $mot_de_passe === '') {
                $error = "Veuillez renseigner votre adresse email et votre mot de passe.";
                $fieldErrors = ['email' => $error, 'mot_de_passe' => $error];
            } elseif ($email === '') {
                $error = "Veuillez renseigner votre adresse email.";
                $fieldErrors['email'] = $error;
            } elseif ($mot_de_passe === '') {
                $error = "Veuillez renseigner votre mot de passe.";
                $fieldErrors['mot_de_passe'] = $error;
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "L'adresse email saisie n'est pas valide. Vérifiez son format puis réessayez.";
                $fieldErrors['email'] = $error;
            } elseif (!$this->userModel->getPdo() instanceof PDO) {
                http_response_code(503);
                $error = "La connexion est momentanément indisponible. Réessayez dans quelques instants.";
            } else {
                try {
                    $user = $this->userModel->login($email, $mot_de_passe);
                } catch (PDOException $exception) {
                    error_log('Connexion utilisateur impossible : ' . $exception->getMessage());
                    http_response_code(503);
                    $error = "La connexion est momentanément indisponible. Réessayez dans quelques instants.";
                    $user = false;
                }

                if ($user) {
                    $rawRole = strtolower(trim($user['role'] ?? 'etudiant'));
                    $normalizedRole = ($rawRole === 'admin' || $rawRole === 'administrateur') ? 'administrateur' : $rawRole;

                    // Initialisation des variables de session
                    $_SESSION['user_id'] = (int) $user['id'];
                    $_SESSION['user_nom'] = $user['nom'] ?? '';
                    $_SESSION['user_prenom'] = $user['prenom'] ?? '';
                    $_SESSION['user_email'] = $user['email'] ?? $email;
                    $_SESSION['user_role'] = $normalizedRole;
                    $_SESSION['user_avatar'] = $user['avatar_url'] ?? null;
                    $_SESSION['user_bio'] = $user['biographie'] ?? null;
                    $_SESSION['user_filiere'] = $user['filiere'] ?? null;
                    $_SESSION['user_annee'] = $user['annee'] ?? null;
                    $_SESSION['user_modules'] = $user['modules_enseignes'] ?? null;

                    // Redirection automatique selon le rôle :
                    // Administrateur -> /admin (Dashboard)
                    // Étudiant, Professeur, Délégué -> /salon (Salon Général)
                    $pendingToken = (string)($_SESSION['pending_zone_invite_token'] ?? '');
                    unset($_SESSION['pending_zone_invite_token']);
                    $targetUrl = preg_match('/^[a-f0-9]{64}$/', $pendingToken)
                        ? url('zone/invite-link?token=' . rawurlencode($pendingToken))
                        : (($normalizedRole === 'administrateur') ? url('admin') : url('salon'));

                    if (headers_sent()) {
                        echo "<script>window.location.href=" . json_encode($targetUrl) . ";</script>";
                        echo "<noscript><meta http-equiv='refresh' content='0;url=" . htmlspecialchars($targetUrl) . "'></noscript>";
                        exit;
                    }

                    header('Location: ' . $targetUrl);
                    exit;
                } else {
                    if ($error === '') {
                        $error = match ($this->userModel->getLastLoginFailure()) {
                            'database' => "La connexion est momentanément indisponible. Réessayez dans quelques instants.",
                            'inactive' => "Ce compte est désactivé. Contactez un administrateur.",
                            'invalid_password' => "Mot de passe incorrect. Vérifiez votre saisie puis réessayez.",
                            default => "Adresse email ou mot de passe incorrect.",
                        };
                    }
                    $fieldErrors['mot_de_passe'] = $error;
                }
            }
        }

        $this->renderAuthView('login', compact('baseUrl', 'base', 'assetBase', 'asset', 'error', 'fieldErrors', 'success'));
    }

    /**
     * Page et traitement de l'inscription
     */
    public function register(): void {
        global $baseUrl, $base, $assetBase, $asset;
        $error = '';
        $fieldErrors = [];
        $success = '';
        $registerErrorStep = 1;
        $inviteToken = (string)($_GET['zone_invite_token'] ?? $_POST['zone_invite_token'] ?? '');
        if (preg_match('/^[a-f0-9]{64}$/', $inviteToken)) {
            $_SESSION['pending_zone_invite_token'] = $inviteToken;
        }

        if (!empty($_SESSION['user_id'])) {
            header('Location: ' . url('profile'));
            exit;
        }

        if (!$this->userModel->getPdo() instanceof PDO) {
            http_response_code(503);
            $error = "L'inscription est momentanément indisponible. Réessayez dans quelques instants.";
        }

        // Récupérer les zones de filières existantes pour l'interface
        $availableFilieres = $this->userModel->getAvailableFiliereZones();

        // Récupérer l'année scolaire active pour la promotion
        $activeSchoolYear = null;
        if ($this->userModel->getPdo() instanceof PDO) {
            $yearStmt = $this->userModel->getPdo()->query("SELECT * FROM annees_scolaires WHERE est_active = 1 LIMIT 1");
            $activeSchoolYear = $yearStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $this->userModel->getPdo() instanceof PDO) {
            $nom = trim((string)($_POST['nom'] ?? ''));
            $prenom = trim((string)($_POST['prenom'] ?? ''));
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $role = (string)($_POST['role'] ?? 'etudiant');
            $mot_de_passe = (string)($_POST['mot_de_passe'] ?? '');
            $confirmer_mot_de_passe = (string)($_POST['confirmer_mot_de_passe'] ?? '');
            $cgu = !empty($_POST['cgu']);

            // Données spécifiques aux rôles
            $filiereInput = trim($_POST['filiere'] ?? '');
            $autreFiliere = trim($_POST['autre_filiere'] ?? '');
            $profFilieres = isset($_POST['prof_filieres']) && is_array($_POST['prof_filieres']) ? $_POST['prof_filieres'] : [];
            $modulesEnseignes = trim($_POST['modules_enseignes'] ?? '');
            $annee = filter_input(INPUT_POST, 'annee', FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 5],
            ]);
            $annee = $annee !== false && $annee !== null ? (int)$annee : null;
            $anneeScolaireId = filter_input(INPUT_POST, 'annee_scolaire_id', FILTER_VALIDATE_INT);
            if (!$anneeScolaireId && !empty($activeSchoolYear['id'])) {
                $anneeScolaireId = (int)$activeSchoolYear['id'];
            }

            // Normalisation de la filière étudiante
            $filiereFinale = null;
            if ($role === 'etudiant') {
                if ($filiereInput === 'autre' || empty($filiereInput)) {
                    $filiereFinale = $autreFiliere;
                } else {
                    $filiereFinale = $filiereInput;
                }
            } elseif ($role === 'professeur') {
                if (!empty($profFilieres)) {
                    $filiereFinale = implode(', ', array_filter(array_map('trim', $profFilieres)));
                }
            }

            if (empty($nom) || empty($prenom) || empty($email) || empty($mot_de_passe)) {
                $error = "Tous les champs obligatoires doivent être renseignés.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Veuillez saisir une adresse email valide.";
            } elseif (!$cgu) {
                $error = "Vous devez accepter la charte d'utilisation et le règlement de l'école.";
            } elseif ($mot_de_passe !== $confirmer_mot_de_passe) {
                $error = "Les deux mots de passe ne correspondent pas.";
            } elseif (strlen($mot_de_passe) < 8) {
                $error = "Le mot de passe doit comporter au moins 8 caractères.";
            } elseif ($role === 'etudiant' && empty($filiereFinale)) {
                $error = "Veuillez choisir ou renseigner votre filière d'études.";
            } elseif ($role === 'etudiant' && $annee === null) {
                $error = "Veuillez renseigner votre année d’études.";
            } elseif ($role === 'professeur' && empty($modulesEnseignes) && empty($profFilieres)) {
                $error = "En tant que professeur, veuillez indiquer vos modules d'enseignement ou vos filières rattachées.";
            } else {
                $userId = false;
                $avatarUrl = null;
                try {
                    if ($this->userModel->emailExists($email)) {
                        $error = "Cette adresse email est déjà associée à un compte. Connectez-vous ou utilisez une autre adresse.";
                    } else {
                        $avatarUrl = Avatar::storeUploadedFile($_FILES['avatar'] ?? []);
                        $userId = $this->userModel->register(
                            $email,
                            $mot_de_passe,
                            $nom,
                            $prenom,
                            $role,
                            $filiereFinale,
                            $modulesEnseignes,
                            $profFilieres,
                            $avatarUrl,
                            $annee,
                            $anneeScolaireId
                        );
                        if (!$userId) {
                            Avatar::removeStoredFile($avatarUrl);
                            $avatarUrl = null;
                        }
                    }

                if (!empty($userId)) {
                    // Auto-connexion immédiate de l'utilisateur inscrit
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['user_nom'] = $nom;
                    $_SESSION['user_prenom'] = $prenom;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_role'] = $role;
                    $_SESSION['user_filiere'] = $filiereFinale;
                    $_SESSION['user_annee'] = $annee;
                    $_SESSION['user_modules'] = $modulesEnseignes;
                    $_SESSION['user_avatar'] = $avatarUrl;
                    $_SESSION['user_bio'] = null;

                    // Message d'accueil informatif
                    if ($role === 'etudiant') {
                        $zoneTrouvee = $this->userModel->findZoneByFiliereName($filiereFinale);
                        if ($zoneTrouvee) {
                            $_SESSION['flash_success'] = "Bienvenue sur EPI Tchach ! Vous avez été automatiquement rattaché au salon {$zoneTrouvee['nom']}.";
                        } else {
                            $_SESSION['flash_success'] = "Bienvenue sur EPI Tchach ! Votre compte est créé. La zone de la filière \"{$filiereFinale}\" n'existant pas encore, une notification a été envoyée aux administrateurs pour son ouverture immédiate.";
                        }
                    } else {
                        $_SESSION['flash_success'] = "Bienvenue sur EPI Tchach ! Votre compte enseignant a été configuré avec succès.";
                    }

                    $pendingToken = (string)($_SESSION['pending_zone_invite_token'] ?? '');
                    unset($_SESSION['pending_zone_invite_token']);
                    $targetUrl = preg_match('/^[a-f0-9]{64}$/', $pendingToken)
                        ? url('zone/invite-link?token=' . rawurlencode($pendingToken))
                        : (($role === 'administrateur') ? url('admin') : url('salon'));
                    header('Location: ' . $targetUrl);
                    exit;
                } elseif ($error === '') {
                    $error = "Une erreur est survenue lors de l'enregistrement. Veuillez réessayer.";
                }
                } catch (InvalidArgumentException $exception) {
                    Avatar::removeStoredFile($avatarUrl);
                    $error = $exception->getMessage();
                } catch (PDOException $exception) {
                    Avatar::removeStoredFile($avatarUrl);
                    error_log('Inscription utilisateur impossible : ' . $exception->getMessage());
                    $databaseErrorCode = (int)($exception->errorInfo[1] ?? 0);
                    $error = $databaseErrorCode === 1062
                        ? "Cette adresse email est déjà associée à un compte. Connectez-vous ou utilisez une autre adresse."
                        : "La création du compte est momentanément indisponible. Vérifiez les informations puis réessayez.";
                    if ($databaseErrorCode !== 1062) {
                        http_response_code(503);
                    }
                } catch (RuntimeException $exception) {
                    Avatar::removeStoredFile($avatarUrl);
                    error_log('Stockage de la photo de profil impossible : ' . $exception->getMessage());
                    http_response_code(503);
                    $error = "La photo de profil n'a pas pu être enregistrée. Réessayez dans quelques instants.";
                }
            }
        }

        if ($error !== '') {
            if (stripos($error, 'mot de passe') !== false || stripos($error, 'charte') !== false) {
                $registerErrorStep = 3;
            } elseif (stripos($error, 'filière') !== false || stripos($error, 'professeur') !== false) {
                $registerErrorStep = 2;
            }
        }

        $this->renderAuthView('register', compact(
            'baseUrl',
            'base',
            'assetBase',
            'asset',
            'error',
            'fieldErrors',
            'success',
            'registerErrorStep',
            'availableFilieres',
            'activeSchoolYear'
        ));
    }

    /**
     * Déconnexion de l'utilisateur
     */
    public function logout(): void {
        $_SESSION = [];
        if (session_id() !== '' || headers_sent() === false) {
            session_destroy();
        }
        header('Location: ' . url('login'));
        exit;
    }

    /**
     * Demande de réinitialisation de mot de passe
     */
    public function forgotPassword(): void {
        global $baseUrl, $base, $assetBase, $asset;
        $error = '';
        $fieldErrors = [];
        $success = '';

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $email = strtolower(trim((string)($_POST['email'] ?? '')));

            if ($email === '') {
                $error = "Veuillez saisir votre adresse email.";
                $fieldErrors['email'] = $error;
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "L'adresse email saisie n'est pas valide. Vérifiez son format puis réessayez.";
                $fieldErrors['email'] = $error;
            } else {
                $request = $this->userModel->createPasswordResetCode($email);
                $this->clearPasswordResetSession();
                $_SESSION['password_reset_email'] = $email;
                $_SESSION['password_reset_user_id'] = $request['user_id'] ?? 0;

                if (($request['status'] ?? '') === 'sent') {
                    try {
                        $sent = $this->sendPasswordResetCode($request['email'], $request['code']);
                    } catch (RuntimeException $exception) {
                        error_log('Configuration d’envoi du code de réinitialisation invalide : ' . $exception->getMessage());
                        $sent = false;
                    }
                    if (!$sent) {
                        $this->userModel->invalidatePasswordResetCode((int) $request['user_id']);
                        $this->clearPasswordResetSession();
                        error_log('Envoi du code de réinitialisation impossible.');
                        http_response_code(503);
                        $error = "Le service d’envoi des codes est momentanément indisponible. Réessayez plus tard.";
                    }
                }

                if ($error === '') {
                    $this->persistSession();
                    header('Location: ' . url('verify-reset-code'), true, 303);
                    exit;
                }
            }
        }

        $this->renderAuthView('forgot-password', compact('baseUrl', 'base', 'assetBase', 'asset', 'error', 'fieldErrors', 'success'));
    }

    /**
     * Vérification du code de récupération reçu par e-mail.
     */
    public function verifyResetCode(): void {
        global $baseUrl, $base, $assetBase, $asset;
        $error = '';
        $userId = (int) ($_SESSION['password_reset_user_id'] ?? 0);
        $email = (string) ($_SESSION['password_reset_email'] ?? '');
        $success = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
            ? "Si un compte est associé à cette adresse, un code a été envoyé. Vérifiez aussi vos courriers indésirables."
            : '';

        if ($email === '') {
            header('Location: ' . url('forgot-password'), true, 303);
            exit;
        }

        $localPart = strstr($email, '@', true);
        $domain = substr(strrchr($email, '@') ?: '', 1);
        $maskedEmail = $localPart !== false && $localPart !== ''
            ? substr($localPart, 0, 1) . str_repeat('•', min(5, max(2, strlen($localPart) - 1))) . '@' . $domain
            : 'votre adresse e-mail';

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (($_POST['action'] ?? '') === 'resend') {
                if ($userId > 0) {
                    $user = $this->userModel->findById($userId);
                    $request = $user ? $this->userModel->createPasswordResetCode((string) $user['email']) : null;
                    if (($request['status'] ?? '') === 'sent') {
                        try {
                            $sent = $this->sendPasswordResetCode($request['email'], $request['code']);
                        } catch (RuntimeException $exception) {
                            error_log('Configuration d’envoi du code de réinitialisation invalide : ' . $exception->getMessage());
                            $sent = false;
                        }
                        if (!$sent) {
                            $this->userModel->invalidatePasswordResetCode($userId);
                            error_log('Renvoi du code de réinitialisation impossible.');
                            http_response_code(503);
                            $error = "Le service d’envoi des codes est momentanément indisponible. Réessayez plus tard.";
                        } else {
                            unset($_SESSION['password_reset_verified_at']);
                            $success = "Un nouveau code a été envoyé. Il expire dans 10 minutes.";
                        }
                    } elseif (($request['status'] ?? '') === 'cooldown') {
                        $error = "Attendez une minute avant de demander un autre code.";
                    } else {
                        $error = "Impossible de renvoyer le code. Recommencez la demande.";
                    }
                } else {
                    $success = "Si un compte est associé à cette adresse, un code vous a été envoyé.";
                }
            } else {
                $code = trim((string) ($_POST['code'] ?? ''));
                $result = $userId > 0
                    ? $this->userModel->verifyPasswordResetCode($userId, $code)
                    : 'missing';
                if ($result === 'verified') {
                    $_SESSION['password_reset_verified_at'] = time();
                    $this->persistSession();
                    header('Location: ' . url('reset-password'), true, 303);
                    exit;
                }
                $error = "Le code est invalide, expiré ou le nombre d’essais est dépassé. Demandez un nouveau code.";
            }
        }

        $this->renderAuthView('verify-reset-code', compact('baseUrl', 'base', 'assetBase', 'asset', 'error', 'success', 'maskedEmail'));
    }

    /**
     * Page de réinitialisation du mot de passe
     */
    public function resetPassword(): void {
        global $baseUrl, $base, $assetBase, $asset;
        $error = '';
        $fieldErrors = [];
        $success = '';
        $userId = (int) ($_SESSION['password_reset_user_id'] ?? 0);

        if (!$this->passwordResetSessionIsVerified()) {
            $this->clearPasswordResetSession();
            $this->persistSession();
            header('Location: ' . url('forgot-password'), true, 303);
            exit;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $nouveau_mot_de_passe = (string) ($_POST['nouveau_mot_de_passe'] ?? '');
            $confirmer_mot_de_passe = (string) ($_POST['confirmer_mot_de_passe'] ?? '');

            if ($nouveau_mot_de_passe === '') {
                $error = "Veuillez saisir un nouveau mot de passe.";
                $fieldErrors['nouveau_mot_de_passe'] = $error;
            } elseif ($confirmer_mot_de_passe === '') {
                $error = "Veuillez confirmer votre nouveau mot de passe.";
                $fieldErrors['confirmer_mot_de_passe'] = $error;
            } elseif (strlen($nouveau_mot_de_passe) < 8) {
                $error = "Le mot de passe doit comporter au moins 8 caractères.";
                $fieldErrors['nouveau_mot_de_passe'] = $error;
            } elseif (!preg_match('/[A-Z]/', $nouveau_mot_de_passe) || !preg_match('/[0-9]/', $nouveau_mot_de_passe)) {
                $error = "Le mot de passe doit contenir au moins une majuscule et un chiffre.";
                $fieldErrors['nouveau_mot_de_passe'] = $error;
            } elseif (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $nouveau_mot_de_passe)) {
                $error = "Le mot de passe doit contenir au moins un caractère spécial.";
                $fieldErrors['nouveau_mot_de_passe'] = $error;
            } elseif ($nouveau_mot_de_passe !== $confirmer_mot_de_passe) {
                $error = "Les deux mots de passe saisis ne sont pas identiques.";
                $fieldErrors['confirmer_mot_de_passe'] = $error;
                $fieldErrors['nouveau_mot_de_passe'] = $error;
            } else {
                $resetStatus = $this->userModel->resetPassword($userId, $nouveau_mot_de_passe);
                if ($resetStatus === 'expired') {
                    $this->clearPasswordResetSession();
                    $error = "La vérification a expiré. Demandez un nouveau code.";
                } elseif ($resetStatus === 'reused') {
                    $error = "Choisissez un mot de passe différent de votre mot de passe actuel.";
                    $fieldErrors['nouveau_mot_de_passe'] = $error;
                } else {
                    $this->clearPasswordResetSession();
                    $_SESSION['flash_success'] = "Votre mot de passe a été mis à jour avec succès. Vous pouvez vous connecter.";
                    $this->persistSession();
                    header('Location: ' . url('login'), true, 303);
                    exit;
                }
            }
        }

        $this->renderAuthView('reset-password', compact('baseUrl', 'base', 'assetBase', 'asset', 'error', 'fieldErrors', 'success'));
    }
}
