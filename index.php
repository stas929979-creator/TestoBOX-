<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>🌻 Счастливый фермер</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div id="app">
        <!-- Auth screen -->
        <section id="auth-screen" class="screen">
            <div class="auth-card">
                <h1>🌻 Счастливый фермер</h1>
                <p class="tagline">Сажай, выращивай и продавай урожай!</p>
                <div class="tabs">
                    <button class="tab active" data-tab="login">Вход</button>
                    <button class="tab" data-tab="register">Регистрация</button>
                </div>
                <form id="auth-form">
                    <input id="username" type="text" placeholder="Имя фермера" autocomplete="username" required>
                    <input id="password" type="password" placeholder="Пароль" autocomplete="current-password" required>
                    <button id="auth-submit" type="submit" class="btn-primary">Войти</button>
                </form>
                <p id="auth-error" class="error"></p>
            </div>
        </section>

        <!-- Game screen -->
        <section id="game-screen" class="screen hidden">
            <header class="topbar">
                <div class="brand">🌻 Счастливый фермер</div>
                <div class="stats">
                    <span class="pill">👤 <b id="stat-name"></b></span>
                    <span class="pill">💰 <b id="stat-coins">0</b></span>
                    <span class="pill">⭐ Ур. <b id="stat-level">1</b></span>
                    <span class="pill xp">
                        <span class="xp-bar"><span id="xp-fill"></span></span>
                        <b id="stat-xp">0</b>/<span id="stat-xp-needed">100</span> XP
                    </span>
                    <button id="logout" class="btn-ghost">Выйти</button>
                </div>
            </header>

            <main class="board">
                <div class="panel field-panel">
                    <h2>🚜 Моя ферма</h2>
                    <div id="field" class="field"></div>
                </div>

                <aside class="panel side-panel">
                    <h2>🛒 Магазин семян</h2>
                    <p class="hint">Выбери культуру, затем нажми на пустую грядку.</p>
                    <div id="market" class="market"></div>

                    <h2>📦 Амбар</h2>
                    <div id="inventory" class="inventory"></div>
                </aside>
            </main>
            <div id="toast" class="toast hidden"></div>
        </section>
    </div>
    <script src="assets/js/game.js"></script>
</body>
</html>
