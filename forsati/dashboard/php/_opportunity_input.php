<?php

declare(strict_types=1);

require_once __DIR__ . '/_opportunity_images.php';
require_once __DIR__ . '/../../includes/youtube.php';

function dashboard_resolve_opportunity_image_url(string $url): string
{
    if (preg_match('~^https?://(?:share\.google|www\.google\.com)/(?:imgres|.+)~i', $url) !== 1) {
        return $url;
    }

    $effectiveUrl = $url;
    $responseBody = '';

    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_USERAGENT => 'Forsati-Image-Resolver',
        ]);
        $responseBody = (string) curl_exec($curl);
        $effectiveUrl = (string) (curl_getinfo($curl, CURLINFO_EFFECTIVE_URL) ?: $url);
        curl_close($curl);
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 12,
                'user_agent' => 'Forsati-Image-Resolver',
                'follow_location' => 1,
                'max_redirects' => 10,
            ],
        ]);
        $responseBody = (string) @file_get_contents($url, false, $context);
        $effectiveUrlHeaders = $http_response_header ?? [];
        foreach (array_reverse($effectiveUrlHeaders) as $header) {
            if (preg_match('/^Location:\\s*(.+)$/i', trim($header), $matches)) {
                $effectiveUrl = trim($matches[1]);
                break;
            }
        }
    }

    $parts = parse_url($effectiveUrl);
    parse_str((string) ($parts['query'] ?? ''), $query);
    if (!empty($query['imgurl']) && is_string($query['imgurl'])) {
        $directUrl = trim($query['imgurl']);
        if (dashboard_valid_optional_url($directUrl)) {
            return $directUrl;
        }
    }

    if ($responseBody !== '' && preg_match('~["\'](https?:[^"\']+\.(?:jpg|jpeg|png|webp)(?:\?[^"\']*)?)["\']~i', $responseBody, $matches)) {
        return html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    return $url;
}

