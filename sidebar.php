<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<div class="sidebar">
    <div class="sidebar-inner">
        <div class="brand">
            <div style="width: 146px; padding: 12px; background: rgba(255, 248, 242, 0.96); border-radius: 22px; box-shadow: 0 14px 30px rgba(0, 0, 0, 0.18); margin-bottom: 12px;">
                <img class="logo-mark sidebar-logo" src="assets/logo.jpg" alt="Cinnamonroll logo" style="width: 100%; display: block; border-radius: 14px;">
            </div>
            <p>Panel dulce</p>
            <h3>Cinnamonroll</h3>
        </div>

        <div class="nav-links">
            <?php foreach($config['menu'] as $item){
                $link = isset($menuLinks[$item['nombre']]) ? $menuLinks[$item['nombre']] : '#';
                $label = trim(((string)($item['icon'] ?? '')) . ' ' . $item['nombre']);
                $isActive = basename(parse_url($link, PHP_URL_PATH)) === $currentPage;
            ?>
                <a href="<?php echo $link; ?>"<?php echo $isActive ? ' style="background: rgba(255,255,255,0.18); border-color: rgba(255,255,255,0.34);"' : ''; ?>>
                    <?php echo htmlspecialchars($label); ?>
                </a>
            <?php } ?>
        </div>

        <a class="logout" href="logout.php">Cerrar sesion</a>
    </div>
</div>
