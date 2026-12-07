<?php

declare(strict_types=1);

return [
    'page_title' => 'Yapay zekâ',
    'description' => 'Uygulamadaki yapay zekâ için kendi anahtarın.',
    'your_provider' => 'yapay zekâ sağlayıcın',
    'intro' => [
        'title' => 'Kendi yapay zekâ anahtarını kullan',
        'body' => 'Uygulamadaki yapay zekâ (yazma yardımı, alternatif metin, fikirler, Brand Brain taslakları ve Remix) senin anahtarınla çalışır. Ücreti doğrudan sağlayıcıya ödersin; PostSensei üzerine bir şey eklemez.',
        'self_hosted' => 'Anahtar yoksa bu kurulumun yapay zekâ anahtarları kullanılır.',
        'mcp' => 'Claude veya ChatGPT aboneliğini mi tercih edersin? MCP ile bağla.',
        'mcp_link' => 'MCP\'yi kur',
        'member' => 'Yapay zekâ anahtarlarını yalnızca çalışma alanı yöneticileri değiştirebilir.',
    ],
    'provider' => [
        'add' => 'Anahtar ekle',
        'replace' => 'Değiştir',
        'remove' => 'Kaldır',
        'activate' => 'Yapay zekâda kullan',
        'get_key' => 'Anahtar al',
        'model' => 'Model',
        'not_added' => 'Anahtar yok',
        'last_used' => 'Son kullanım :time',
        'never_used' => 'Henüz kullanılmadı',
    ],
    'status' => [
        'active' => 'Kullanımda',
        'working' => 'Çalışıyor',
        'rejected' => 'Reddedildi',
        'out_of_credits' => 'Kredi yok',
    ],
    'status_help' => [
        'rejected' => ':provider bu anahtarı reddetti. Yapay zekâyı yeniden kullanmak için değiştir.',
        'out_of_credits' => 'Bu anahtarın kredisi bitti. :provider hesabına kredi ekle; yapay zekâ bir sonraki denemede kullanır.',
    ],
    'add_dialog' => [
        'title' => ':provider anahtarı ekle',
        'description' => 'PostSensei anahtarı kaydetmeden önce :provider ile doğrular. Şifreli saklanır ve yalnızca :provider\'a gönderilir.',
        'label' => 'API anahtarı',
        'placeholder' => ':provider API anahtarını yapıştır',
        'get_key' => ':provider\'dan anahtar al',
        'submit' => 'Doğrula ve kaydet',
    ],
    'remove_dialog' => [
        'title' => ':provider anahtarı kaldırılsın mı?',
        'description' => 'Uygulamadaki yapay zekâ bu anahtarı artık kullanmaz.',
        'description_active' => 'Başka bir anahtar kullanıma alınana kadar uygulamadaki yapay zekâ durur.',
        'confirm' => 'Anahtarı kaldır',
    ],
    'check' => [
        'missing' => 'Önce bir anahtar ekle.',
        'rejected' => ':provider bu anahtarı reddetti. Tamamını kopyaladığından emin ol ve tekrar dene.',
        'out_of_credits' => 'Bu :provider anahtarının kredisi kalmadı. :provider hesabına kredi ekle ve tekrar dene.',
        'rate_limited' => ':provider şu anda istekleri sınırlıyor. Bir dakika sonra tekrar dene.',
        'model_unavailable' => 'Bu :provider anahtarı hiçbir metin modelini kullanamıyor.',
        'unavailable' => ':provider\'a ulaşılamadı. Birazdan tekrar dene.',
    ],
    'errors' => [
        'key_spaces' => 'Anahtarı boşluksuz yapıştır.',
    ],
    'flash' => [
        'saved' => ':provider anahtarı kaydedildi.',
        'updated' => 'Yapay zekâ ayarları kaydedildi.',
        'deleted' => ':provider anahtarı kaldırıldı.',
    ],
    'problems' => [
        'missing' => [
            'title' => 'Henüz bir yapay zekâ anahtarı eklemedin',
            'body' => 'Burada yapay zekâ kullanmak için OpenAI, Anthropic, Gemini veya OpenRouter anahtarı ekle. Ya da kendi aboneliğinle MCP üzerinden Claude veya ChatGPT ile yaz.',
            'member_body' => 'Burada yapay zekâ kullanmak için bir çalışma alanı yöneticisinin Ayarlar > Yapay zekâ bölümünde anahtar eklemesi gerekiyor. MCP üzerinden Claude veya ChatGPT ile yine de yazabilirsin.',
        ],
        'rejected' => [
            'title' => ':provider bu çalışma alanının yapay zekâ anahtarını reddetti',
            'body' => 'Yapay zekâyı yeniden kullanmak için anahtarı :provider\'dan çalışan bir anahtarla değiştir.',
            'member_body' => 'Yapay zekâyı yeniden kullanmak için bir yöneticinin anahtarı Ayarlar > Yapay zekâ bölümünde değiştirmesi gerekiyor.',
        ],
        'out_of_credits' => [
            'title' => ':provider anahtarının kredisi bitti',
            'body' => 'Yapay zekâyı yeniden kullanmak için :provider hesabına kredi ekle veya başka bir anahtara geç.',
            'member_body' => 'Yapay zekâyı yeniden kullanmak için bir yöneticinin :provider hesabına kredi eklemesi veya Ayarlar > Yapay zekâ bölümünde anahtarı değiştirmesi gerekiyor.',
        ],
        'rate_limited' => [
            'title' => ':provider anahtarının isteklerini sınırlıyor',
            'body' => 'Bir dakika bekle ve tekrar dene. Sürekli oluyorsa :provider\'da limitini artır.',
            'member_body' => 'Bir dakika bekle ve tekrar dene.',
        ],
        'model_unavailable' => [
            'title' => ':provider anahtarın seçilen modeli kullanamıyor',
            'body' => 'Yapay zekâyı yeniden kullanmak için anahtar için başka bir model seç.',
            'member_body' => 'Yapay zekâyı yeniden kullanmak için bir yöneticinin Ayarlar > Yapay zekâ bölümünde başka bir model seçmesi gerekiyor.',
        ],
        'unavailable' => [
            'title' => ':provider\'a ulaşılamadı',
            'body' => 'Birazdan tekrar dene.',
            'member_body' => 'Birazdan tekrar dene.',
        ],
    ],
    'actions' => [
        'add_key' => 'Anahtar ekle',
        'replace_key' => 'Anahtarı değiştir',
        'open_settings' => 'Yapay zekâ ayarları',
        'choose_model' => 'Model seç',
        'use_mcp' => 'Claude veya ChatGPT',
        'not_now' => 'Şimdi değil',
        'ok' => 'Tamam',
    ],
];
