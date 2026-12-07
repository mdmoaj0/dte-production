<?php

/**
 * Homepage Customizer. Controls edit landing-page text, links, and images.
 * Unchanged settings keep the original markup.
 */

function dte_home_fields() {
    static $fields = null;

    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/home-fields.php';
    }

    return $fields;
}

function dte_home_sections() {
    return array(
        'header' => 'Header and menu',
        'hero' => 'Hero',
        'program-cards' => 'Program cards and assessment',
        'empowering-owners' => 'Empowering owners',
        'promotions' => 'Promotions',
        'training-programs' => 'Training programs',
        'our-story' => 'Our story',
        'reviews' => 'Reviews',
        'group-classes' => 'Group classes',
        'instagram' => 'Instagram',
        'veteran-owned' => 'Veteran owned',
        'every-breed' => 'Every breed',
        'free-assessment' => 'Free assessment',
        'dog-training' => 'Dog training',
        'professional-trainers' => 'Professional trainers',
        'elevate' => 'Elevate',
        'award-winning' => 'Award-winning',
        'footer' => 'Footer',
    );
}

function dte_home_sanitize($value, $type) {
    if ($type === 'url') {
        $value = trim(wp_strip_all_tags((string) $value));
        if ($value === '') {
            return '';
        }
        $first = $value[0];
        if ($first === '/' || $first === '#' || $first === '?') {
            if (preg_match('/[\r\n<>"\']/', $value)) {
                return '';
            }
            return $value;
        }
        return esc_url_raw($value);
    }

    if ($type === 'image') {
        return esc_url_raw((string) $value);
    }

    if ($type === 'textarea') {
        return sanitize_textarea_field((string) $value);
    }

    return sanitize_text_field((string) $value);
}

function dte_home_same($saved, $default, $type) {
    if ($type === 'url' || $type === 'image') {
        return trim((string) $saved) === trim((string) $default);
    }

    $norm = static function ($value) {
        $value = str_replace("\xC2\xA0", ' ', (string) $value);
        $value = preg_replace('/\s+/', ' ', $value);
        return trim($value);
    };

    return $norm($saved) === $norm($default);
}

function dte_home_format($value, $type) {
    if ($type === 'url') {
        return esc_attr(dte_home_sanitize($value, 'url'));
    }
    if ($type === 'image') {
        return esc_url(dte_home_sanitize($value, 'image'));
    }
    return esc_html(dte_home_sanitize($value, $type));
}

function dte_register_markup_panel($wp_customize, $panel_id, $panel_title, $panel_description, $panel_priority, $sections, $fields) {
    $wp_customize->add_panel(
        $panel_id,
        array(
            'title' => $panel_title,
            'description' => $panel_description,
            'priority' => $panel_priority,
        )
    );

    $priority = 10;
    $added = array();
    $labels = array();

    foreach ($fields as $field) {
        if ($field['default'] === '|') {
            continue;
        }

        $part = $field['part'];
        if (!isset($added[$part])) {
            $wp_customize->add_section(
                $panel_id . '_' . $part,
                array(
                    'title' => isset($sections[$part]) ? $sections[$part] : $part,
                    'panel' => $panel_id,
                    'priority' => $priority,
                )
            );
            $priority += 10;
            $added[$part] = true;
            $labels[$part] = array();
        }

        $label = $field['label'];
        if ($field['type'] === 'image') {
            $path = parse_url($field['default'], PHP_URL_PATH);
            $label = 'Image: ' . ($path ? basename($path) : 'file');
        } elseif ($field['type'] === 'url') {
            $label = 'Link URL: ' . $label;
        }

        if (!isset($labels[$part][$label])) {
            $labels[$part][$label] = 1;
        } else {
            $labels[$part][$label]++;
            $label .= ' (' . $labels[$part][$label] . ')';
        }

        $type = $field['type'];
        $wp_customize->add_setting(
            $field['id'],
            array(
                'default' => $field['default'],
                'type' => 'theme_mod',
                'transport' => 'postMessage',
                'sanitize_callback' => static function ($value) use ($type) {
                    return dte_home_sanitize($value, $type);
                },
            )
        );

        $control = array(
            'label' => $label,
            'section' => $panel_id . '_' . $part,
            'settings' => $field['id'],
        );

        $svg = $type === 'image' && preg_match('/\.svg($|\?)/i', $field['default']);
        if ($type === 'image' && !$svg) {
            $wp_customize->add_control(
                new WP_Customize_Image_Control(
                    $wp_customize,
                    $field['id'],
                    $control
                )
            );
        } else {
            if ($type === 'textarea') {
                $control['type'] = 'textarea';
            } elseif ($type === 'url' || $svg) {
                $control['type'] = 'url';
            } else {
                $control['type'] = 'text';
            }
            $wp_customize->add_control($field['id'], $control);
        }
    }
}

