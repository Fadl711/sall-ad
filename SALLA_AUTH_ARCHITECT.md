# الجزء الأول: بروتوكول الثقة (The OAuth Handshake & Silent Auth) 🔐🧬

هذا هو "المفتاح" الذي يربط متجر سلة بتطبيقك. بدون فهم هذا الجزء، لن يعمل التطبيق.

---

## 🏗️ 1. كيف يتم الربط؟ (The OAuth Flow)

عندما يضغط التاجر على "تثبيت التطبيق" أو "تشغيله"، يبدأ الرقص الرقمي (OAuth Handshake):

### أ. التوجيه (The Redirect)
**الملف:** `app/Http/Controllers/OAuthController.php` (دالة `redirect`)
```php
public function redirect() {
    return redirect($this->service->getProvider()->getAuthorizationUrl());
}
```
- **ماذا يحدث؟** لافاريل يرسل التاجر إلى بوابة سلة مع "Client ID" خاص بتطبيقك.
- **الهدف:** طلب إذن من التاجر للوصول لبيانات منتجاته.

### ب. العودة بالذهب (The Callback)
**الملف:** `app/Http/Controllers/OAuthController.php` (دالة `callback`)
- سلة ترجع التاجر ومعها `code` مؤقت.
- نحن نقوم باستبدال هذا الـ `code` بـ `access_token` دائم.
- **التخزين:** نقوم بحفظ التوكن في جدول `oauth_tokens` وربطه بالـ `merchant_id`.

---

## ⏳ 2. تجديد التوكن الآلي (Automatic Token Refresh)

توكن سلة يموت (Expires) بعد فترة معينة. إذا انتهت صلاحه وفشل الطلب، سيظهر خطأ 401 للتاجر.

**الملف:** `app/Services/SallaAuthService.php` (دالة `getNewAccessToken`)
```php
public function getNewAccessToken() {
    if ($this->token->hasExpired()) {
        // إذا انتهى، نستخدم Refresh Token لجلب واحد جديد فوراً
        $token = $this->provider->getAccessToken('refresh_token', [
            'refresh_token' => $this->token->refresh_token
        ]);
        // تحديث قاعدة البيانات بالتوكن الجديد
        $this->token->update([...]);
    }
}
```
**لماذا هذا مهم؟** لافاريل يقوم بهذه العملية **تلقائياً** في كل مرة تستخدم فيها `$salla->request()`. هذا يضمن أن تطبيقك "حي" دائماً ولا يحتاج للتاجر لعمل تسجيل دخول يدوي كل يوم. 💎⚡

---

## 🛡️ 3. المصادقة الصامتة (The Silent Auth & Middleware)

في تطبيقات الـ Embedded (التي تظهر داخل سلة)، لا نريد شاشة تسجيل دخول.

### أ. فك قيود الـ Iframe
**الملف:** `app/Http/Middleware/AllowSallaEmbedding.php`
- هذا الـ Middleware يقوم بحذف رأس الحماية `X-Frame-Options` لكي يسمح لمتجر سلة بوضع تطبيقك داخل `iframe`.

### ب. الحارس الذكي (Introspection Middleware)
**الملف:** `app/Http/Middleware/SallaIntrospectToken.php`
```php
$token = $request->query('token');
if ($token) {
    // إرسال التوكن لسلة للتحقق (Introspect)
    // إذا كان صحيحاً، نقوم بتسجيل دخول التاجر برمجياً فورا
    Auth::loginUsingId($oauthToken->user_id);
}
```
**العبقرية هنا:** التاجر لا يرى صفحة "Login" أبداً؛ بمجرد فتح التطبيق، "الحارس" يتعرف عليه ويدخله لمنطقته الخاصة بسلام. 🔐🛡️🦾

---

## 🛠️ نصائح "Software Architect":
1. **أبداً لا تترك الـ `Client Secret`** في الكود البرمجي؛ ضعه دائماً في ملف `.env`.
2. **إذا تعطل الدخول:** أول شيء افحصه هو `storage/logs/laravel.log`. إذا وجدت خطأ `401 Unauthorized` فالمشكلة في التوكن أو الـ Refresh.
3. **الجلسات (Sessions):** في الـ Iframe، لافاريل يحتاج إعدادات `SameSite=None` و `Secure=True` في ملف `config/session.php` لكي لا "ينسى" التاجر بعد ثوانٍ.

🚀 **جاهز للجزء القادم الخاص بالـ Webhooks؟**
