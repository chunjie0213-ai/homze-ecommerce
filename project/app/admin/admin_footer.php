<?php
$asset = isset($path_to_root) ? $path_to_root . '/..' : '..';
?>
        </div>
    </div>
    
    <footer class="admin-footer">
        <div class="container">
            &copy; <?= date('Y') ?> Admin Panel. All rights reserved.
        </div>
    </footer>
    
    <script src="<?= $asset ?>/js/admin.js?v=<?= time() ?>"></script>
</body>
</html>