function dte_home_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_home',
        'Homepage',
        'Edit the landing page. Text, links, and images update on the homepage.',
        10,
        dte_home_sections(),
        dte_home_fields()
    );
}

function dte_home_tag_at($html, $offset) {
    $pos = $offset;
    while ($pos > 0) {
        $start = strrpos(substr($html, 0, $pos), '<');
        if ($start === false) {
            return null;
        }
        if (preg_match('/^<([a-zA-Z0-9:-]+)/', substr($html, $start, 40), $match)) {
            return array(
                'start' => $start,
                'name' => strtolower($match[1]),
            );
        }
        $pos = $start;
    }

    return null;
}

function dte_home_is_attribute($html, $offset) {
    $before = substr($html, max(0, $offset - 8), min(8, $offset));
    return (bool) preg_match('/=\s*[\'"]$/', $before);
}

function dte_home_queue_marker(&$inserts, $tag_start, $tag_name, $id, $type) {
    $pos = $tag_start + 1 + strlen($tag_name);
    if (!isset($inserts[$pos])) {
        $inserts[$pos] = array();
    }
    $inserts[$pos][] = array($id, $type);
}

function dte_home_apply_ops($html, $ops) {
    usort(
        $ops,
        static function ($a, $b) {
            if ($a[0] === $b[0]) {
                return $b[1] - $a[1];
            }
            return $b[0] - $a[0];
        }
    );

    $limit = null;
    foreach ($ops as $op) {
        $start = $op[0];
        $length = $op[1];
        if ($limit !== null && $start + $length > $limit) {
            continue;
        }
        if ($start < 0 || $start + $length > strlen($html)) {
            continue;
        }
        $html = substr($html, 0, $start) . $op[2] . substr($html, $start + $length);
        $limit = $start;
    }

    return $html;
}

function dte_home_norm_text($value) {
    $value = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $value = str_replace("\xC2\xA0", ' ', $value);
    $value = preg_replace('/\s+/', ' ', $value);
    return trim($value);
}

function dte_home_slice_is_default($slice, $default) {
    if (strpos($slice, '<') !== false || strpos($slice, '>') !== false) {
        return false;
    }
    if ($slice === $default) {
        return true;
    }
    $default_norm = dte_home_norm_text($default);
    if ($default_norm === '') {
        return false;
    }
    return dte_home_norm_text($slice) === $default_norm;
}

function dte_home_find_default($html, $default, $expect) {
    $default = (string) $default;
    if (strlen($default) < 4) {
        return null;
    }

    $needles = array($default);
    $encoded = str_replace('&', '&amp;', $default);
    if ($encoded !== $default) {
        $needles[] = $encoded;
        $needles[] = $encoded . '&nbsp;';
    }

    $from = max(0, $expect - 12000);
    $limit = $expect + 12000;
    $best = null;
    $html_len = strlen($html);
    foreach ($needles as $needle) {
        $search = $from;
        $needle_len = strlen($needle);
        while ($search < $html_len) {
            $found = strpos($html, $needle, $search);
            if ($found === false || $found > $limit) {
                break;
            }
            $dist = abs($found - $expect);
            if ($best === null || $dist < $best[0]) {
                $best = array($dist, $found, $needle_len);
            }
            $search = $found + 1;
        }
    }

    if ($best === null) {
        return null;
    }

    return array($best[1], $best[2]);
}

