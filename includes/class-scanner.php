<?php
/**
 * Pure, read-only scanner for saved Elementor documents.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */
namespace LayoutContentAudit;

final class Scanner {
    const MAX_NODES = 10000;
    const MAX_DEPTH = 64;
    const MAX_JSON_BYTES = 8388608;
    const MAX_FINDINGS = 1000;

    /**
     * @param string|array $data Elementor document JSON or decoded array.
     * @param callable|null $alt_lookup Returns string alt text, or null if the attachment is unknown.
     * @return array
     */
    public static function scan($data, $alt_lookup = null) {
        $result = array('nodes' => 0, 'widgets' => 0, 'headings' => 0, 'complete' => true, 'findings' => array());
        if (is_string($data)) {
            if (strlen($data) > self::MAX_JSON_BYTES) {
                $result['complete'] = false;
                self::finding($result, 'document_limit', 'notice', '', 'Document exceeds the 8 MiB scan limit.');
                return $result;
            }
            $data = json_decode($data, true, 128);
        }
        if (!is_array($data) || array_values($data) !== $data) {
            $result['complete'] = false;
            self::finding($result, 'invalid_document', 'notice', '', 'Saved document data is invalid or unsupported.');
            return $result;
        }
        $previous = 0;
        $h1 = 0;
        self::walk($data, $result, $alt_lookup, $previous, $h1, 0);
        if ($h1 > 1) {
            self::finding($result, 'multiple_h1', 'review', '', 'Multiple H1 widgets in this document; review heading hierarchy.');
        }
        return $result;
    }

    private static function finding(&$result, $code, $severity, $id, $message) {
        if (count($result['findings']) >= self::MAX_FINDINGS) {
            $result['complete'] = false;
            return;
        }
        $result['findings'][] = array('code' => $code, 'severity' => $severity, 'element' => $id, 'message' => $message);
    }

    private static function text($value) {
        return is_string($value) ? trim(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
    }

    private static function dynamic($settings, $key) {
        return isset($settings['__dynamic__']) && is_array($settings['__dynamic__']) && !empty($settings['__dynamic__'][$key]);
    }

    private static function walk($elements, &$result, $alt_lookup, &$previous, &$h1, $depth) {
        if ($depth > self::MAX_DEPTH) {
            $result['complete'] = false;
            return;
        }
        foreach ($elements as $element) {
            if ($result['nodes'] >= self::MAX_NODES) {
                $result['complete'] = false;
                return;
            }
            ++$result['nodes'];
            if (!is_array($element)) {
                $result['complete'] = false;
                continue;
            }
            $id = isset($element['id']) && is_string($element['id']) ? $element['id'] : '';
            $type = isset($element['widgetType']) && is_string($element['widgetType']) ? $element['widgetType'] : '';
            $settings = isset($element['settings']) && is_array($element['settings']) ? $element['settings'] : array();
            if ($type !== '') {
                ++$result['widgets'];
            }
            if ($type === 'heading' && !self::dynamic($settings, 'title')) {
                $title = self::text($settings['title'] ?? '');
                if ($title === '') {
                    self::finding($result, 'empty_heading', 'review', $id, 'Heading widget has no saved text.');
                }
                $tag = $settings['header_size'] ?? 'h2';
                if (is_string($tag) && preg_match('/^h([1-6])$/i', $tag, $matches)) {
                    $level = (int) $matches[1];
                    ++$result['headings'];
                    if ($level === 1) {
                        ++$h1;
                    }
                    if ($previous > 0 && $level > $previous + 1) {
                        self::finding($result, 'heading_skip', 'review', $id, 'Heading level jumps from H' . $previous . ' to H' . $level . '.');
                    }
                    $previous = $level;
                }
            }
            if ($type === 'image' && !self::dynamic($settings, 'image')) {
                $image = isset($settings['image']) && is_array($settings['image']) ? $settings['image'] : array();
                $attachment = filter_var($image['id'] ?? 0, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
                $url = is_string($image['url'] ?? null) ? trim($image['url']) : '';
                if (!$attachment && $url === '') {
                    self::finding($result, 'empty_image', 'review', $id, 'Image widget has no saved media.');
                } elseif ($attachment && is_callable($alt_lookup)) {
                    $alt = call_user_func($alt_lookup, $attachment);
                    if (is_string($alt) && trim($alt) === '') {
                        self::finding($result, 'image_alt_review', 'review', $id, 'Media attachment #' . $attachment . ' has empty alt text. Confirm whether the image is decorative.');
                    } elseif ($alt === null) {
                        self::finding($result, 'missing_attachment', 'review', $id, 'Media attachment #' . $attachment . ' could not be resolved.');
                    }
                } elseif (!$attachment) {
                    self::finding($result, 'external_image', 'notice', $id, 'Image URL has no local attachment; alt text needs manual review.');
                }
            }
            if ($type === 'button' && !self::dynamic($settings, 'text') && self::text($settings['text'] ?? '') === '') {
                self::finding($result, 'empty_button', 'review', $id, 'Button has no saved label. Check its accessible name.');
            }
            if ($type === 'button' && !self::dynamic($settings, 'link')) {
                $link = isset($settings['link']) && is_array($settings['link']) ? $settings['link'] : array();
                $url = is_string($link['url'] ?? null) ? trim($link['url']) : '';
                if ($url === '' || $url === '#') {
                    self::finding($result, 'placeholder_link', 'review', $id, 'Button destination is empty or a placeholder. Review intentional JavaScript triggers separately.');
                }
            }
            if (isset($element['elements'])) {
                if (is_array($element['elements'])) {
                    self::walk($element['elements'], $result, $alt_lookup, $previous, $h1, $depth + 1);
                } else {
                    $result['complete'] = false;
                }
            }
        }
    }
}
