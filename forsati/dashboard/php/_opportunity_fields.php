<?php

declare(strict_types=1);

$formValues = $formValues ?? [];
$categories = $categories ?? [];
$existingImage = (string) ($existingImage ?? '');
$imageSource = (string) ($formValues['image_source'] ?? ($existingImage !== '' ? 'keep' : 'url'));
$imageUrl = (string) ($formValues['image_url'] ?? '');
$isOpportunityEdit = basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === 'edit_opportunity.php';
$selectedCategoryType = 'general';
foreach ($categories as $category) {
    if ((string) ($formValues['category_id'] ?? '') === (string) $category['id']) {
        $selectedCategoryType = (string) ($category['type_key'] ?? 'general');
        break;
    }
}
?>
<div class="row g-3" data-opportunity-fields>
    <div class="col-md-6">
        <label class="form-label" for="title_ar" data-i18n="dash_title_ar">العنوان بالعربية</label>
        <input class="form-control" id="title_ar" name="title_ar" type="text" maxlength="200"
               value="<?= dashboard_h($formValues['title_ar'] ?? '') ?>" required>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="title_en" data-i18n="dash_title_en">العنوان بالإنجليزية</label>
        <input class="form-control" id="title_en" name="title_en" type="text" maxlength="200"
               value="<?= dashboard_h($formValues['title_en'] ?? '') ?>" required>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="description_ar" data-i18n="dash_description_ar">الوصف بالعربية</label>
        <textarea class="form-control" id="description_ar" name="description_ar" rows="5" required><?= dashboard_h($formValues['description_ar'] ?? '') ?></textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="description_en" data-i18n="dash_description_en">الوصف بالإنجليزية</label>
        <textarea class="form-control" id="description_en" name="description_en" rows="5" required><?= dashboard_h($formValues['description_en'] ?? '') ?></textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="category_id" data-i18n="dash_category">التصنيف</label>
        <select class="form-select" id="category_id" name="category_id" required>
            <option value="" data-i18n="dash_choose_category">اختر تصنيفاً</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= dashboard_h($category['id']) ?>"
                    data-i18n-ar="<?= dashboard_h($category['name_ar']) ?>"
                    data-i18n-en="<?= dashboard_h($category['name_en']) ?>"
                    data-category-type="<?= dashboard_h($category['type_key'] ?? 'general') ?>"
                    <?= (string) ($formValues['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>>
                    <?= dashboard_h($category['name_ar']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6" data-category-field="organization"
         <?= in_array($selectedCategoryType, ['course', 'scholarship'], true) ? 'hidden' : '' ?>>
        <label class="form-label" for="organization" data-i18n="dash_organization">الجهة</label>
        <input class="form-control" id="organization" name="organization" type="text" maxlength="255"
               value="<?= dashboard_h($formValues['organization'] ?? '') ?>"
               data-required-for="general,volunteer"
               <?= in_array($selectedCategoryType, ['general', 'volunteer'], true) ? 'required' : '' ?>>
    </div>
    <div class="col-md-6" data-category-field="whatsapp"
         <?= in_array($selectedCategoryType, ['course', 'scholarship'], true) ? 'hidden' : '' ?>>
        <label class="form-label" for="organization_whatsapp" data-i18n="dash_organization_whatsapp">رقم واتساب الجهة</label>
        <input class="form-control" id="organization_whatsapp" name="organization_whatsapp" type="tel" maxlength="20"
               value="<?= dashboard_h($formValues['organization_whatsapp'] ?? '') ?>"
               placeholder="9665xxxxxxxx" data-i18n-placeholder="dash_whatsapp_placeholder">
        <small class="form-text text-secondary" data-i18n="dash_whatsapp_help_optional">اختياري: أدخل الرقم مع مفتاح الدولة، مثل 9665xxxxxxxx، دون علامة +.</small>
    </div>
    <div class="col-md-6" data-category-field="location"
         <?= in_array($selectedCategoryType, ['course', 'scholarship'], true) ? 'hidden' : '' ?>>
        <label class="form-label" for="location" data-i18n="dash_location">الموقع</label>
        <input class="form-control" id="location" name="location" type="text" maxlength="255"
               value="<?= dashboard_h($formValues['location'] ?? '') ?>"
               data-required-for="volunteer"
               <?= $selectedCategoryType === 'volunteer' ? 'required' : '' ?>>
    </div>
    <div class="col-md-6" data-category-field="deadline"
         <?= $selectedCategoryType === 'course' ? 'hidden' : '' ?>>
        <label class="form-label" for="deadline" data-i18n="dash_deadline_label">آخر موعد للتقديم</label>
        <input class="form-control" id="deadline" name="deadline" type="date"
               value="<?= dashboard_h($formValues['deadline'] ?? '') ?>">
    </div>
    <div class="col-md-6" data-category-field="apply-link"
         <?= $selectedCategoryType === 'course' ? 'hidden' : '' ?>>
        <label class="form-label" for="apply_link" data-i18n="dash_contact_apply_link">رابط التواصل أو التقديم</label>
        <input class="form-control" id="apply_link" name="apply_link" type="url" maxlength="255"
               value="<?= dashboard_h($formValues['apply_link'] ?? '') ?>" placeholder="https://" data-i18n-placeholder="dash_url_placeholder"
               data-required-for="scholarship"
               <?= $selectedCategoryType === 'scholarship' ? 'required' : '' ?>>
    </div>
    <div class="col-md-6" data-category-field="scholarship"
         <?= $selectedCategoryType === 'scholarship' ? '' : 'hidden' ?>>
        <label class="form-label" for="country" data-i18n="dash_country">بلد المنحة</label>
        <input class="form-control" id="country" name="country" type="text" maxlength="120"
               value="<?= dashboard_h($formValues['country'] ?? '') ?>"
               data-required-for="scholarship"
               <?= $selectedCategoryType === 'scholarship' ? 'required' : '' ?>>
    </div>
    <div class="col-md-6" data-category-field="scholarship"
         <?= $selectedCategoryType === 'scholarship' ? '' : 'hidden' ?>>
        <label class="form-label" for="university" data-i18n="dash_university">الجامعة</label>
        <input class="form-control" id="university" name="university" type="text" maxlength="255"
               value="<?= dashboard_h($formValues['university'] ?? '') ?>"
               data-required-for="scholarship"
               <?= $selectedCategoryType === 'scholarship' ? 'required' : '' ?>>
    </div>
    <div class="col-md-6" data-category-field="volunteer"
         <?= $selectedCategoryType === 'volunteer' ? '' : 'hidden' ?>>
        <label class="form-label" for="event_date" data-i18n="dash_event_date">تاريخ الفعالية</label>
        <input class="form-control" id="event_date" name="event_date" type="date"
               value="<?= dashboard_h($formValues['event_date'] ?? '') ?>"
               data-required-for="volunteer"
               <?= $selectedCategoryType === 'volunteer' ? 'required' : '' ?>>
    </div>
    <div class="col-md-6" data-category-field="course"
         <?= $selectedCategoryType === 'course' ? '' : 'hidden' ?>>
        <label class="form-label" for="course_instructor" data-i18n="dash_course_instructor">المدرّب</label>
        <input class="form-control" id="course_instructor" name="course_instructor" type="text" maxlength="255"
               value="<?= dashboard_h($formValues['course_instructor'] ?? '') ?>">
    </div>
    <div class="col-md-6" data-category-field="course"
         <?= $selectedCategoryType === 'course' ? '' : 'hidden' ?>>
        <label class="form-label" for="course_duration" data-i18n="dash_course_duration">مدة الدورة</label>
        <input class="form-control" id="course_duration" name="course_duration" type="text" maxlength="100"
               value="<?= dashboard_h($formValues['course_duration'] ?? '') ?>"
               placeholder="مثال: 4 ساعات" data-i18n-placeholder="dash_course_duration_placeholder">
    </div>
    <div class="col-12" data-category-field="course"
         <?= $selectedCategoryType === 'course' ? '' : 'hidden' ?>>
        <label class="form-label" for="course_videos" data-i18n="dash_course_videos">روابط الفيديوهات (رابط لكل سطر)</label>
        <div id="course-video-inputs" class="row g-2 mb-2">
            <?php
            $rawVideos = $formValues['course_videos'] ?? [];
            if (is_string($rawVideos)) {
                $videoUrls = array_filter(array_map('trim', explode(PHP_EOL, $rawVideos)));
            } elseif (is_array($rawVideos)) {
                $videoUrls = array_map('trim', $rawVideos);
            } else {
                $videoUrls = [];
            }
            if (!$isOpportunityEdit) {
                while (count($videoUrls) < 3) {
                    $videoUrls[] = '';
                }
            }
            $videoUrls = array_slice($videoUrls, 0, 50);
            foreach ($videoUrls as $idx => $videoUrl): ?>
            <div class="col-md-3">
                <input class="form-control" name="course_videos[]" type="url"
                       value="<?= dashboard_h($videoUrl) ?>">
            </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-outline-secondary btn-sm" id="add-course-video"
                data-i18n="dash_add_video">إضافة رابط فيديو</button>
        <small class="form-text text-secondary" data-i18n="dash_course_videos_help">
            يُشترط إدخال 3 روابط على الأقل للدورات المجانية، رابطاً واحداً في كل حقل.
        </small>
        <div id="course-video-error" class="text-danger small mt-1"
             <?= $selectedCategoryType === 'course' ? '' : 'hidden' ?>
             data-i18n="dash_course_video_min_required">
            يجب إضافة 3 روابط فيديو على الأقل للدورات المجانية.
        </div>
    </div>
    <div class="col-12" data-opportunity-image-form>
        <fieldset class="dashboard-image-source">
            <legend class="form-label" data-i18n="dash_image_source">مصدر الصورة</legend>
            <?php if ($existingImage !== ''): ?>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" id="image_source_keep" name="image_source" type="radio"
                           value="keep" data-image-source <?= $imageSource === 'keep' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="image_source_keep" data-i18n="dash_keep_image_source">ترك مصدر الصورة بدون تغيير</label>
                </div>
            <?php endif; ?>
            <div class="form-check form-check-inline">
                <input class="form-check-input" id="image_source_url" name="image_source" type="radio"
                       value="url" data-image-source <?= $imageSource === 'url' ? 'checked' : '' ?>>
                <label class="form-check-label" for="image_source_url" data-i18n="dash_image_source_url">استخدام رابط</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" id="image_source_upload" name="image_source" type="radio"
                       value="upload" data-image-source <?= $imageSource === 'upload' ? 'checked' : '' ?>>
                <label class="form-check-label" for="image_source_upload" data-i18n="dash_image_source_upload">رفع من الجهاز</label>
            </div>
        </fieldset>
        <div class="row g-3 mt-1">
            <div class="col-md-6" data-image-panel="url">
                <label class="form-label" for="image_url" data-i18n="dash_image_url">رابط الصورة</label>
                <input class="form-control" id="image_url" name="image_url" type="url" maxlength="255"
                       value="<?= dashboard_h($imageUrl) ?>" placeholder="https://" data-i18n-placeholder="dash_url_placeholder">
            </div>
            <div class="col-md-6" data-image-panel="upload">
                <label class="form-label" for="image_file" data-i18n="dash_image_upload_label">اختر صورة من جهازك</label>
                <input class="form-control" id="image_file" name="image_file" type="file"
                       accept="image/jpeg,image/png,image/webp">
                <small class="form-text text-secondary" data-i18n="dash_image_upload_help">PNG أو JPG أو WEBP، بحد أقصى 5 MB.</small>
            </div>
        </div>
    </div>
</div>