function dashboard_read_opportunity_input(
    PDO $pdo,
    array $input,
    array $files = [],
    ?string $currentImage = null
): array {
    $values = [
        'title_ar' => trim((string) ($input['title_ar'] ?? '')),
        'title_en' => trim((string) ($input['title_en'] ?? '')),
        'description_ar' => trim((string) ($input['description_ar'] ?? '')),
        'description_en' => trim((string) ($input['description_en'] ?? '')),
        'category_id' => trim((string) ($input['category_id'] ?? '')),
        'organization' => trim((string) ($input['organization'] ?? '')),
        'organization_whatsapp' => trim((string) ($input['organization_whatsapp'] ?? '')),
        'location' => trim((string) ($input['location'] ?? '')),
        'country' => trim((string) ($input['country'] ?? '')),
        'university' => trim((string) ($input['university'] ?? '')),
        'deadline' => trim((string) ($input['deadline'] ?? '')),
        'event_date' => trim((string) ($input['event_date'] ?? '')),
        'apply_link' => trim((string) ($input['apply_link'] ?? '')),
        'course_instructor' => trim((string) ($input['course_instructor'] ?? '')),
        'course_duration' => trim((string) ($input['course_duration'] ?? '')),
        'course_videos' => [],
        'category_type' => '',
        'image' => null,
    ];

    if ($values['title_ar'] === '' || $values['title_en'] === ''
        || $values['description_ar'] === '' || $values['description_en'] === '') {
        return [$values, 'dash_required_fields', null];
    }

    $categoryId = filter_var($values['category_id'], FILTER_VALIDATE_INT);
    if ($categoryId === false || $categoryId === null || $categoryId < 1) {
        return [$values, 'dash_category_required', null];
    }

    $categoryQuery = $pdo->prepare('SELECT id, type_key FROM categories WHERE id = :id LIMIT 1');
    $categoryQuery->execute(['id' => $categoryId]);
    $category = $categoryQuery->fetch();
    if (!$category) {
        return [$values, 'dash_category_missing', null];
    }
    $values['category_id'] = $categoryId;
    $values['category_type'] = (string) $category['type_key'];

    $categoryType = $values['category_type'];
    if (!in_array($categoryType, ['course', 'scholarship', 'volunteer', 'general'], true)) {
        $categoryType = 'general';
        $values['category_type'] = 'general';
    }

    if (in_array($categoryType, ['general', 'volunteer'], true)
        && $values['organization'] === '') {
        return [$values, 'dash_required_fields', null];
    }
    if (strlen($values['organization']) > 150 || strlen($values['location']) > 100) {
        return [$values, 'dash_opportunity_field_too_long', null];
    }

    if (in_array($categoryType, ['general', 'volunteer'], true)
        && $values['organization_whatsapp'] !== '') {
        if (preg_match('/^[+0-9().\-\s]+$/', $values['organization_whatsapp']) !== 1) {
            return [$values, 'dash_organization_whatsapp_invalid', null];
        }
        $whatsappNumber = preg_replace('/[+().\-\s]/', '', $values['organization_whatsapp']);
        if (!is_string($whatsappNumber)) {
            return [$values, 'dash_organization_whatsapp_invalid', null];
        }
        if (str_starts_with($whatsappNumber, '00')) {
            $whatsappNumber = substr($whatsappNumber, 2);
        }
        if (preg_match('/^[1-9][0-9]{7,14}$/', $whatsappNumber) !== 1) {
            return [$values, 'dash_organization_whatsapp_invalid', null];
        }
        $values['organization_whatsapp'] = $whatsappNumber;
    } else {
        $values['organization_whatsapp'] = null;
    }

    if ($categoryType !== 'course' && $values['deadline'] !== '') {
        $deadline = DateTime::createFromFormat('!Y-m-d', $values['deadline']);
        if (!$deadline || $deadline->format('Y-m-d') !== $values['deadline']) {
            return [$values, 'dash_deadline_invalid', null];
        }
    }

    if ($categoryType === 'volunteer') {
        if ($values['event_date'] === '') {
            return [$values, 'dash_volunteer_fields_required', null];
        }
        $eventDate = DateTime::createFromFormat('!Y-m-d', $values['event_date']);
        if (!$eventDate || $eventDate->format('Y-m-d') !== $values['event_date']) {
            return [$values, 'dash_event_date_invalid', null];
        }
        if ($values['location'] === ''
            || ($values['apply_link'] === '' && $values['organization_whatsapp'] === '')) {
            return [$values, 'dash_volunteer_fields_required', null];
        }
    }

    if ($categoryType === 'scholarship'
        && ($values['country'] === '' || $values['university'] === '' || $values['apply_link'] === '')) {
        return [$values, 'dash_scholarship_fields_required', null];
    }
    if (strlen($values['country']) > 120
        || strlen($values['university']) > 255
        || strlen($values['course_instructor']) > 255
        || strlen($values['course_duration']) > 100) {
        return [$values, 'dash_opportunity_field_too_long', null];
    }

    if (!dashboard_valid_optional_url($values['apply_link'])) {
        return [$values, 'dash_url_invalid', null];
    }
    if (strlen($values['apply_link']) > 255) {
        return [$values, 'dash_application_link_too_long', null];
    }

    $values['deadline'] = $values['deadline'] !== '' ? $values['deadline'] : null;
    $values['apply_link'] = $values['apply_link'] !== '' ? $values['apply_link'] : null;
    $values['event_date'] = $values['event_date'] !== '' ? $values['event_date'] : null;
    $values['country'] = $values['country'] !== '' ? $values['country'] : null;
    $values['university'] = $values['university'] !== '' ? $values['university'] : null;
    $values['course_instructor'] = $values['course_instructor'] !== ''
        ? $values['course_instructor']
        : null;
    $values['course_duration'] = $values['course_duration'] !== ''
        ? $values['course_duration']
        : null;

    if ($categoryType === 'course') {
        $videoInputs = $input['course_videos'] ?? [];
        if (!is_array($videoInputs)) {
            $videoInputs = [];
        }
        $videoUrls = [];
        foreach ($videoInputs as $videoLine) {
            $videoLine = trim((string) $videoLine);
            if ($videoLine === '') {
                continue;
            }
            $videoId = forsati_youtube_video_id($videoLine);
            if ($videoId === null) {
                return [$values, 'dash_course_video_url_invalid', null];
            }
            $videoUrls[$videoId] = 'https://www.youtube.com/watch?v=' . $videoId;
        }
        if (count($videoUrls) < 3) {
            return [$values, 'dash_course_video_min_required', null];
        }
        $values['course_videos'] = array_values($videoUrls);
        $values['organization'] = null;
        $values['organization_whatsapp'] = null;
        $values['location'] = null;
        $values['country'] = null;
        $values['university'] = null;
        $values['event_date'] = null;
        $values['apply_link'] = null;
        $values['deadline'] = null;
    } elseif ($categoryType === 'scholarship') {
        $values['organization'] = null;
        $values['organization_whatsapp'] = null;
        $values['location'] = null;
        $values['event_date'] = null;
        $values['course_instructor'] = null;
        $values['course_duration'] = null;
    } elseif ($categoryType === 'volunteer') {
        $values['country'] = null;
        $values['university'] = null;
        $values['course_instructor'] = null;
        $values['course_duration'] = null;
    } else {
        $values['country'] = null;
        $values['university'] = null;
        $values['event_date'] = null;
        $values['course_instructor'] = null;
        $values['course_duration'] = null;
    }

    $imageSource = $input['image_source'] ?? '';
    $imageUrl = trim((string) ($input['image_url'] ?? ''));
    $uploadedFile = $files['image_file'] ?? [];
    $uploadError = is_array($uploadedFile)
        ? ($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE)
        : UPLOAD_ERR_NO_FILE;
    $hasUpload = $uploadError !== UPLOAD_ERR_NO_FILE;

    if (!in_array($imageSource, ['keep', 'url', 'upload'], true)) {
        return [$values, 'dash_image_source_invalid', null];
    }

    if ($imageSource === 'keep') {
        if ($currentImage === null || $currentImage === '' || $hasUpload) {
            return [$values, 'dash_image_choose_one', null];
        }
        $values['image'] = $currentImage;
        return [$values, null, null];
    }

    if ($imageSource === 'url') {
        if ($hasUpload) {
            return [$values, 'dash_image_choose_one', null];
        }
        if (strlen($imageUrl) > 255) {
            return [$values, 'dash_image_url_too_long', null];
        }
        if (!dashboard_valid_optional_url($imageUrl)) {
            return [$values, 'dash_url_invalid', null];
        }
        $resolvedImageUrl = dashboard_resolve_opportunity_image_url($imageUrl);
        if (strlen($resolvedImageUrl) > 255) {
            return [$values, 'dash_image_url_too_long', null];
        }
        $values['image'] = $resolvedImageUrl !== '' ? $resolvedImageUrl : null;
        return [$values, null, null];
    }

    if ($imageUrl !== '') {
        return [$values, 'dash_image_choose_one', null];
    }

    [$imagePath, $imageError] = dashboard_store_opportunity_image(
        is_array($uploadedFile) ? $uploadedFile : []
    );
    if ($imageError !== null) {
        return [$values, $imageError, null];
    }

    $values['image'] = $imagePath;
    return [$values, null, $imagePath];
}

function dashboard_save_opportunity_videos(PDO $pdo, int $opportunityId, array $videoUrls): void
{
    $delete = $pdo->prepare('DELETE FROM opportunity_videos WHERE opportunity_id = :opportunity_id');
    $delete->execute(['opportunity_id' => $opportunityId]);
    if ($videoUrls === []) {
        return;
    }

    $insert = $pdo->prepare(
        'INSERT INTO opportunity_videos (opportunity_id, video_url, sort_order) '
        . 'VALUES (:opportunity_id, :video_url, :sort_order)'
    );
    foreach ($videoUrls as $sortOrder => $videoUrl) {
        $insert->execute([
            'opportunity_id' => $opportunityId,
            'video_url' => $videoUrl,
            'sort_order' => $sortOrder,
        ]);
    }
}
