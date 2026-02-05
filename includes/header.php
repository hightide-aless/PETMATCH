<?php
// Header include: simple navbar with logo. Pages may set $header_extra to inject right-side content.
?>
<header class="navbar">
    <div class="container nav-container">
        <a href="index.php" class="logo">
            <img src="imgs/paw-xxl.png" alt="Logo de PetMatch" class="logo-img">
            <span class="logo-text">PetMatch</span>
        </a>
        <nav class="nav-buttons">
            <?php if (!empty($header_extra)) echo $header_extra; ?>
        </nav>
    </div>
</header>
