<a href="#main-content" class="skip-link">Saltar al contenido principal</a>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php">Audinosv</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto" role="menubar">
                <li class="nav-item dropdown" role="none">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="menuitem" data-bs-toggle="dropdown" aria-expanded="false">
                        Sobre Accesibilidad
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="navbarDropdown" role="menu">
                        <li role="none"><a class="dropdown-item" href="sobre_accesibilidad.php" role="menuitem">Accesibilidad Digital</a></li>
                        <li role="none"><a class="dropdown-item" href="accesibilidad_espana.php" role="menuitem">Accesibilidad en España</a></li>
                        <li role="none"><a class="dropdown-item" href="accesibilidad_europa.php" role="menuitem">Accesibilidad en Europa</a></li>
                        <li role="none"><a class="dropdown-item" href="legislaciones.php" role="menuitem">Legislaciones</a></li>
                        <li role="none"><a class="dropdown-item" href="normativas.php" role="menuitem">Normativas</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown" role="none">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdownInfografias" role="menuitem" data-bs-toggle="dropdown" aria-expanded="false">
                        Infografías
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="navbarDropdownInfografias" role="menu">
                        <li role="none"><a class="dropdown-item" href="../content/infografias/navegacion_teclado.php" role="menuitem">Navegación mediante Teclado</a></li>
                        <li role="none"><a class="dropdown-item" href="../content/infografias/color_contraste.php" role="menuitem">Color y Contraste</a></li>
                    </ul>
                </li>
                <li class="nav-item" role="none">
                    <a class="nav-link" href="login.php" role="menuitem">Iniciar Sesión</a>
                </li>
                <li class="nav-item" role="none">
                    <a class="nav-link" href="register.php" role="menuitem">Registrar Auditor</a>
                </li>
                <li class="nav-item" role="none">
                    <a class="nav-link" href="register.php?role=client" role="menuitem">Registrar Cliente</a>
                </li>
            </ul>
        </div>
    </div>
</nav>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const dropdownToggle = document.getElementById('navbarDropdown');
    const dropdownMenu = dropdownToggle.nextElementSibling;
    const dropdownItems = dropdownMenu.querySelectorAll('.dropdown-item');

    const infografiasDropdownToggle = document.getElementById('navbarDropdownInfografias');
    const infografiasDropdownMenu = infografiasDropdownToggle.nextElementSibling;
    const infografiasDropdownItems = infografiasDropdownMenu.querySelectorAll('.dropdown-item');

    let currentFocus = -1;

    function closeDropdown(toggle, menu) {
        menu.classList.remove('show');
        toggle.setAttribute('aria-expanded', 'false');
        currentFocus = -1;
    }

    function openDropdown(toggle, menu, items) {
        menu.classList.add('show');
        toggle.setAttribute('aria-expanded', 'true');
        if (items.length > 0) {
            items[0].focus();
            currentFocus = 0;
        }
    }

    function handleDropdownKeyboardNavigation(event, toggle, menu, items) {
        if (event.key === 'Enter' || event.key === 'ArrowDown') {
            event.preventDefault();
            if (!menu.classList.contains('show')) {
                openDropdown(toggle, menu, items);
            } else if (event.key === 'ArrowDown') {
                currentFocus = (currentFocus + 1) % items.length;
                items[currentFocus].focus();
            }
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            if (menu.classList.contains('show')) {
                currentFocus = (currentFocus - 1 + items.length) % items.length;
                items[currentFocus].focus();
            }
        } else if (event.key === 'Escape') {
            event.preventDefault();
            closeDropdown(toggle, menu);
            toggle.focus();
        } else if (event.key === 'Tab') {
            // Allow default tab behavior, but close dropdown if open
            closeDropdown(toggle, menu);
        }
    }

    dropdownToggle.addEventListener('click', function() {
        if (dropdownMenu.classList.contains('show')) {
            closeDropdown(dropdownToggle, dropdownMenu);
        } else {
            openDropdown(dropdownToggle, dropdownMenu, dropdownItems);
        }
    });

    dropdownToggle.addEventListener('keydown', function(event) {
        handleDropdownKeyboardNavigation(event, dropdownToggle, dropdownMenu, dropdownItems);
    });

    dropdownItems.forEach((item, index) => {
        item.addEventListener('keydown', function(event) {
            handleDropdownKeyboardNavigation(event, dropdownToggle, dropdownMenu, dropdownItems);
        });
    });

    infografiasDropdownToggle.addEventListener('click', function() {
        if (infografiasDropdownMenu.classList.contains('show')) {
            closeDropdown(infografiasDropdownToggle, infografiasDropdownMenu);
        } else {
            openDropdown(infografiasDropdownToggle, infografiasDropdownMenu, infografiasDropdownItems);
        }
    });

    infografiasDropdownToggle.addEventListener('keydown', function(event) {
        handleDropdownKeyboardNavigation(event, infografiasDropdownToggle, infografiasDropdownMenu, infografiasDropdownItems);
    });

    infografiasDropdownItems.forEach((item, index) => {
        item.addEventListener('keydown', function(event) {
            handleDropdownKeyboardNavigation(event, infografiasDropdownToggle, infografiasDropdownMenu, infografiasDropdownItems);
        });
    });

    // Close dropdowns if clicked outside
    document.addEventListener('click', function(event) {
        if (!dropdownToggle.contains(event.target) && !dropdownMenu.contains(event.target)) {
            closeDropdown(dropdownToggle, dropdownMenu);
        }
        if (!infografiasDropdownToggle.contains(event.target) && !infografiasDropdownMenu.contains(event.target)) {
            closeDropdown(infografiasDropdownToggle, infografiasDropdownMenu);
        }
    });
});
</script>