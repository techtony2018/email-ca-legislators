<?php
/**
 * Plugin Name: ERFA CA Legislators Email Tool
 * Description: Email your CA Assembly member and State Senator (matched by address) in support of the CA Anti-Crime Open Letter, plus organization sign-on form and signatory list.
 * Version: 1.0.13
 * Author: ERFA PAC
 */
if (!defined('ABSPATH')) exit;

define('ERFA_CA_LEGISLATORS_VERSION', '1.0.9');
define('ERFA_SIGNON_OPTION', 'erfa_signon_entries');

/* ---------------------------------------------------------------------------
 * Email tool shortcode: [ca_legislators_email_tool]
 * ------------------------------------------------------------------------- */
function erfa_ca_legislators_render_tool() {
    $html_path = __DIR__ . '/assets/index.html';
    if (!file_exists($html_path)) return '<p>Email tool missing.</p>';

    $plugin_url = plugin_dir_url(__FILE__) . 'assets/';
    $html = file_get_contents($html_path);
    $search = [
        'src="img/', "src='img/", 'href="img/', '"img/', "'img/",
        '"data/', "'data/", 'fetch("data/', "fetch('data/"
    ];
    $replace = [
        'src="' . $plugin_url . 'img/', "src='" . $plugin_url . "img/", 'href="' . $plugin_url . 'img/', '"' . $plugin_url . 'img/', "'" . $plugin_url . "img/",
        '"' . $plugin_url . 'data/', "'" . $plugin_url . "data/", 'fetch("' . $plugin_url . 'data/', "fetch('" . $plugin_url . "data/"
    ];
    $html = str_replace($search, $replace, $html);
    $html = str_replace('__ERFA_GEOCODE_ENDPOINT__', esc_url_raw(rest_url('erfa/v1/geocode')), $html);
    $html = preg_replace('/<!DOCTYPE[\s\S]*?<body[^>]*>/i', '', $html, 1);
    $html = preg_replace('/<\/body>\s*<\/html>/i', '', $html, 1);

    $critical_css = '<style>
        .ca-legislators-inline-wrapper { max-width: 900px; margin: 0 auto; }
        .ca-legislators-inline-wrapper .container { width: 100%; max-width: 900px; margin: 0 auto; }
        .ca-legislators-inline-wrapper .header { text-align: center; }
        .ca-legislators-inline-wrapper .address-row { display: flex !important; gap: 12px; flex-wrap: nowrap; align-items: flex-start; margin-top: 10px; margin-bottom: 10px; }
        .ca-legislators-inline-wrapper .address-row .form-group { flex: 1; min-width: 0; }
        .ca-legislators-inline-wrapper .address-row .form-group:last-child { flex: 0 0 140px; }
        .ca-legislators-inline-wrapper .address-row .form-group input { width: 100% !important; }
        .ca-legislators-inline-wrapper .subject-row { display: flex; gap: 10px; align-items: center; }
        .ca-legislators-inline-wrapper .subject-row label { margin: 0; min-width: 110px; }
        .ca-legislators-inline-wrapper .subject-row input { flex: 1; width: 100% !important; display: none; }
        .ca-legislators-inline-wrapper .subject-row .subject-text { flex: 1; }
        .ca-legislators-inline-wrapper .form-row .form-group { width: 50%; }
        .ca-legislators-inline-wrapper textarea#emailBody { width: 100%; max-width: 900px; }
        .ca-legislators-inline-wrapper .lookup-btn, .ca-legislators-inline-wrapper .submit-btn { background: #4285F4; color: #fff; border: 1px solid #4285F4; border-radius: 8px; padding: 10px 14px; font-weight: 600; cursor: pointer; width: 100%; display: inline-block; text-align: center; }
        .ca-legislators-inline-wrapper .lookup-btn:hover, .ca-legislators-inline-wrapper .submit-btn:hover { background: #2f6cd1; }
        .ca-legislators-inline-wrapper button { background: #4285F4 !important; color: #fff !important; border: 1px solid #4285F4 !important; border-radius: 8px !important; padding: 10px 14px !important; }
        .ca-legislators-inline-wrapper button:hover { background: #2f6cd1 !important; }
        .ca-legislators-inline-wrapper button:disabled { background: #ccc !important; border-color: #aaa !important; color: #666 !important; cursor: not-allowed !important; }
        .ca-legislators-inline-wrapper input, .ca-legislators-inline-wrapper textarea, .ca-legislators-inline-wrapper select { width: 100%; padding: 10px 12px; border: 1px solid #ccc; border-radius: 8px; font-size: 15px; box-sizing: border-box; }
        .ca-legislators-inline-wrapper .embed-status { font-size: 12px; color: #555; margin-bottom: 8px; }
    </style>';

    return '<div class="ca-legislators-inline-wrapper">' . $critical_css . $html . '</div>';
}
add_shortcode('ca_legislators_email_tool', 'erfa_ca_legislators_render_tool');

/* ---------------------------------------------------------------------------
 * Organization sign-on: storage helpers
 * ------------------------------------------------------------------------- */
function erfa_signon_entries() {
    $entries = get_option(ERFA_SIGNON_OPTION, []);
    return is_array($entries) ? $entries : [];
}

function erfa_signon_save($entries) {
    update_option(ERFA_SIGNON_OPTION, array_values($entries), false);
}

/* ---------------------------------------------------------------------------
 * Sign-on form shortcode: [open_letter_signon_form]
 * ------------------------------------------------------------------------- */
function erfa_signon_render_form() {
    $endpoint = esc_url_raw(rest_url('erfa/v1/signon'));
    ob_start();
    ?>
    <div class="erfa-signon" style="max-width:700px;margin:0 auto;">
        <form id="erfaSignonForm">
            <p style="margin-bottom:12px;"><strong>Organizations and businesses only.</strong> If you are trying to sign as an individual we respectfully request you to <a href="https://erfapac.com/email-your-legislators/">send emails to your representatives</a> instead. Add your organization or business as a signatory to the CA Anti-Crime Open Letter. Approved organizations and businesses are listed on the open letter page. Contact details are used only to verify the sign-on and are not published.</p>
            <div style="margin-bottom:12px;">
                <label for="signonOrg"><strong>Organization name *</strong></label><br>
                <input type="text" id="signonOrg" required style="width:100%;padding:10px 12px;border:1px solid #ccc;border-radius:8px;">
            </div>
            <div style="display:flex;gap:12px;flex-wrap:wrap;">
                <div style="flex:1;min-width:220px;margin-bottom:12px;">
                    <label for="signonContact"><strong>Contact name *</strong></label><br>
                    <input type="text" id="signonContact" required style="width:100%;padding:10px 12px;border:1px solid #ccc;border-radius:8px;">
                </div>
                <div style="flex:1;min-width:220px;margin-bottom:12px;">
                    <label for="signonTitle"><strong>Title *</strong></label><br>
                    <input type="text" id="signonTitle" required style="width:100%;padding:10px 12px;border:1px solid #ccc;border-radius:8px;">
                </div>
            </div>
            <div style="display:flex;gap:12px;flex-wrap:wrap;">
                <div style="flex:1;min-width:220px;margin-bottom:12px;">
                    <label for="signonEmail"><strong>Contact email *</strong></label><br>
                    <input type="email" id="signonEmail" required style="width:100%;padding:10px 12px;border:1px solid #ccc;border-radius:8px;">
                </div>
                <div style="flex:1;min-width:220px;margin-bottom:12px;">
                    <label for="signonCity"><strong>City *</strong></label><br>
                    <input type="text" id="signonCity" required style="width:100%;padding:10px 12px;border:1px solid #ccc;border-radius:8px;">
                </div>
            </div>
            <div style="margin-bottom:12px;">
                <label for="signonPhone"><strong>Contact phone *</strong></label><br>
                <input type="tel" id="signonPhone" required autocomplete="tel" style="width:100%;padding:10px 12px;border:1px solid #ccc;border-radius:8px;">
            </div>
            <div style="margin-bottom:12px;">
                <label for="signonWebsite">Website</label><br>
                <input type="url" id="signonWebsite" placeholder="https://" style="width:100%;padding:10px 12px;border:1px solid #ccc;border-radius:8px;">
            </div>
            <!-- honeypot: real users leave this empty -->
            <div style="display:none;" aria-hidden="true">
                <label>Leave this field empty <input type="text" id="signonFax" tabindex="-1" autocomplete="off"></label>
            </div>
            <button type="submit" id="signonSubmit" style="background:#4285F4;color:#fff;border:1px solid #4285F4;border-radius:8px;padding:12px 20px;font-weight:600;cursor:pointer;">Sign On</button>
            <div id="signonMsg" style="margin-top:12px;display:none;padding:12px;border-radius:8px;"></div>
        </form>
        <script>
        (function () {
            var form = document.getElementById('erfaSignonForm');
            if (!form) return;

            var orgInput = document.getElementById('signonOrg');
            var submitBtn = document.getElementById('signonSubmit');
            var orgMsg = document.getElementById('signonMsg');
            function checkOrg() {
                var v = orgInput.value.trim().toLowerCase();
                var blocked = ['individual','personal','self','n/a','na','none'].indexOf(v) !== -1 || /\bindividuals?\b/.test(v);
                submitBtn.disabled = blocked;
                submitBtn.style.opacity = blocked ? '0.5' : '1';
                submitBtn.style.cursor = blocked ? 'not-allowed' : 'pointer';
                if (blocked) {
                    orgMsg.style.display = 'block';
                    orgMsg.style.background = '#f8d7da';
                    orgMsg.style.color = '#721c24';
                    orgMsg.textContent = 'This form is for organizations only, not individuals. Individuals: please email your legislators instead.';
                } else if (orgMsg.textContent.indexOf('organizations only') !== -1) {
                    orgMsg.style.display = 'none';
                    orgMsg.textContent = '';
                }
            }
            orgInput.addEventListener('input', checkOrg);
            checkOrg();
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                checkOrg();
                if (submitBtn.disabled) { return; }
                var msg = document.getElementById('signonMsg');
                var btn = document.getElementById('signonSubmit');
                btn.disabled = true;
                btn.textContent = 'Submitting...';
                var payload = {
                    org: document.getElementById('signonOrg').value.trim(),
                    contact: document.getElementById('signonContact').value.trim(),
                    title: document.getElementById('signonTitle').value.trim(),
                    email: document.getElementById('signonEmail').value.trim(),
                    phone: document.getElementById('signonPhone').value.trim(),
                    city: document.getElementById('signonCity').value.trim(),
                    website: document.getElementById('signonWebsite').value.trim(),
                    fax: document.getElementById('signonFax').value.trim()
                };
                fetch(<?php echo wp_json_encode($endpoint); ?>, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
                .then(function (res) {
                    msg.style.display = 'block';
                    if (res.ok && res.data && res.data.success) {
                        msg.style.background = '#d4edda';
                        msg.style.color = '#155724';
                        msg.textContent = res.data.message || 'Thank you. Your organization has been submitted for review.';
                        form.reset();
                    } else {
                        msg.style.background = '#f8d7da';
                        msg.style.color = '#721c24';
                        msg.textContent = (res.data && res.data.message) || 'Submission failed. Please check the form and try again.';
                    }
                }).catch(function () {
                    msg.style.display = 'block';
                    msg.style.background = '#f8d7da';
                    msg.style.color = '#721c24';
                    msg.textContent = 'Submission failed. Please try again.';
                }).finally(function () {
                    btn.disabled = false;
                    btn.textContent = 'Sign On';
                });
            });
        })();
        </script>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('open_letter_signon_form', 'erfa_signon_render_form');

/* ---------------------------------------------------------------------------
 * Signatory list shortcode: [open_letter_signatories]
 * ------------------------------------------------------------------------- */
function erfa_signon_render_list() {
    $approved = array_filter(erfa_signon_entries(), function ($e) {
        return isset($e['status']) && $e['status'] === 'approved';
    });
    usort($approved, function ($a, $b) {
        // Sign-on time order, earliest first.
        $ta = strtotime($a['time'] ?? '') ?: 0;
        $tb = strtotime($b['time'] ?? '') ?: 0;
        if ($ta !== $tb) return $ta - $tb;
        return strcasecmp($a['org'] ?? '', $b['org'] ?? '');
    });
    ob_start();
    echo '<div class="erfa-signatories" style="max-width:900px;margin:0 auto;">';
    echo '<h2>Signatories</h2>';
    if (!$approved) {
        echo '<p>Organizations that have signed on to this letter will be listed here.</p>';
    } else {
        echo '<ol style="margin-left:20px;">';
        foreach ($approved as $e) {
            $org = esc_html($e['org'] ?? '');
            $city = esc_html($e['city'] ?? '');
            $website = isset($e['website']) ? esc_url($e['website']) : '';
            echo '<li>';
            if ($website) {
                echo '<a href="' . $website . '" target="_blank" rel="noopener noreferrer">' . $org . '</a>';
            } else {
                echo $org;
            }
            if ($city !== '') echo ' — ' . $city;
            echo '</li>';
        }
        echo '</ol>';
    }
    echo '</div>';
    return ob_get_clean();
}
add_shortcode('open_letter_signatories', 'erfa_signon_render_list');

/* ---------------------------------------------------------------------------
 * Sign-on submission endpoint: POST /wp-json/erfa/v1/signon
 * ------------------------------------------------------------------------- */
add_action('rest_api_init', function () {
    register_rest_route('erfa/v1', '/signon', [
        'methods'  => 'POST',
        'callback' => function ($request) {
            $params = $request->get_json_params();
            if (!is_array($params)) $params = [];

            // Honeypot filled = bot. Pretend success, store nothing.
            if (!empty($params['fax'])) {
                return rest_ensure_response(['success' => true, 'message' => 'Thank you. Your organization has been submitted for review.']);
            }

            $org     = sanitize_text_field($params['org'] ?? '');
            $contact = sanitize_text_field($params['contact'] ?? '');
            $title   = sanitize_text_field($params['title'] ?? '');
            $email   = sanitize_email($params['email'] ?? '');
            $phone   = sanitize_text_field($params['phone'] ?? '');
            $city    = sanitize_text_field($params['city'] ?? '');
            $website = isset($params['website']) ? esc_url_raw(trim((string)$params['website'])) : '';

            if ($org === '' || $contact === '' || $title === '' || $city === '' || !is_email($email) || strlen(preg_replace('/\D/', '', $phone)) < 7) {
                return new WP_Error('erfa_signon_invalid',
                    'Please complete organization name, contact name, title, a valid contact email, contact phone, and city.',
                    ['status' => 400]);
            }
            if (preg_match('/^(individual|personal|self|n\/?a|none)$/i', $org) || preg_match('/\bindividuals?\b/i', $org)) {
                return new WP_Error('erfa_signon_individual',
                    'This form is for organizations only, not individuals. Individuals: please email your legislators at https://erfapac.com/email-your-legislators/',
                    ['status' => 400]);
            }

            $entries = erfa_signon_entries();
            foreach ($entries as $e) {
                if (strcasecmp($e['org'] ?? '', $org) === 0 && strcasecmp($e['email'] ?? '', $email) === 0) {
                    return rest_ensure_response([
                        'success' => true,
                        'message' => 'This organization has already signed on with this contact email. Thank you.',
                    ]);
                }
            }

            $entries[] = [
                'id'      => wp_generate_uuid4(),
                'org'     => $org,
                'contact' => $contact,
                'title'   => $title,
                'email'   => $email,
                'phone'   => $phone,
                'city'    => $city,
                'website' => $website,
                'time'    => current_time('c'),
                'status'  => 'pending',
            ];
            erfa_signon_save($entries);

            // Notify the site admin so a pending sign-on is not missed
            // while waiting for approval in WP Admin.
            $admin_email = get_option('admin_email');
            if ($admin_email && is_email($admin_email)) {
                $pending = count(array_filter($entries, function ($e) {
                    return ($e['status'] ?? '') === 'pending';
                }));
                $subject = sprintf('[ERFA PAC] New open letter sign-on pending: %s', $org);
                $body = "A new organization has signed on to the CA Anti-Crime Open Letter and is pending approval.\n\n"
                    . "Organization: {$org}\n"
                    . "Contact: {$contact}" . ($title !== '' ? " ({$title})" : '') . "\n"
                    . "Contact email: {$email}\n"
                    . "Contact phone: {$phone}\n"
                    . "City: {$city}\n"
                    . ($website !== '' ? "Website: {$website}\n" : '')
                    . "\nPending sign-ons: {$pending}\n"
                    . "Review and approve: " . admin_url('admin.php?page=erfa-signons') . "\n";
                wp_mail($admin_email, $subject, $body);
            }

            return rest_ensure_response([
                'success' => true,
                'message' => 'Thank you. Your organization has been submitted for review and will appear on the open letter page once approved.',
            ]);
        },
        'permission_callback' => '__return_true',
    ]);
});

/* ---------------------------------------------------------------------------
 * Address geocode endpoint: POST /wp-json/erfa/v1/geocode
 * Looks up the user's Assembly/Senate districts from their full street
 * address via the U.S. Census Geocoder, server-side (no third-party proxy,
 * address is not stored or logged). Returns district numbers only.
 * ------------------------------------------------------------------------- */
add_action('rest_api_init', function () {
    register_rest_route('erfa/v1', '/geocode', [
        'methods'  => 'POST',
        'callback' => function ($request) {
            $params = $request->get_json_params();
            if (!is_array($params)) $params = [];
            $street = substr(sanitize_text_field($params['street'] ?? ''), 0, 200);
            $city   = substr(sanitize_text_field($params['city'] ?? ''), 0, 100);
            $zip    = sanitize_text_field($params['zip'] ?? '');
            if ($street === '' || $city === '' || !preg_match('/^\d{5}$/', $zip)) {
                return new WP_Error('erfa_geocode_invalid',
                    'Street, city, and a 5-digit ZIP are required.', ['status' => 400]);
            }
            $url = add_query_arg([
                'address'   => $street . ', ' . $city . ', CA ' . $zip,
                'benchmark' => 'Public_AR_Current',
                'vintage'   => 'Current_Current',
                'format'    => 'json',
            ], 'https://geocoding.geo.census.gov/geocoder/geographies/onelineaddress');
            $response = wp_remote_get($url, ['timeout' => 12]);
            if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
                return rest_ensure_response(['found' => false]);
            }
            $data = json_decode(wp_remote_retrieve_body($response), true);
            $matches = $data['result']['addressMatches'] ?? [];
            if (!is_array($matches) || !$matches) {
                return rest_ensure_response(['found' => false]);
            }
            $ad = null; $sd = null;
            foreach (($matches[0]['geographies'] ?? []) as $key => $rows) {
                if (!is_array($rows) || !$rows) continue;
                $num = intval($rows[0]['BASENAME'] ?? 0);
                if (!$num) continue;
                if (strpos($key, 'State Legislative Districts - Lower') !== false) $ad = $num;
                if (strpos($key, 'State Legislative Districts - Upper') !== false) $sd = $num;
            }
            if (!$ad && !$sd) return rest_ensure_response(['found' => false]);
            return rest_ensure_response([
                'found' => true,
                'assemblyDistrict' => $ad,
                'senateDistrict' => $sd,
            ]);
        },
        'permission_callback' => '__return_true',
    ]);
});

/* ---------------------------------------------------------------------------
 * Admin: review sign-ons (WP Admin -> Open Letter Sign-Ons)
 * ------------------------------------------------------------------------- */
add_action('admin_menu', function () {
    $pending = count(array_filter(erfa_signon_entries(), function ($e) {
        return ($e['status'] ?? '') === 'pending';
    }));
    $label = 'Open Letter Sign-Ons' . ($pending ? ' (' . $pending . ')' : '');
    add_menu_page('Open Letter Sign-Ons', $label, 'manage_options',
        'erfa-signons', 'erfa_signon_admin_page', 'dashicons-groups', 26);
});

function erfa_signon_admin_page() {
    if (!current_user_can('manage_options')) return;

    if (isset($_POST['erfa_signon_action'], $_POST['erfa_signon_id']) &&
        check_admin_referer('erfa_signon_admin')) {
        $id = sanitize_text_field(wp_unslash($_POST['erfa_signon_id']));
        $action = sanitize_text_field(wp_unslash($_POST['erfa_signon_action']));
        $entries = erfa_signon_entries();
        foreach ($entries as $i => $e) {
            if (($e['id'] ?? '') !== $id) continue;
            if ($action === 'approve') $entries[$i]['status'] = 'approved';
            if ($action === 'unapprove') $entries[$i]['status'] = 'pending';
            if ($action === 'delete') unset($entries[$i]);
            if ($action === 'rename' && isset($_POST['erfa_signon_org'])) {
                $org = sanitize_text_field(wp_unslash($_POST['erfa_signon_org']));
                if ($org !== '') $entries[$i]['org'] = $org;
            }
        }
        erfa_signon_save($entries);
        echo '<div class="notice notice-success"><p>Updated.</p></div>';
    }

    $entries = erfa_signon_entries();
    usort($entries, function ($a, $b) {
        // Pending first, then newest first.
        $pa = ($a['status'] ?? '') === 'pending' ? 0 : 1;
        $pb = ($b['status'] ?? '') === 'pending' ? 0 : 1;
        if ($pa !== $pb) return $pa - $pb;
        return strcmp($b['time'] ?? '', $a['time'] ?? '');
    });

    echo '<div class="wrap"><h1>Open Letter Sign-Ons</h1>';
    echo '<p>Approved organizations appear on the open letter page via the [open_letter_signatories] shortcode. Contact emails and phone numbers are never published.</p>';
    if (!$entries) {
        echo '<p>No sign-ons yet.</p></div>';
        return;
    }
    echo '<table class="widefat striped"><thead><tr>';
    foreach (['Organization', 'Contact', 'Email', 'Phone', 'City', 'Website', 'Submitted', 'Status', 'Actions'] as $h) {
        echo '<th>' . esc_html($h) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($entries as $e) {
        echo '<tr>';
        echo '<td><strong>' . esc_html($e['org'] ?? '') . '</strong></td>';
        echo '<td>' . esc_html(trim(($e['contact'] ?? '') . (!empty($e['title']) ? ', ' . $e['title'] : ''))) . '</td>';
        echo '<td>' . esc_html($e['email'] ?? '') . '</td>';
        echo '<td>' . esc_html($e['phone'] ?? '') . '</td>';
        echo '<td>' . esc_html($e['city'] ?? '') . '</td>';
        echo '<td>' . (!empty($e['website']) ? '<a href="' . esc_url($e['website']) . '" target="_blank" rel="noopener noreferrer">' . esc_html($e['website']) . '</a>' : '') . '</td>';
        echo '<td>' . esc_html($e['time'] ?? '') . '</td>';
        echo '<td>' . esc_html($e['status'] ?? '') . '</td>';
        echo '<td><form method="post" style="display:inline;">';
        wp_nonce_field('erfa_signon_admin');
        echo '<input type="hidden" name="erfa_signon_id" value="' . esc_attr($e['id'] ?? '') . '">';
        if (($e['status'] ?? '') === 'pending') {
            echo '<button class="button button-primary" name="erfa_signon_action" value="approve">Approve</button> ';
        } else {
            echo '<button class="button" name="erfa_signon_action" value="unapprove">Unapprove</button> ';
        }
        echo '<button class="button" name="erfa_signon_action" value="delete">Delete</button>';
        echo '<div style="margin-top:6px;"><input type="text" name="erfa_signon_org" value="' . esc_attr($e['org'] ?? '') . '" style="width:180px;"> ';
        echo '<button class="button" name="erfa_signon_action" value="rename">Rename</button></div>';
        echo '</form></td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}
