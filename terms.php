<?php
require_once 'includes/header.php';
?>

<main class="container mt-5">
    <div class="row">
        <div class="col-lg-8 offset-lg-2">
            <h1 class="mb-4"><?php echo t('terms_of_service'); ?></h1>
            
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title"><?php echo t('intellectual_property'); ?></h5>
                    <p class="card-text">
                        <?php echo t('terms_intro'); ?>
                    </p>
                    
                    <h5 class="mt-4"><?php echo t('prohibited_conduct'); ?></h5>
                    <ul class="list-group list-group-flush mb-3">
                        <li class="list-group-item"><?php echo t('prohibit_copy'); ?></li>
                        <li class="list-group-item"><?php echo t('prohibit_reverse'); ?></li>
                        <li class="list-group-item"><?php echo t('prohibit_scrape'); ?></li>
                        <li class="list-group-item"><?php echo t('prohibit_automate'); ?></li>
                    </ul>
                    
                    <h5 class="mt-4"><?php echo t('enforcement'); ?></h5>
                    <p><?php echo t('enforcement_text'); ?></p>
                    
                    <div class="alert alert-warning mt-4">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo t('terms_notice'); ?>
                    </div>
                    
                    <p class="text-muted small mt-4">
                        <?php echo t('last_updated'); ?>: <?php echo date('F j, Y'); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
