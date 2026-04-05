<!DOCTYPE html>
<html>
<head>
    <title>جارٍ التحقق من الهوية...</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            background-color: #f8fafc;
        }
        .loader {
            text-align: center;
        }
        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #004d5a;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="loader">
        <div class="spinner"></div>
        <p>جاري الربط مع سلة، يرجى الانتظار ثوانٍ...</p>
    </div>

    <script>
        // هذا هو السحر: نقوم بإخبار النافذة العليا (سلة) بفتح صفحة المصادقة
        const oauthUrl = "{{ route('oauth.redirect') }}";
        
        if (window.top !== window.self) {
            // نحن بداخل Iframe
            window.top.location.href = oauthUrl;
        } else {
            // نحن خارج الـ Iframe
            window.location.href = oauthUrl;
        }
    </script>
</body>
</html>
