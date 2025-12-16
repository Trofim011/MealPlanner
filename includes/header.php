<header class="header">
    <div class="container">
        <div class="header-content">
            <div class="logo">
                <a href="<?php echo BASE_URL; ?>/index.php">🍽️ Планировщик питания</a>
            </div>
            <nav class="nav">
                <a href="<?php echo BASE_URL; ?>/index.php">Главная</a>
                <a href="<?php echo BASE_URL; ?>/recipes/index.php">Рецепты</a>
                <a href="<?php echo BASE_URL; ?>/meal-plans/index.php">Планы питания</a>
                <a href="<?php echo BASE_URL; ?>/shopping-lists/index.php">Списки покупок</a>
                <?php if (isAdmin()): ?>
                    <a href="<?php echo BASE_URL; ?>/admin/index.php" style="background: linear-gradient(135deg, rgba(147, 51, 234, 0.1), rgba(249, 115, 22, 0.1)); color: var(--primary-color); font-weight: 600;">⚙️ Админ</a>
                <?php endif; ?>
            </nav>
            <div class="user-menu">
                <span class="username"><?php echo htmlspecialchars(getCurrentUsername()); ?></span>
                <a href="<?php echo BASE_URL; ?>/auth/logout.php" class="btn btn-secondary">Выйти</a>
            </div>
        </div>
    </div>
</header>

