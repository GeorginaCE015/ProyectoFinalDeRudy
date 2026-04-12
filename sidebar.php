<?php
// Expected variables: $config, $menuLinks
?>
<div class="sidebar">
    <div class="sidebar-inner">
        <div class="brand">
            <img class="logo-mark sidebar-logo" src="assets/logo.jpg" alt="Cinnamonroll logo">
            <p>Panel dulce</p>
            <h3>Cinnamonroll</h3>
        </div>

        <div class="nav-links">
            <?php foreach($config['menu'] as $item){
                $link = isset($menuLinks[$item['nombre']]) ? $menuLinks[$item['nombre']] : '#';
            ?>
                <a href="<?php echo $link; ?>">
                    <?php echo htmlspecialchars($item['icon']." ".$item['nombre']); ?>
                </a>
            <?php } ?>
        </div>

        <a class="logout" href="logout.php">Cerrar sesion</a>
    </div>
</div>
