<?php if (!empty($flash)) { ?>
    <div class="page-alert alert-<?= e($flash['type']) ?>">
        <div class="alert-icon">
            <?php
            if ($flash['type'] == 'success') {
                echo '✓';
            } elseif ($flash['type'] == 'error') {
                echo '✕';
            } elseif ($flash['type'] == 'warning') {
                echo '!';
            } else {
                echo 'ⓘ';
            }
            ?>
        </div>

        <div class="alert-content">
            <strong>
                <?php
                if ($flash['type'] == 'success') {
                    echo 'Thành công';
                } elseif ($flash['type'] == 'error') {
                    echo 'Thất bại';
                } elseif ($flash['type'] == 'warning') {
                    echo 'Cảnh báo';
                } else {
                    echo 'Thông báo';
                }
                ?>
            </strong>

            <p><?= e($flash['message']) ?></p>
        </div>

        <button type="button" class="alert-close" onclick="this.parentElement.remove()">×</button>
    </div>
<?php } ?>