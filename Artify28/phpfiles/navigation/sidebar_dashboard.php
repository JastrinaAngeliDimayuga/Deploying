<?php

// Which dashboard page is open (set in dashboard.php)
$sidebarActive = $activePage ?? 'portfolio';

// Prevent duplicate function declaration
if (!function_exists('artify_nav_item')) {

    function artify_nav_item($pageKey, $label, $sidebarActive) {

        $active = ($sidebarActive === $pageKey) ? 'active' : '';

        echo '<a href="dashboard.php?page=' . htmlspecialchars($pageKey, ENT_QUOTES, 'UTF-8') . '"
            class="side-link ' . $active . '">
            <span>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>
        </a>';
    }
}

?>

<aside class="sidebar">

    <nav class="side-menu">

        <!-- Main Navigation -->

        <?php
        artify_nav_item('portfolio', 'Portfolio', $sidebarActive);
        artify_nav_item('commission', 'Commission', $sidebarActive);
        ?>

    </nav>

    <!-- Commission Status -->

    <div class="side-status">

        <div>
            <strong>Commissions open</strong>
        </div>

        <label class="switch">
            <input
                type="checkbox"
                id="commission-toggle"
                checked
            >
            <span class="slider"></span>
        </label>

    </div>

    <!-- Logout -->

    <a href="dashboard.php?logout=1" class="side-logout">

        <svg
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
            <polyline points="16 17 21 12 16 7"/>
            <line x1="21" y1="12" x2="9" y2="12"/>
        </svg>

        <span>Log out</span>

    </a>

</aside>