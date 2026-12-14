<?php

require_once __DIR__ . DIRECTORY_SEPARATOR . 'navbar.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'pricing.php';

$pricing = loadPricing();
$errors = [];
$success = false;

if (!isset($_SESSION['pricing_csrf'])) {
    $_SESSION['pricing_csrf'] = bin2hex(random_bytes(32));
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['pricing_csrf'], $token)) {
        $errors[] = 'Your session expired. Refresh the page and try again.';
    } else {
        try {
            $updatedPricing = validatePricingInput($_POST);
            $directory = dirname(pricingFilePath());
            if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                throw new RuntimeException('Could not create the pricing data directory.');
            }

            $json = json_encode($updatedPricing, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $temporaryPath = tempnam($directory, 'pricing-');
            if ($temporaryPath === false || file_put_contents($temporaryPath, $json . PHP_EOL, LOCK_EX) === false) {
                throw new RuntimeException('Could not write the pricing data.');
            }
            if (!rename($temporaryPath, pricingFilePath())) {
                @unlink($temporaryPath);
                throw new RuntimeException('Could not replace the pricing data.');
            }

            $pricing = $updatedPricing;
            $success = true;
            $_SESSION['pricing_csrf'] = bin2hex(random_bytes(32));
        } catch (InvalidArgumentException $exception) {
            $errors[] = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log('Pricing save error: ' . $exception->getMessage());
            $errors[] = 'The pricing page could not be updated. Check that the data directory is writable.';
        }
    }
}
?>
<main class="container section admin-pricing">
    <p class="section-label">WEBSITE SETTINGS</p>
    <h1>Edit pricing</h1>
    <p class="admin-pricing-intro">Update package names, starting prices, descriptions, and features. Add one feature per line.</p>

    <?php foreach ($errors as $error): ?>
        <p class="admin-message admin-message-error"><?=htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></p>
    <?php endforeach; ?>
    <?php if ($success): ?>
        <p class="admin-message admin-message-success">Pricing updated successfully. <a href="../pricing.php">View the pricing page</a>.</p>
    <?php endif; ?>

    <form method="post" class="admin-pricing-form">
        <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['pricing_csrf'], ENT_QUOTES, 'UTF-8')?>">
        <?php foreach ($pricing['plans'] as $index => $plan): ?>
            <fieldset class="admin-pricing-card">
                <legend>Package <?=($index + 1)?><?=!empty($plan['featured']) ? ' — recommended' : ''?></legend>
                <label for="plan-name-<?=$index?>">Name</label>
                <input id="plan-name-<?=$index?>" name="plans[]" value="<?=htmlspecialchars((string) $plan['name'], ENT_QUOTES, 'UTF-8')?>" maxlength="50" required>

                <label for="plan-price-<?=$index?>">Starting price</label>
                <input id="plan-price-<?=$index?>" name="prices[]" value="<?=htmlspecialchars((string) $plan['price'], ENT_QUOTES, 'UTF-8')?>" maxlength="30" required>

                <label for="plan-description-<?=$index?>">Description</label>
                <textarea id="plan-description-<?=$index?>" name="descriptions[]" rows="3" maxlength="220" required><?=htmlspecialchars((string) $plan['description'], ENT_QUOTES, 'UTF-8')?></textarea>

                <label for="plan-features-<?=$index?>">Included features</label>
                <textarea id="plan-features-<?=$index?>" name="features[]" rows="7" required><?=htmlspecialchars(implode("\n", (array) $plan['features']), ENT_QUOTES, 'UTF-8')?></textarea>
            </fieldset>
        <?php endforeach; ?>

        <fieldset class="admin-pricing-card">
            <legend>Optional website care</legend>
            <label for="care-price">Price</label>
            <input id="care-price" name="care_price" value="<?=htmlspecialchars((string) $pricing['care']['price'], ENT_QUOTES, 'UTF-8')?>" maxlength="30" required>
            <label for="care-description">Description</label>
            <textarea id="care-description" name="care_description" rows="3" maxlength="220" required><?=htmlspecialchars((string) $pricing['care']['description'], ENT_QUOTES, 'UTF-8')?></textarea>
        </fieldset>

        <button class="button button-dark" type="submit">Save pricing</button>
    </form>
</main>
</body>
</html>