function dte_home_locate($html, $offset, $length, $default, &$delta) {
    $html_len = strlen($html);
    $pos = (int) $offset + (int) $delta;
    if ($pos >= 0 && $length >= 0 && $pos + $length <= $html_len && dte_home_slice_is_default(substr($html, $pos, $length), $default)) {
        return array($pos, (int) $length);
    }

    $found = dte_home_find_default($html, $default, (int) $offset + (int) $delta);
    if ($found === null) {
        return null;
    }

    $delta = $found[0] - (int) $offset;
    return $found;
}

function dte_home_resolved_fields($html, $fields) {
    $delta = 0;
    $resolved = array();
    $html_len = strlen($html);

    foreach ($fields as $field) {
        if (!isset($field['default']) || $field['default'] === '|') {
            continue;
        }

        $loc = dte_home_locate($html, (int) $field['offset'], (int) $field['length'], $field['default'], $delta);
        if ($loc === null) {
            continue;
        }

        $field['offset'] = $loc[0];
        $field['length'] = $loc[1];
        if (!empty($field['extra']) && is_array($field['extra'])) {
            $extras = array();
            foreach ($field['extra'] as $extra) {
                $pos = (int) $extra['offset'] + $delta;
                $len = (int) $extra['length'];
                if ($pos < 0 || $len < 1 || $pos + $len > $html_len) {
                    continue;
                }
                $slice = substr($html, $pos, $len);
                if (strpos($slice, '<') !== false || strpos($slice, '>') !== false) {
                    continue;
                }
                $same_asset = strpos($slice, $field['default']) !== false || dte_home_slice_is_default($slice, $field['default']);
                $is_url = (bool) preg_match('#^(https?:)?/#', $slice);
                if (!$same_asset && !$is_url) {
                    continue;
                }
                $extra['offset'] = $pos;
                $extras[] = $extra;
            }
            $field['extra'] = $extras;
        }
        $resolved[] = $field;
    }

    return $resolved;
}

function dte_home_prepare_preview($html, $fields = null) {
    if ($fields === null) {
        $fields = dte_home_fields();
    }
    $fields = dte_home_resolved_fields($html, $fields);
    $mods = get_theme_mods();
    $ops = array();
    $inserts = array();

    foreach ($fields as $field) {
        if ($field['default'] === '|') {
            continue;
        }

        $id = $field['id'];
        $offset = (int) $field['offset'];
        $length = (int) $field['length'];
        if ($offset < 0 || $length < 0 || $offset + $length > strlen($html)) {
            continue;
        }

        $saved = array_key_exists($id, $mods) ? $mods[$id] : null;
        $changed = $saved !== null && !dte_home_same($saved, $field['default'], $field['type']);
        $type = $field['type'];
        $tag = dte_home_tag_at($html, $offset);
        $tag_name = $tag ? $tag['name'] : '';
        $is_attribute = dte_home_is_attribute($html, $offset);

        if (($type === 'text' || $type === 'textarea') && !$is_attribute && $tag_name !== 'title') {
            $inner = $changed ? dte_home_format($saved, $type) : substr($html, $offset, $length);
            $ops[] = array(
                $offset,
                $length,
                '<span data-dte-setting="' . esc_attr($id) . '" data-dte-type="text">' . $inner . '</span>',
            );
            continue;
        }

        if ($tag) {
            $marker_tag = $tag;
            $marker = $type;
            if ($type === 'text' || $type === 'textarea') {
                if ($tag_name === 'title') {
                    $marker = 'title';
                } elseif ($tag_name === 'meta') {
                    $marker = 'meta';
                } elseif ($tag_name === 'img') {
                    $marker = 'alt';
                } elseif ($is_attribute) {
                    $marker = 'attr';
                }
            } elseif ($type === 'image' && $tag_name === 'meta') {
                $marker = 'meta';
            }
            dte_home_queue_marker($inserts, $marker_tag['start'], $marker_tag['name'], $id, $marker);
        }

        if ($changed) {
            $value = dte_home_format($saved, $type === 'image' && $tag_name === 'meta' ? 'url' : $type);
            $ops[] = array($offset, $length, $value);
            if ($type === 'image' && $tag_name !== 'meta' && !empty($field['extra'])) {
                foreach ($field['extra'] as $extra) {
                    $ops[] = array((int) $extra['offset'], (int) $extra['length'], $value);
                }
            }
        }
    }

    foreach ($inserts as $pos => $markers) {
        $attrs = '';
        $used_setting = false;
        $extras = array();
        foreach ($markers as $marker) {
            $id = $marker[0];
            $marker_type = $marker[1];
            if ($marker_type === 'alt') {
                $attrs .= ' data-dte-alt="' . esc_attr($id) . '"';
                continue;
            }
            if (!$used_setting) {
                $attrs .= ' data-dte-setting="' . esc_attr($id) . '" data-dte-type="' . esc_attr($marker_type) . '"';
                $used_setting = true;
                continue;
            }
            $extras[] = $id . ':' . $marker_type;
        }
        if ($extras) {
            $attrs .= ' data-dte-extras="' . esc_attr(implode(',', $extras)) . '"';
        }
        $ops[] = array((int) $pos, 0, $attrs);
    }

    return dte_home_apply_ops($html, $ops);
}

