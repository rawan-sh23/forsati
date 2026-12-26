<?php

declare(strict_types=1);

require __DIR__ . '/includes/user_auth.php';
$user = forsati_require_login();

function escapeHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$opportunityId = filter_input(INPUT_GET, 'opportunity_id', FILTER_VALIDATE_INT);
$opportunityId = $opportunityId !== false && $opportunityId !== null && $opportunityId > 0
    ? $opportunityId
    : null;
$opportunity = null;
$errorKey = '';
$databaseError = false;
$message = '';

if ($opportunityId !== null) {
    try {
        require __DIR__ . '/config/db.php';
        $query = $pdo->prepare(
            'SELECT id, title_ar, title_en, organization, organization_whatsapp, apply_link '
            . 'FROM opportunities WHERE id = :id LIMIT 1'
        );
        $query->execute(['id' => $opportunityId]);
        $opportunity = $query->fetch() ?: null;

        if ($opportunity !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $submittedMessage = $_POST['message'] ?? '';
            $message = is_string($submittedMessage) ? trim($submittedMessage) : '';
            if (!forsati_csrf_valid()) {
                $errorKey = 'error_csrf';
            } elseif ($message === '') {
                $errorKey = 'message_required';
            } elseif (strlen($message) > 20000) {
                $errorKey = 'message_too_long';
            } elseif (preg_match('/^[1-9][0-9]{7,14}$/', (string) ($opportunity['organization_whatsapp'] ?? '')) !== 1) {
                $errorKey = 'organization_whatsapp_missing';
            } else {
                $insert = $pdo->prepare(
                    "INSERT INTO applications (user_id, opportunity_id, message, status) "
                    . "VALUES (:user_id, :opportunity_id, :message, 'pending')"
                );
                $insert->execute([
                    'user_id' => (int) $user['id'],
                    'opportunity_id' => $opportunityId,
                    'message' => $message,
                ]);
                $applicationId = (int) $pdo->lastInsertId();
                $whatsappMessage = "طلب تقديم جديد عبر فرصتي\n"
                    . "فرصة: {$opportunity['title_ar']}\n"
                    . "Opportunity: {$opportunity['title_en']}\n"
                    . "الجهة: {$opportunity['organization']}\n"
                    . "المتقدم: {$user['name']}\n"
                    . "البريد الإلكتروني للمتقدم: {$user['email']}\n"
                    . "رقم الطلب: {$applicationId}\n\n"
                    . "رسالة المتقدم:\n{$message}";
                $_SESSION['application_whatsapp'] = [
                    'opportunity_id' => $opportunityId,
                    'url' => 'https://wa.me/' . $opportunity['organization_whatsapp']
                        . '?text=' . rawurlencode($whatsappMessage),
                ];
                header('Location: apply.php?opportunity_id=' . rawurlencode((string) $opportunityId) . '&submitted=1');
                exit;
            }
        }
    } catch (PDOException $exception) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Forsati application submission error: ' . $exception->getMessage());
        $databaseError = true;
        $errorKey = 'application_error';
    }
}

$pageTitle = 'التقديم على الفرصة | فرصتي';
$pageTitleKey = 'apply_title';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-page">
    <div class="container">
        <section class="auth-card reveal" aria-labelledby="apply-heading">
            <?php if ($databaseError): ?>
                <div class="form-message form-message-error" role="alert" data-i18n="application_error">
                    تعذّر إرسال الطلب. يرجى المحاولة لاحقاً.
                </div>
            <?php elseif ($opportunity === null): ?>
                <h1 data-i18n="opportunity_missing">الفرصة المطلوبة غير موجودة.</h1>
                <a class="button button-primary mt-3" href="index.php" data-i18n="back_to_opportunities">العودة إلى الفرص</a>
            <?php else: ?>
                <h1 id="apply-heading" data-i18n="apply_heading">التقديم على الفرصة</h1>
                <p data-i18n-ar="<?= escapeHtml($opportunity['title_ar']) ?>"
                   data-i18n-en="<?= escapeHtml($opportunity['title_en']) ?>"><?= escapeHtml($opportunity['title_ar']) ?></p>
                <p data-i18n="apply_description">أرسل طلبك إلى الجهة مع رسالة تعريفية.</p>

                <?php
                $whatsappFlash = $_SESSION['application_whatsapp'] ?? null;
                $submitted = isset($_GET['submitted']) && $_GET['submitted'] === '1'
                    && is_array($whatsappFlash)
                    && (int) ($whatsappFlash['opportunity_id'] ?? 0) === $opportunityId;
                if ($submitted) {
                    unset($_SESSION['application_whatsapp']);
                }
                $applyUrl = trim((string) ($opportunity['apply_link'] ?? ''));
                $applyScheme = strtolower((string) parse_url($applyUrl, PHP_URL_SCHEME));
                $applyUrlIsValid = filter_var($applyUrl, FILTER_VALIDATE_URL) !== false
                    && in_array($applyScheme, ['http', 'https'], true);
                ?>
                <?php if ($submitted): ?>
                    <div class="form-message form-message-success" role="status" data-i18n="application_saved_whatsapp">
                        تم حفظ طلبك. افتح واتساب واضغط إرسال لإرساله إلى الجهة.
                    </div>
                    <a class="button button-lime mt-3"
                       href="<?= escapeHtml($whatsappFlash['url']) ?>"
                       target="_blank" rel="noopener noreferrer" data-i18n="open_whatsapp_send">
                        فتح واتساب لإرسال الطلب
                    </a>
                    <?php if ($applyUrlIsValid): ?>
                        <a class="button button-lime mt-3" href="<?= escapeHtml($applyUrl) ?>"
                           target="_blank" rel="noopener noreferrer" data-i18n="external_application">
                            رابط التقديم الخارجي
                        </a>
                    <?php endif; ?>
                <?php elseif (preg_match('/^[1-9][0-9]{7,14}$/', (string) ($opportunity['organization_whatsapp'] ?? '')) !== 1): ?>
                    <div class="form-message form-message-error" role="alert" data-i18n="organization_whatsapp_missing">
                        لم تضف إدارة الموقع رقم واتساب صالحاً لهذه الفرصة بعد.
                    </div>
                <?php endif; ?>
                <?php if ($errorKey !== ''): ?>
                    <div class="form-message form-message-error" role="alert" data-i18n="<?= escapeHtml($errorKey) ?>">
                        <?= escapeHtml($errorKey) ?>
                    </div>
                <?php endif; ?>

                <?php if (!$submitted && preg_match('/^[1-9][0-9]{7,14}$/', (string) ($opportunity['organization_whatsapp'] ?? '')) === 1): ?>
                    <form method="post" action="apply.php?opportunity_id=<?= rawurlencode((string) $opportunityId) ?>">
                        <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
                        <div class="form-field">
                            <label for="message" data-i18n="application_message">رسالتك إلى الجهة</label>
                            <textarea id="message" name="message" rows="7" maxlength="5000"
                                      placeholder="اكتب رسالة قصيرة توضح اهتمامك بهذه الفرصة..."
                                      data-i18n-placeholder="application_message_placeholder"
                                      required><?= escapeHtml($message) ?></textarea>
                        </div>
                        <button class="button button-primary" type="submit" data-i18n="apply_submit">إرسال الطلب</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
