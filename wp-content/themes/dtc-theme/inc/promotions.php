<?php
/**
 * DTC promotions: settings (Settings → Promotion in wp-admin), the landing page and
 * the campaign lookup used by the registration form and its server-side validation.
 */

const DTC_PROMO_OPTION = 'dtc_promo_settings';

/** Built-in defaults; wp-admin values override these (see dtc_efuel_promo_settings()). */
function dtc_promo_default_settings(): array
{
    return [
        'enabled' => 1,
        'name' => 'eFuel Voucher',
        'title' => 'Get a ₱1,000 eFuel voucher',
        'start_date' => '2026-08-01',
        'end_date' => '2026-10-31',
        'minimum_rim' => 17,
        'required_quantity' => 4,
        'voucher_amount' => 1000,
    ];
}

/** Validates and normalises submitted settings; invalid fields fall back to the saved/default value. */
function dtc_promo_sanitize_settings($input): array
{
    $defaults = dtc_promo_default_settings();
    $current = wp_parse_args((array) get_option(DTC_PROMO_OPTION, []), $defaults);
    $input = is_array($input) ? $input : [];
    $clean = $current;

    $clean['enabled'] = empty($input['enabled']) ? 0 : 1;

    foreach (['name', 'title'] as $key) {
        $value = sanitize_text_field((string) ($input[$key] ?? ''));
        $clean[$key] = $value !== '' ? $value : $defaults[$key];
    }

    foreach (['start_date', 'end_date'] as $key) {
        $value = trim((string) ($input[$key] ?? ''));
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        if ($date && $date->format('Y-m-d') === $value) {
            $clean[$key] = $value;
        } else {
            add_settings_error(DTC_PROMO_OPTION, $key, sprintf('"%s" is not a valid date (use YYYY-MM-DD); the previous value was kept.', $value));
        }
    }

    if ($clean['end_date'] < $clean['start_date']) {
        add_settings_error(DTC_PROMO_OPTION, 'date_range', 'End date must be on or after the start date; the previous dates were kept.');
        $clean['start_date'] = $current['start_date'];
        $clean['end_date'] = $current['end_date'];
    }

    foreach (['minimum_rim' => 1, 'required_quantity' => 1, 'voucher_amount' => 0] as $key => $min) {
        $value = absint($input[$key] ?? 0);
        $clean[$key] = $value >= $min && $value > 0 ? $value : $current[$key];
    }

    return $clean;
}

/**
 * Promotion settings consumed by the landing page, the registration form JS and the
 * AJAX handler. When the promotion is disabled, `campaigns` is empty so nothing qualifies.
 */
function dtc_efuel_promo_settings(): array
{
    $settings = wp_parse_args((array) get_option(DTC_PROMO_OPTION, []), dtc_promo_default_settings());

    $campaign = [
        'name' => (string) $settings['name'],
        'title' => (string) $settings['title'],
        'start_date' => (string) $settings['start_date'],
        'end_date' => (string) $settings['end_date'],
    ];

    return [
        'enabled' => (bool) $settings['enabled'],
        'start_date' => $campaign['start_date'],
        'end_date' => $campaign['end_date'],
        'minimum_rim' => (int) $settings['minimum_rim'],
        'required_quantity' => (int) $settings['required_quantity'],
        'voucher_amount' => (int) $settings['voucher_amount'],
        'campaigns' => $settings['enabled'] ? [$campaign] : [],
    ];
}

/** 'upcoming', 'active' or 'ended' relative to today (site timezone); 'disabled' when switched off. */
function dtc_promo_status(?array $settings = null): string
{
    $settings = $settings ?? dtc_efuel_promo_settings();
    if (! $settings['enabled']) {
        return 'disabled';
    }
    $today = current_time('Y-m-d');
    if ($today < $settings['start_date']) {
        return 'upcoming';
    }
    return $today > $settings['end_date'] ? 'ended' : 'active';
}

function dtc_registration_promo_campaign(string $purchaseDate): ?array
{
    $settings = dtc_efuel_promo_settings();

    foreach ($settings['campaigns'] as $campaign) {
        if ($purchaseDate >= $campaign['start_date'] && $purchaseDate <= $campaign['end_date']) {
            return $campaign;
        }
    }

    return null;
}

add_action('admin_init', static function () {
    register_setting('dtc_promo', DTC_PROMO_OPTION, [
        'type' => 'array',
        'sanitize_callback' => 'dtc_promo_sanitize_settings',
        'default' => dtc_promo_default_settings(),
    ]);
});

add_action('admin_menu', static function () {
    add_options_page('Promotion', 'Promotion', 'manage_options', 'dtc-promotion', 'dtc_promo_render_settings_page');
});

