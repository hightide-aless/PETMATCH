<?php
// Header include: authenticated pages show the signed-in user's profile menu.
$headerUserName = trim($_SESSION['user_name'] ?? '');
$headerNameParts = preg_split('/\s+/u', $headerUserName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
$headerInitials = '';
foreach (array_slice($headerNameParts, 0, 2) as $namePart) {
    preg_match('/^\X/u', $namePart, $firstCharacter);
    $headerInitials .= strtoupper($firstCharacter[0] ?? substr($namePart, 0, 1));
}
if ($headerInitials === '') $headerInitials = 'U';
?>
<header class="navbar">
    <div class="container nav-container">
        <a href="index.php" class="logo">
            <img src="imgs/paw-xxl.png" alt="Logo de PetMatch" class="logo-img">
            <span class="logo-text">PetMatch</span>
        </a>
        <nav class="nav-buttons">
            <?php if (!empty($_SESSION['user_id'])): ?>
                <div class="profile-menu">
                    <button class="profile-trigger" id="profile-menu-button" type="button" aria-expanded="false" aria-controls="profile-menu">
                        <span class="profile-avatar" aria-hidden="true"><?= htmlspecialchars($headerInitials) ?></span>
                        <span class="profile-name"><?= htmlspecialchars($headerUserName) ?></span>
                        <svg class="profile-chevron" viewBox="0 0 16 16" aria-hidden="true"><path d="m3 6 5 5 5-5" /></svg>
                    </button>
                    <div class="profile-dropdown" id="profile-menu" hidden>
                        <a href="logout.php">Cerrar sesión</a>
                    </div>
                </div>
            <?php elseif (!empty($header_extra)): ?>
                <?= $header_extra ?>
            <?php endif; ?>
        </nav>
    </div>
</header>
<script src="js/profile-menu.js" defer></script>
