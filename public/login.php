<?php
session_start();

// Weiterleitung wenn bereits eingeloggt
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bitree - Login</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 500px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
        }
        .login-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        input[type="text"], input[type="email"], input[type="password"] {
            width: 100%;
            padding: 15px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }
        input[type="text"]:focus, input[type="email"]:focus, input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
        }
        .login-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            width: 100%;
            transition: transform 0.2s;
        }
        .login-btn:hover {
            transform: translateY(-2px);
        }
        .login-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        .success {
            background: #e8f5e8;
            color: #2e7d32;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #4caf50;
        }
        .error {
            background: #ffebee;
            color: #c62828;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #f44336;
        }
        .login-options {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        .login-options a {
            color: #667eea;
            text-decoration: none;
            margin: 0 10px;
        }
        .login-options a:hover {
            text-decoration: underline;
        }
        .login-method {
            margin-bottom: 15px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
            font-size: 14px;
            color: #666;
        }
        .login-method input[type="radio"] {
            margin-right: 8px;
        }
        .forgot-password {
            text-align: right;
            margin-top: 5px;
        }
        .forgot-password a {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
        }
        .demo-info {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #2196f3;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🔐 Bitree Login</h1>
        <p>Melden Sie sich mit Ihren Zugangsdaten an</p>
    </div>

    <?php
    $message = '';
    $messageType = '';

    // Login verarbeiten
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $databasePath = __DIR__ . '/../database/bitree.sqlite';
        
        try {
            if (!file_exists($databasePath)) {
                throw new Exception("Datenbank nicht gefunden. Bitte führen Sie zuerst first-run.php aus.");
            }

            $pdo = new PDO("sqlite:$databasePath");
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $loginMethod = $_POST['login_method'] ?? 'username';
            $loginValue = trim($_POST['login_value'] ?? '');
            $password = $_POST['password'] ?? '';

            $errors = [];

            // Validierung
            if (empty($loginValue)) {
                $errors[] = ($loginMethod === 'email') ? "E-Mail ist erforderlich" : "Username ist erforderlich";
            }

            if (empty($password)) {
                $errors[] = "Passwort ist erforderlich";
            }

            if (empty($errors)) {
                // Benutzer suchen
                if ($loginMethod === 'email') {
                    $stmt = $pdo->prepare("SELECT id, uid, username, name, email, password FROM users WHERE email = ?");
                } else {
                    $stmt = $pdo->prepare("SELECT id, uid, username, name, email, password FROM users WHERE username = ?");
                }
                
                $stmt->execute([$loginValue]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && password_verify($password, $user['password'])) {
                    // Login erfolgreich - Session starten
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_uid'] = $user['uid'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['login_time'] = time();

                    header('Location: dashboard.php');
                    exit;
                } else {
                    $message = "Ungültige Anmeldedaten. Bitte überprüfen Sie " . 
                              ($loginMethod === 'email' ? 'E-Mail' : 'Username') . " und Passwort.";
                    $messageType = 'error';
                }
            } else {
                $message = implode('<br>', $errors);
                $messageType = 'error';
            }

        } catch (Exception $e) {
            $message = "Fehler beim Login: " . htmlspecialchars($e->getMessage());
            $messageType = 'error';
        }
    }
    ?>

    <div class="login-container">
        <?php if ($message): ?>
            <div class="<?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="demo-info">
            <strong>🎯 Demo-Zugangsdaten:</strong><br>
            Username: MAXMUSTER.123 oder ANNA.SCHMIDT.456<br>
            Passwort: demo123
        </div>

        <form method="POST" action="" id="loginForm">
            <div class="form-group">
                <label>Anmeldung mit:</label>
                <div class="login-method">
                    <input type="radio" id="method_username" name="login_method" value="username" 
                           <?php echo (!isset($_POST['login_method']) || $_POST['login_method'] === 'username') ? 'checked' : ''; ?>>
                    <label for="method_username" style="display: inline; margin-bottom: 0;">Username</label>
                </div>
                <div class="login-method">
                    <input type="radio" id="method_email" name="login_method" value="email"
                           <?php echo (isset($_POST['login_method']) && $_POST['login_method'] === 'email') ? 'checked' : ''; ?>>
                    <label for="method_email" style="display: inline; margin-bottom: 0;">E-Mail-Adresse</label>
                </div>
            </div>

            <div class="form-group">
                <label for="login_value" id="login_label">
                    <span id="label_text">Username</span> *
                </label>
                <input type="text" id="login_value" name="login_value" 
                       value="<?php echo htmlspecialchars($_POST['login_value'] ?? ''); ?>" 
                       placeholder="Ihr Username oder E-Mail" required>
            </div>

            <div class="form-group">
                <label for="password">Passwort *</label>
                <input type="password" id="password" name="password" 
                       placeholder="Ihr Passwort" required>
                <div class="forgot-password">
                    <a href="#" onclick="alert('Passwort-Reset noch nicht implementiert')">Passwort vergessen?</a>
                </div>
            </div>

            <button type="submit" class="login-btn" id="loginBtn">
                🚀 Anmelden
            </button>
        </form>

        <div class="login-options">
            <a href="register.php">📝 Neues Konto erstellen</a> |
            <a href="index.php">👥 Benutzerliste</a>
        </div>
    </div>

    <div style="text-align: center; margin-top: 30px; padding: 20px; color: #666;">
        <p>© 2025 Bitree Benutzerverwaltung</p>
    </div>

    <script>
        // Login-Methode dynamisch wechseln
        document.querySelectorAll('input[name="login_method"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const labelText = document.getElementById('label_text');
                const inputField = document.getElementById('login_value');
                
                if (this.value === 'email') {
                    labelText.textContent = 'E-Mail-Adresse';
                    inputField.type = 'email';
                    inputField.placeholder = 'Ihre E-Mail-Adresse';
                } else {
                    labelText.textContent = 'Username';
                    inputField.type = 'text';
                    inputField.placeholder = 'Ihr Username';
                }
            });
        });

        // Form-Validierung
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const loginValue = document.getElementById('login_value').value.trim();
            const password = document.getElementById('password').value;
            const loginBtn = document.getElementById('loginBtn');
            
            if (!loginValue || !password) {
                e.preventDefault();
                alert('Bitte füllen Sie alle Felder aus.');
                return;
            }
            
            // Button deaktivieren während der Übertragung
            loginBtn.disabled = true;
            loginBtn.textContent = '⏳ Anmeldung läuft...';
        });

        // Auto-focus auf erstes leeres Feld
        window.addEventListener('load', function() {
            const loginValue = document.getElementById('login_value');
            const password = document.getElementById('password');
            
            if (!loginValue.value) {
                loginValue.focus();
            } else if (!password.value) {
                password.focus();
            }
        });
    </script>
</body>
</html>