function dtc_promo_render_settings_page(): void
{
    if (! current_user_can('manage_options')) {
        return;
    }
    $s = wp_parse_args((array) get_option(DTC_PROMO_OPTION, []), dtc_promo_default_settings());
    $status = dtc_promo_status(dtc_efuel_promo_settings());
    $statusLabels = ['active' => 'Active', 'upcoming' => 'Not started yet', 'ended' => 'Ended', 'disabled' => 'Disabled'];
    $field = static function (string $key, string $label, string $type, array $attrs = []) use ($s) {
        $extra = '';
        foreach ($attrs as $name => $value) {
            $extra .= ' ' . esc_attr($name) . '="' . esc_attr((string) $value) . '"';
        }
        printf(
            '<tr><th scope="row"><label for="dtc-promo-%1$s">%2$s</label></th><td><input type="%3$s" id="dtc-promo-%1$s" name="%4$s[%1$s]" value="%5$s" class="regular-text"%6$s></td></tr>',
            esc_attr($key), esc_html($label), esc_attr($type), esc_attr(DTC_PROMO_OPTION), esc_attr((string) $s[$key]), $extra
        );
    };
    ?>
    <div class="wrap">
        <h1>Promotion</h1>
        <p>Controls the eFuel promotion shown on the <a href="<?php echo esc_url(home_url('/promotions/')); ?>">Promotions page</a> and the promo section of the tyre registration form. Changes apply immediately.</p>
        <p><strong>Current status:</strong> <?php echo esc_html($statusLabels[$status]); ?> (today is <?php echo esc_html(current_time('Y-m-d')); ?>)</p>
        <?php settings_errors(DTC_PROMO_OPTION); ?>
        <form method="post" action="options.php">
            <?php settings_fields('dtc_promo'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">Enabled</th>
                    <td><label><input type="checkbox" name="<?php echo esc_attr(DTC_PROMO_OPTION); ?>[enabled]" value="1" <?php checked($s['enabled'], 1); ?>> Promotion is running (registrations within the dates below can qualify)</label></td>
                </tr>
                <?php
                $field('name', 'Campaign name', 'text', ['maxlength' => 100]);
                $field('title', 'Headline', 'text', ['maxlength' => 150]);
                $field('start_date', 'Start date (purchase date from)', 'date');
                $field('end_date', 'End date (purchase date until)', 'date');
                $field('minimum_rim', 'Minimum rim size (inches)', 'number', ['min' => 1, 'max' => 30, 'step' => 1]);
                $field('required_quantity', 'Required tyre quantity', 'number', ['min' => 1, 'max' => 10, 'step' => 1]);
                $field('voucher_amount', 'Voucher amount (₱)', 'number', ['min' => 1, 'step' => 1]);
                ?>
            </table>
            <?php submit_button('Save promotion'); ?>
        </form>
    </div>
    <?php
}

function dtc_promotions_shortcode(): string
{
    $registrationUrl = home_url('/register-your-tyres/');
    $storesUrl = function_exists('dtc_store_url') ? dtc_store_url() : home_url('/store/');
    $promo = dtc_efuel_promo_settings();
    $status = dtc_promo_status($promo);
    $qty = (int) $promo['required_quantity'];
    $rim = (int) $promo['minimum_rim'];
    $numberWords = [1 => 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten'];
    $qtyWord = $numberWords[$qty] ?? (string) $qty;
    $notices = [
        'ended' => 'This promotion ended on ' . mysql2date('F j, Y', $promo['end_date']) . '. Purchases after that date no longer qualify — watch this page for our next offer.',
        'upcoming' => 'This promotion starts on ' . mysql2date('F j, Y', $promo['start_date']) . '.',
        'disabled' => 'There is no promotion running at the moment. Check back soon for our next offer.',
    ];

    ob_start();
    ?>
    <main class="dtc-promotions">
        <?php if (isset($notices[$status])) : ?>
            <div class="dtc-promotions__notice" role="status"><?php echo esc_html($notices[$status]); ?></div>
        <?php endif; ?>
        <header class="dtc-promotions__hero">
            <div class="dtc-promotions__hero-copy">
                <p class="dtc-promotions__eyebrow">DTC tyre promotion</p>
                <h1>Make your next tyre change count.</h1>
                <p>Get a <strong>&#8369;<?php echo number_format_i18n($promo['voucher_amount']); ?> eFuel voucher</strong> when you buy <?php echo esc_html($qtyWord); ?> qualifying tyres for rim size <?php echo $rim; ?> inches and above, from <?php echo esc_html(mysql2date('F j', $promo['start_date'])); ?> to <?php echo esc_html(mysql2date('F j, Y', $promo['end_date'])); ?>.</p>
                <a class="dtc-promotions__hero-cta" href="<?php echo esc_url($registrationUrl); ?>">Register your tyres <span aria-hidden="true">&rarr;</span></a>
            </div>
            <div class="dtc-promotions__reward" aria-label="Buy <?php echo esc_attr($qtyWord); ?> qualifying tyres, get a <?php echo esc_attr(number_format_i18n($promo['voucher_amount'])); ?> peso eFuel voucher">
                <span class="dtc-promotions__reward-label">BUY <?php echo $qty; ?> QUALIFYING TYRES</span>
                <span class="dtc-promotions__reward-value">&#8369;<?php echo number_format_i18n($promo['voucher_amount']); ?></span>
                <span class="dtc-promotions__reward-caption">eFuel voucher</span>
                <span class="dtc-promotions__reward-rim">Buy <?php echo $qty; ?> · Rim <?php echo $rim; ?> inches and above</span>
            </div>
        </header>

        <section class="dtc-promotions__details" aria-labelledby="dtc-promotions-heading">
            <div class="dtc-promotions__section-heading">
                <p class="dtc-promotions__eyebrow">Your next drive, with extra value</p>
                <h2 id="dtc-promotions-heading">Here’s how to claim your voucher</h2>
            </div>

            <div class="dtc-promotions__steps">
                <article class="dtc-promotions__step">
                    <span class="dtc-promotions__step-number">01</span>
                    <h3>Choose <?php echo esc_html($qtyWord); ?> tyres</h3>
                    <p>Select <?php echo esc_html($qtyWord); ?> qualifying DTC tyres that fit a rim size of <?php echo $rim; ?> inches or above.</p>
                </article>
                <article class="dtc-promotions__step">
                    <span class="dtc-promotions__step-number">02</span>
                    <h3>Visit a partner store</h3>
                    <p>Have the store confirm fitment and that your chosen tyres qualify for this promotion.</p>
                </article>
                <article class="dtc-promotions__step">
                    <span class="dtc-promotions__step-number">03</span>
                    <h3>Ask about your voucher</h3>
                    <p>Confirm voucher issuance and redemption details with the participating store before purchase.</p>
                </article>
            </div>

            <section class="dtc-promotions__cta" aria-labelledby="dtc-promotions-cta-heading">
                <div>
                    <p class="dtc-promotions__eyebrow">Find your nearest DTC partner</p>
                    <h2 id="dtc-promotions-cta-heading">Bought your qualifying tyres?</h2>
                    <p>Register your tyre purchase using the DTC form. Confirm voucher eligibility and redemption details with your participating store.</p>
                </div>
                <div class="dtc-promotions__actions">
                    <a class="dtc-promotions__button dtc-promotions__button--primary" href="<?php echo esc_url($registrationUrl); ?>">Go to tyre registration <span aria-hidden="true">&rarr;</span></a>
                    <a class="dtc-promotions__button dtc-promotions__button--secondary" href="<?php echo esc_url($storesUrl); ?>">Find a DTC store</a>
                </div>
            </section>

            <aside class="dtc-promotions__terms" aria-labelledby="dtc-promotions-terms-heading">
                <h2 id="dtc-promotions-terms-heading">Promotion details</h2>
                <p>Buy <?php echo esc_html($qtyWord); ?> qualifying tyres with a rim size of <?php echo $rim; ?> inches or above between <?php echo esc_html(mysql2date('F j, Y', $promo['start_date'])); ?> and <?php echo esc_html(mysql2date('F j, Y', $promo['end_date'])); ?> to be considered for a &#8369;<?php echo number_format_i18n($promo['voucher_amount']); ?> eFuel voucher. Eligible tyre models, participating stores, voucher issuance and redemption rules, and other exclusions must be confirmed with a DTC partner store. Purchase registration and invoice are subject to review. Availability may vary.</p>
            </aside>
        </section>
    </main>
    <?php

    return (string) ob_get_clean();
}

add_action('init', static function () {
    add_shortcode('dtc_promotions', 'dtc_promotions_shortcode');
}, 99);

add_action('init', static function () {
    $page = get_page_by_path('promotions');
    if ($page) {
        return;
    }

    $pageId = wp_insert_post([
        'post_title' => 'Promotions',
        'post_name' => 'promotions',
        'post_content' => '[dtc_promotions]',
        'post_status' => 'publish',
        'post_type' => 'page',
    ], true);

    if (is_wp_error($pageId)) {
        error_log('Unable to create the DTC Promotions page: '.$pageId->get_error_message());
    }
}, 20);

add_filter('the_content', static function (string $content): string {
    if (is_page('promotions') && ! has_shortcode($content, 'dtc_promotions')) {
        $content .= "\n[dtc_promotions]";
    }

    return $content;
}, 10);

add_action('wp', static function () {
    if (is_page('promotions') || is_post_type_archive('offer')) {
        remove_action('ht_banner_before_content', 'ht_banner_before_content_func');
    }
});

add_filter('body_class', static function (array $classes): array {
    if (is_page('promotions') || is_post_type_archive('offer')) {
        $classes[] = 'dtc-promotions-page';
    }

    return $classes;
});

add_action('wp_enqueue_scripts', static function () {
    if (! is_page('promotions') && ! is_post_type_archive('offer')) {
        return;
    }

    $dir = get_template_directory();
    wp_enqueue_style('dtc-promotions', get_template_directory_uri().'/css/dtc-promotions.css', [], filemtime($dir.'/css/dtc-promotions.css'));
});