function dte_home_apply_customizer($html, $fields = null, $prefix = 'dte_home_') {
    if ($fields === null) {
        $fields = dte_home_fields();
    }
    $fields = dte_home_resolved_fields($html, $fields);
    $mods = get_theme_mods();
    $active = array();
    $prefix_length = strlen($prefix);
    foreach ($mods as $key => $value) {
        if (strncmp((string) $key, $prefix, $prefix_length) === 0) {
            $active[$key] = $value;
        }
    }
    if (!$active) {
        return $html;
    }

    $edits = array();
    foreach ($fields as $field) {
        if (!array_key_exists($field['id'], $active)) {
            continue;
        }
        $saved = $active[$field['id']];
        if (dte_home_same($saved, $field['default'], $field['type'])) {
            continue;
        }
        $replacement = dte_home_format($saved, $field['type']);
        $edits[] = array(
            'offset' => (int) $field['offset'],
            'length' => (int) $field['length'],
            'value' => $replacement,
        );
        if ($field['type'] === 'image' && !empty($field['extra'])) {
            foreach ($field['extra'] as $extra) {
                $edits[] = array(
                    'offset' => (int) $extra['offset'],
                    'length' => (int) $extra['length'],
                    'value' => $replacement,
                );
            }
        }
    }

    if (!$edits) {
        return $html;
    }

    usort(
        $edits,
        static function ($a, $b) {
            return $b['offset'] - $a['offset'];
        }
    );

    foreach ($edits as $edit) {
        $start = $edit['offset'];
        $length = $edit['length'];
        if ($start < 0 || $length < 0 || $start + $length > strlen($html)) {
            continue;
        }
        $html = substr($html, 0, $start) . $edit['value'] . substr($html, $start + $length);
    }

    return $html;
}

function dte_home_customizer_preview($html) {
    ob_start();
    wp_head();
    $head = ob_get_clean();

    ob_start();
    wp_footer();
    $foot = ob_get_clean();

    $html = preg_replace('/<\/head>/i', $head . '</head>', $html, 1);
    $html = preg_replace('/<\/body>/i', $foot . '</body>', $html, 1);

    return $html;
}

function dte_home_enqueue_preview_script() {
    if (!is_customize_preview()) {
        return;
    }
    wp_enqueue_script(
        'dte-customizer-preview',
        get_template_directory_uri() . '/assets/js/customizer-preview.js',
        array('customize-preview'),
        '2',
        true
    );
}

add_action('customize_register', 'dte_home_customize_register');
add_action('wp_enqueue_scripts', 'dte_home_enqueue_preview_script');
