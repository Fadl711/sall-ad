@extends('layouts.app')

@section('content')
    @if (!auth()->user()->token)
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 bg-white border-b border-gray-200">
                        @if (session('status'))
                            <div class="alert alert-success" role="alert">
                                {{ session('status') }}
                            </div>
                        @endif

                        <div>You don't have a token yet, you can start the Authorize from Salla</div>
                        <div class="mt-4">
                            <a href="{{ route('oauth.redirect') }}"
                               class="bg-transparent hover:bg-blue-500 text-blue-700 font-semibold hover:text-white py-2 px-4 border border-blue-500 hover:border-transparent rounded">Get
                                Access Token</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        @php /** @var \Salla\OAuth2\Client\Provider\SallaUser $store **/ @endphp
        <div class="container mx-auto my-1 p-4" dir="rtl">
            <div class="md:flex no-wrap md:-mx-2">
                <!-- Right Side (Store Info) -->
                @if(!request()->has('embedded'))
                <div class="w-full md:w-3/12 md:mx-2 mb-4">
                    <div class="card text-center shadow-2xl bg-base-100">
                        <figure class="px-10 pt-10">
                            <img src="{{ $store->getStoreAvatar() }}" class="rounded-xl w-32 h-32 object-cover">
                        </figure>
                        <div class="card-body items-center text-center">
                            <h2 class="card-title text-xl font-bold">
                                <a href="https://salla.sa/{{ $store->getStoreUsername() }}" target="_blank"
                                   class="hover:text-primary transition-colors">{{ $store->getName() }}</a>
                            </h2>
                            <div class="badge badge-accent">{{ ucfirst($store->getStorePlan()) }}</div>
                            <ul class="text-right mt-4 text-sm text-base-content/70 space-y-2 w-full">
                                <li><strong class="text-base-content">المتجر:</strong> {{ $store->getStoreUsername() }}</li>
                                <li><strong class="text-base-content">رقم المتجر (ID):</strong> {{ $store->getStoreId() }}</li>
                                <li><strong class="text-base-content">البريد:</strong> {{ $store->getEmail() }}</li>
                            </ul>
                            <div class="card-actions mt-4 w-full">
                                <a href="https://salla.sa/{{ $store->getStoreUsername() }}" target="_blank"
                                   class="btn btn-outline btn-primary w-full">زيارة المتجر</a>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
                
                <!-- Left Side (Products Table) -->
                <div class="w-full {{ request()->has('embedded') ? 'md:w-full' : 'md:w-9/12' }} mx-2">
                    <div class="card shadow-2xl bg-base-100 mb-8 w-full p-4">
                        @if(!request()->has('embedded'))
                        <h2 class="text-2xl font-bold mb-4 flex items-center gap-2">
                            <span>📦 المنتجات</span>
                        </h2>
                        @endif
                        <div class="overflow-x-auto w-full">
                            <table class="table w-full">
                                <thead>
                                    <tr>
                                        <th class="text-right">المنتج</th>
                                        <th class="text-right">السعر</th>
                                        <th class="text-right">الحالة</th>
                                        <th class="text-right">الذكاء الاصطناعي</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                @foreach ($products as $product)
                                    <tr class="hover">
                                        <td>
                                            <div class="flex items-center space-x-3 space-x-reverse">
                                                <div class="avatar">
                                                    <div class="w-16 h-16 rounded-xl border border-base-300">
                                                        <img src="{{ $product['images'][0]['url'] ?? 'https://via.placeholder.com/150' }}" id="img_prod_{{ $product['id'] }}">
                                                    </div>
                                                </div>
                                                <div>
                                                    <div class="font-bold text-lg">
                                                        {{ $product['name'] }}
                                                    </div>
                                                    <div class="text-sm opacity-70">
                                                        SKU: {{ $product['sku'] ?? 'N/A' }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="font-bold font-mono">{{ $product['price']['amount'] }}</span> <span class="text-xs text-base-content/60">{{ $product['price']['currency'] }}</span>
                                        </td>
                                        <td>
                                            <div class="badge badge-{{ $product['status'] == 'active' ? 'success' : 'ghost' }} gap-2">
                                                {{ $product['status'] == 'active' ? 'نشط' : 'مخفي' }}
                                            </div>
                                        </td>
                                        <td>
                                            <!-- The Magic Button -->
                                            <button onclick="openEnhanceModal('{{ $product['id'] }}', '{{ $product['images'][0]['url'] ?? '' }}', '{{ addslashes($product['name']) }}')" class="btn btn-sm btn-warning gap-2 bg-gradient-to-r from-yellow-400 to-yellow-600 border-none text-white shadow-lg hover:shadow-xl transition-all">
                                                ✨ تحسين الصورة 
                                            </button>
                                        </td>
                                        <th class="text-left">
                                            <a href="{{ $product['urls']['admin'] }}" target="_blank"
                                               class="btn btn-ghost btn-xs text-info">لوحة تحكم سلة</a>
                                        </th>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- AI Enhance Modal -->
        <input type="checkbox" id="ai-enhance-modal" class="modal-toggle" />
        <div class="modal modal-bottom sm:modal-middle backdrop-blur-sm">
            <div class="modal-box p-0 overflow-hidden max-w-4xl rtl" dir="rtl">
                <!-- Header -->
                <div class="bg-gradient-to-r from-base-300 to-base-200 p-6 border-b border-base-300 flex justify-between items-center">
                    <div>
                        <h3 class="font-bold text-2xl flex items-center gap-2">✨ سحر الذكاء الاصطناعي</h3>
                        <p class="text-sm opacity-70 mt-1" id="modal-product-name">جاري تحضير المنتج...</p>
                    </div>
                    <label for="ai-enhance-modal" class="btn btn-sm btn-circle btn-ghost" id="close-modal-btn">✕</label>
                </div>

                <!-- Body Options -->
                <div class="p-6 bg-base-100" id="step-1-options">
                    <h4 class="text-xl font-bold mb-6 text-center">اختر النمط الفني لخلفية منتجك</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        <!-- Option 1: Marble -->
                        <div class="group relative overflow-hidden rounded-2xl shadow-xl cursor-pointer transition-all hover:scale-[1.02] border-4 border-transparent hover:border-primary active:scale-95" onclick="startEnhancement('marble')">
                            <img src="{{ asset('images/styles/marble.png') }}" class="w-full h-40 object-cover brightness-75 group-hover:brightness-90 transition-all">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent p-4 flex flex-col justify-end">
                                <h3 class="text-white font-bold text-xl flex items-center gap-2">🏛️ رخام كاريرا</h3>
                                <p class="text-white/80 text-xs">خلفية رخامية فخمة مع إضاءة درامية حادة.</p>
                            </div>
                        </div>

                        <!-- Option 2: Nature -->
                        <div class="group relative overflow-hidden rounded-2xl shadow-xl cursor-pointer transition-all hover:scale-[1.02] border-4 border-transparent hover:border-success active:scale-95" onclick="startEnhancement('nature')">
                            <img src="{{ asset('images/styles/nature.png') }}" class="w-full h-40 object-cover brightness-75 group-hover:brightness-90 transition-all">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent p-4 flex flex-col justify-end">
                                <h3 class="text-white font-bold text-xl flex items-center gap-2">🌿 طبيعة خلابة</h3>
                                <p class="text-white/80 text-xs">أخشاب وأوراق شجر وإضاءة طبيعية دافئة.</p>
                            </div>
                        </div>

                        <!-- Option 3: Studio -->
                        <div class="group relative overflow-hidden rounded-2xl shadow-xl cursor-pointer transition-all hover:scale-[1.02] border-4 border-transparent hover:border-info active:scale-95" onclick="startEnhancement('studio')">
                            <img src="{{ asset('images/styles/studio.png') }}" class="w-full h-40 object-cover brightness-75 group-hover:brightness-90 transition-all">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent p-4 flex flex-col justify-end">
                                <h3 class="text-white font-bold text-xl flex items-center gap-2">📸 استوديو نظيف</h3>
                                <p class="text-white/80 text-xs">إضاءة احترافية وخلفيات متدرجة عصرية.</p>
                            </div>
                        </div>

                        <!-- Option 4: Arabic -->
                        <div class="group relative overflow-hidden rounded-2xl shadow-xl cursor-pointer transition-all hover:scale-[1.02] border-4 border-transparent hover:border-warning active:scale-95" onclick="startEnhancement('arabic')">
                            <img src="{{ asset('images/styles/arabic.png') }}" class="w-full h-40 object-cover brightness-75 group-hover:brightness-90 transition-all">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent p-4 flex flex-col justify-end">
                                <h3 class="text-white font-bold text-xl flex items-center gap-2">🌙 ليالي عربية</h3>
                                <p class="text-white/80 text-xs">فوانيس ذهبية ولمسات تراثية وفخامة شرقية.</p>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Body Loading -->
                <div class="p-12 bg-base-100 text-center hidden flex-col items-center justify-center" id="step-2-loading">
                    <span class="loading loading-ring w-24 text-primary"></span>
                    <h3 class="text-xl font-bold mt-6 mb-2" id="loading-title">جاري صنع السحر... 🪄</h3>
                    <p class="opacity-70" id="loading-subtitle">نحن نستخدم أحدث نماذج الذكاء الاصطناعي لتحسين صورتك.</p>
                    <p class="text-xs opacity-50 mt-2">قد تستغرق العملية حوالي 30 - 60 ثانية</p>
                    <div class="mt-4 badge badge-outline badge-sm opacity-40" id="loading-timer">ساعة رولاكس بانتظار اللمسة الفنية...</div>
                </div>

                <!-- Body Result -->
                <div class="p-6 bg-base-100 hidden flex-col items-center" id="step-3-result">
                    <h3 class="text-xl font-bold mb-4 text-success">✨ ابتكار مذهل! ما رأيك؟</h3>
                    
                    <div class="flex flex-col md:flex-row gap-6 w-full justify-center items-center">
                        <div class="text-center w-full md:w-1/2 focus-area">
                            <p class="font-semibold mb-2 opacity-70">قبل</p>
                            <img src="" id="res-img-before" class="w-full max-h-64 object-contain rounded-xl border border-base-300 shadow-sm opacity-70">
                        </div>
                        <div class="text-center w-full md:w-1/2">
                            <p class="font-semibold mb-2 text-primary">بعد التحسين الذكي</p>
                            <div class="relative group">
                                <img src="" id="res-img-after" class="w-full max-h-64 object-contain rounded-xl border-2 border-primary shadow-2xl transition-transform transform hover:scale-105">
                                <div class="absolute top-2 right-2 badge badge-primary gap-1 shadow-md">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                    دقة عالية
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-action mt-8 w-full flex justify-between bg-base-200 p-4 rounded-xl">
                        <button class="btn btn-outline" onclick="resetModal()">الغاء التجربة</button>
                        <button class="btn btn-primary px-8 text-lg hover:shadow-lg" id="btn-apply" onclick="applyEnhancement()">
                            اعتماد ونشر في المتجر 🚀
                        </button>
                    </div>
                </div>

            </div>
        </div>

        <script>
            // Salla Embedded SDK Instance
            let sallaApp = null;
            const isEmbedded = {{ request()->has('embedded') ? 'true' : 'false' }};

            document.addEventListener('DOMContentLoaded', async () => {
                if (isEmbedded && typeof salla !== 'undefined') {
                    try {
                        sallaApp = await salla.embedded.init();
                        console.log("Salla SDK Ready Signal Sent!");
                        
                        // 1. Set Native Title in Salla Topbar
                        salla.embedded.page.setTitle("سحر الصور بالذكاء الاصطناعي ✨");
                        
                        // 2. Initial Theme Setup from URL
                        const urlParams = new URLSearchParams(window.location.search);
                        const initialTheme = urlParams.get('theme') || 'light';
                        document.documentElement.setAttribute('data-theme', initialTheme);

                        // 3. Dynamic Theme Sync (on change)
                        salla.embedded.onThemeChange((theme) => {
                            console.log("Theme Changed to:", theme.mode);
                            document.documentElement.setAttribute('data-theme', theme.mode);
                        });

                        // 4. Delayed Ready Signal (to prevent loop)
                        setTimeout(() => {
                            console.log("Sending Ready Signal to Salla Dashboard...");
                            salla.embedded.ready();
                        }, 500);
                    } catch (e) {
                        console.error("Salla SDK Error:", e);
                    }
                }
            });

            function notify(type, message) {
                if (isEmbedded && sallaApp) {
                    salla.embedded.toast.show({ type: type, message: message });
                } else {
                    alert(message);
                }
            }

            function openEnhanceModal(productId, imageUrl, productName) {
                if (!imageUrl) {
                    notify('error', 'هذا المنتج ليس لديه صورة لتحسينها!');
                    return;
                }
                currentProductId = productId;
                currentImageUrl = imageUrl;
                
                document.getElementById('modal-product-name').innerText = productName;
                resetModal();
                
                // Show modal
                document.getElementById('ai-enhance-modal').checked = true;
            }

            function resetModal() {
                clearInterval(pollInterval);
                document.getElementById('step-1-options').classList.remove('hidden');
                document.getElementById('step-2-loading').classList.add('hidden');
                document.getElementById('step-2-loading').classList.remove('flex');
                document.getElementById('step-3-result').classList.add('hidden');
                document.getElementById('step-3-result').classList.remove('flex');
                document.getElementById('close-modal-btn').style.display = 'block';
                
                let btnApply = document.getElementById('btn-apply');
                btnApply.disabled = false;
                btnApply.innerText = 'اعتماد ونشر في المتجر 🚀';
            }

            function startEnhancement(styleId) {
                document.getElementById('step-1-options').classList.add('hidden');
                document.getElementById('step-2-loading').classList.remove('hidden');
                document.getElementById('step-2-loading').classList.add('flex');
                document.getElementById('close-modal-btn').style.display = 'none';

                fetch('/enhance', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        product_id: currentProductId,
                        original_image_url: currentImageUrl,
                        style_id: styleId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        currentJobId = data.job_id;
                        startPolling();
                    } else {
                        notify('error', 'حدث خطأ: ' + (data.error || 'Unknown error'));
                        resetModal();
                    }
                })
                .catch(err => {
                    console.error(err);
                    notify('error', 'فشل الاتصال بالخادم!');
                    resetModal();
                });
            }

            function startPolling() {
                let seconds = 0;
                // Poll every 4 seconds
                pollInterval = setInterval(() => {
                    seconds += 4;
                    
                    if (seconds > 20) {
                        document.getElementById('loading-title').innerText = 'الذكاء الاصطناعي يُبدع الآن... 🎨';
                        document.getElementById('loading-subtitle').innerText = 'شكراً لصبرك، نحن نقوم بوضع اللمسات النهائية على الخلفية.';
                    }
                    if (seconds > 45) {
                        document.getElementById('loading-subtitle').innerText = 'لقد أوشكنا على الانتهاء! جاري استلام الصورة من الخادم...';
                    }

                    fetch('/enhance/status/' + currentJobId)
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'completed') {
                                clearInterval(pollInterval);
                                showResult(data.enhanced_image_url);
                            } else if (data.status === 'failed') {
                                clearInterval(pollInterval);
                                notify('error', 'عذراً، فشلت عملية التحسين. يرجى المحاولة مرة أخرى.');
                                resetModal();
                            }
                        })
                        .catch(err => console.error(err));
                }, 4000);
            }

            function showResult(enhancedUrl) {
                document.getElementById('step-2-loading').classList.add('hidden');
                document.getElementById('step-2-loading').classList.remove('flex');
                
                document.getElementById('step-3-result').classList.remove('hidden');
                document.getElementById('step-3-result').classList.add('flex');
                document.getElementById('close-modal-btn').style.display = 'block';

                document.getElementById('res-img-before').src = currentImageUrl;
                document.getElementById('res-img-after').src = enhancedUrl;
            }

            function applyEnhancement() {
                let btnApply = document.getElementById('btn-apply');
                btnApply.disabled = true;
                btnApply.innerText = 'جاري الحفظ في سلة... ⏳';

                fetch('/enhance/apply', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        job_id: currentJobId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        notify('success', 'تم تحديث الصورة في سلة بنجاح! 🎉');
                        // Update UI image thumbnail
                        document.getElementById('img_prod_' + currentProductId).src = document.getElementById('res-img-after').src;
                        document.getElementById('ai-enhance-modal').checked = false;
                        resetModal();
                    } else {
                        notify('error', 'فشل التحديث في سلة: ' + (data.error || 'Unknown'));
                        btnApply.disabled = false;
                        btnApply.innerText = 'اعتماد ونشر في المتجر 🚀';
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('خطأ في الاتصال أثناء تطبيق الصورة.');
                    btnApply.disabled = false;
                    btnApply.innerText = 'اعتماد ونشر في المتجر 🚀';
                });
            }
        </script>

        <!-- Dynamic aesthetics for the modal -->
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap');
            body {
                font-family: 'Tajawal', sans-serif;
            }
        </style>
    @endif
@endsection
