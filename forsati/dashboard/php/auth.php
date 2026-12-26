<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$dashboardUser = $_SESSION['user'] ?? null;
$dashboardRole = is_array($dashboardUser)
    ? strtolower((string) ($dashboardUser['role'] ?? ''))
    : '';

if (!is_array($dashboardUser) || !in_array($dashboardRole, ['admin', 'editor'], true)) {
    header('Location: ../../login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function dashboard_h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function dashboard_csrf_valid(): bool
{
    return hash_equals(
        (string) ($_SESSION['csrf_token'] ?? ''),
        (string) ($_POST['csrf_token'] ?? '')
    );
}

function dashboard_require_admin(): void
{
    if (strtolower((string) ($_SESSION['user']['role'] ?? '')) !== 'admin') {
        header('Location: index.php?error=admin_only');
        exit;
    }
}

function dashboard_valid_optional_url(string $url): bool
{
    if ($url === '') {
        return true;
    }

    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return filter_var($url, FILTER_VALIDATE_URL) !== false
        && in_array($scheme, ['http', 'https'], true);
}

function dashboard_message_fallback(string $key): string
{
    $messages = [
        'dash_db_connection_error' => 'تعذّر الاتصال بقاعدة البيانات.',
        'dash_category_load_error' => 'تعذّر تحميل التصنيفات.',
        'dash_form_expired' => 'انتهت صلاحية النموذج. يرجى إعادة المحاولة.',
        'dash_save_failed' => 'تعذّر حفظ الفرصة. تحقق من بيانات النموذج وقاعدة البيانات.',
        'dash_edit_lookup_error' => 'تعذّر تحميل بيانات الفرصة.',
        'dash_update_failed' => 'تعذّر حفظ التعديلات. تحقق من البيانات وقاعدة البيانات.',
        'dash_organization_whatsapp_invalid' => 'أدخل رقم واتساب صالحاً بصيغة دولية.',
        'dash_application_link_too_long' => 'يجب ألا يتجاوز رابط التقديم 255 حرفاً.',
        'dash_invalid_role' => 'بيانات التعديل غير صحيحة.',
        'dash_self_role_change' => 'لا يمكنك تغيير صلاحية حسابك الإداري من هذه الصفحة.',
        'dash_role_updated' => 'تم تحديث صلاحية المستخدم.',
        'dash_role_no_change' => 'لم يتم تغيير الصلاحية.',
        'dash_role_update_error' => 'تعذّر تحديث الصلاحية.',
        'dash_users_load_error' => 'تعذّر تحميل قائمة المستخدمين.',
        'dash_required_fields' => 'يرجى إدخال العنوانين والوصفين والجهة المطلوبة للتصنيف.',
        'dash_scholarship_fields_required' => 'يرجى إدخال بلد المنحة والجامعة ورابط التقديم.',
        'dash_volunteer_fields_required' => 'يرجى إدخال تاريخ الفعالية والموقع ورابط التواصل أو رقم واتساب.',
        'dash_event_date_invalid' => 'يرجى إدخال تاريخ فعالية صحيح.',
        'dash_course_video_url_invalid' => 'أدخل روابط YouTube صحيحة، رابطاً واحداً في كل سطر (حتى 50 رابطاً).',
        'dash_opportunity_field_too_long' => 'أحد الحقول يتجاوز الحد المسموح به.',
        'dash_category_required' => 'يرجى اختيار تصنيف صحيح.',
        'dash_category_missing' => 'التصنيف المحدد غير موجود.',
        'dash_deadline_invalid' => 'يرجى إدخال تاريخ نهائي صحيح.',
        'dash_url_invalid' => 'يجب أن تبدأ الروابط بـ http:// أو https://.',
        'dash_image_source_invalid' => 'اختر طريقة صحيحة لإضافة الصورة.',
        'dash_image_choose_one' => 'اختر مصدراً واحداً للصورة فقط.',
        'dash_image_url_too_long' => 'يجب ألا يتجاوز رابط الصورة 255 حرفاً.',
        'dash_image_upload_required' => 'اختر صورة للرفع.',
        'dash_image_too_large' => 'حجم الصورة يتجاوز 5 ميغابايت.',
        'dash_image_type_invalid' => 'ارفع صورة PNG أو JPG أو WEBP صالحة.',
        'dash_image_upload_failed' => 'تعذّر رفع الصورة. يرجى المحاولة مرة أخرى.',
        'dash_role_user' => 'مستخدم',
        'dash_role_editor_option' => 'محرر',
        'dash_role_admin_option' => 'مدير',
        'dash_admin_only' => 'هذه الصفحة متاحة للمدير فقط.',
        'dash_delete_request_error' => 'تعذّر التحقق من طلب الحذف.',
        'dash_opportunity_id_error' => 'معرّف الفرصة غير صحيح.',
        'dash_missing_opportunity' => 'لم يتم العثور على الفرصة.',
    ];

    return $messages[$key] ?? $key;
}
